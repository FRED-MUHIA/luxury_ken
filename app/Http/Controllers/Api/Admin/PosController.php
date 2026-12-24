<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PosClient;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class PosController extends Controller
{
    public function clients(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'all' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = PosClient::latest();
        if ($search = trim($data['q'] ?? '')) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%");
            });
        }

        if ($data['all'] ?? false) {
            $clients = $query->get();

            return response()->json([
                'data' => $clients,
                'total' => $clients->count(),
                'current_page' => 1,
                'last_page' => 1,
            ]);
        }

        return response()->json($query->paginate(30)->withQueryString());
    }

    public function storeClient(Request $request)
    {
        $client = PosClient::create($this->clientData($request));

        return response()->json($client, 201);
    }

    public function updateClient(Request $request, PosClient $client)
    {
        $client->update($this->clientData($request));

        return response()->json($client);
    }

    public function deleteClient(PosClient $client)
    {
        $client->delete();

        return response()->json(['message' => 'Client deleted.']);
    }

    public function products(Request $request)
    {
        $relations = ['brand', 'category', 'images'];
        if (Schema::hasTable('product_variants')) {
            $relations[] = 'variants';
        }
        $query = Product::active()->with($relations);
        $query->when($request->filled('q'), function ($q) use ($request) {
            $term = '%'.$request->q.'%';
            $q->where(fn ($nested) => $nested->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhere('product_type', 'like', $term)
                ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', $term))
                ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $term)));
        });

        return response()->json($query->orderBy('name')->get());
    }

    public function createDocument(Request $request)
    {
        $data = $request->validate([
            'document_type' => ['required', 'in:invoice,receipt'],
            'client_id' => ['nullable', 'exists:pos_clients,id'],
            'client' => ['nullable', 'array'],
            'client.name' => ['required_without:client_id', 'string', 'max:255'],
            'client.email' => ['nullable', 'email'],
            'client.phone' => ['nullable', 'string', 'max:40'],
            'client.company' => ['nullable', 'string', 'max:255'],
            'client.address' => ['nullable', 'string', 'max:255'],
            'client.city' => ['nullable', 'string', 'max:120'],
            'client.county' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash_on_delivery,mpesa,airtel_money,card,bank_transfer,cash,pos'],
            'send_email' => ['boolean'],
        ]);

        $client = $this->resolveClient($data);
        $isReceipt = $data['document_type'] === 'receipt';
        $items = collect($data['items'])->map(function ($item) {
            $product = Product::active()->findOrFail($item['product_id']);

            return [
                'product' => $product,
                'quantity' => $item['quantity'],
                'price' => isset($item['price']) ? (float) $item['price'] : $product->effective_price,
            ];
        });

        $subtotal = $items->sum(fn ($item) => $item['quantity'] * $item['price']);
        $discount = min($subtotal, (float) ($data['discount_total'] ?? 0));
        $total = max(0, $subtotal - $discount);
        $prefix = $isReceipt ? 'REC' : 'INV';

        $order = DB::transaction(function () use ($client, $items, $data, $subtotal, $discount, $total, $prefix, $isReceipt) {
            $order = Order::create([
                'order_number' => $prefix.now()->format('ymdHis').random_int(100, 999),
                'full_name' => $client->name,
                'email' => $client->email ?: 'walkin@luxury.local',
                'phone' => $client->phone ?: 'N/A',
                'address' => $client->address ?: 'Counter sale',
                'city' => $client->city ?: 'Nairobi',
                'county' => $client->county,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => 0,
                'total' => $total,
                'payment_method' => $data['payment_method'] === 'pos' ? 'cash_on_delivery' : $data['payment_method'],
                'payment_status' => $isReceipt ? 'paid' : 'pending',
                'status' => $isReceipt ? 'delivered' : 'pending',
                'payment_reference' => $prefix.'-'.$client->id,
                'payment_payload' => ['source' => 'admin_document', 'document_type' => $data['document_type'], 'client_id' => $client->id],
            ]);

            foreach ($items as $item) {
                $product = $item['product'];
                if ($isReceipt) {
                    abort_if($item['quantity'] > $product->stock_quantity, 422, "{$product->name} has insufficient stock.");
                }

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['quantity'] * $item['price'],
                ]);

                if ($isReceipt) {
                    $product->decrement('stock_quantity', $item['quantity']);
                    $product->increment('sold_count', $item['quantity']);
                }
            }

            return $order;
        });

        $order->load('items.product.images');

        if (($data['send_email'] ?? false) && $client->email) {
            $this->sendReceipt($client, $order);
        }

        return response()->json([
            'order' => $order,
            'invoice' => $this->invoicePayload($order),
            'email_sent' => (bool) (($data['send_email'] ?? false) && $client->email),
        ], 201);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:pos_clients,id'],
            'client' => ['nullable', 'array'],
            'client.name' => ['required_without:client_id', 'string', 'max:255'],
            'client.email' => ['nullable', 'email'],
            'client.phone' => ['nullable', 'string', 'max:40'],
            'client.company' => ['nullable', 'string', 'max:255'],
            'client.address' => ['nullable', 'string', 'max:255'],
            'client.city' => ['nullable', 'string', 'max:120'],
            'client.county' => ['nullable', 'string', 'max:120'],
            'sale_channel' => ['nullable', 'in:in_store,online'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'coupon_code' => ['nullable', 'string'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash_on_delivery,mpesa,airtel_money,card,bank_transfer,cash,pos'],
            'payment_status' => ['nullable', 'in:pending,paid,failed,awaiting_transfer,payment_on_delivery,refunded'],
            'amount_tendered' => ['nullable', 'numeric', 'min:0'],
            'send_email' => ['boolean'],
        ]);

        $client = $this->resolveClient($data);
        $items = collect($data['items'])->map(function ($item) {
            $product = Product::active()->findOrFail($item['product_id']);

            return [
                'product' => $product,
                'variant_id' => $item['variant_id'] ?? null,
                'quantity' => $item['quantity'],
                'price' => isset($item['price']) ? (float) $item['price'] : $product->effective_price,
            ];
        });

        $subtotal = $items->sum(fn ($item) => $item['quantity'] * $item['price']);
        $coupon = ! empty($data['coupon_code']) ? Coupon::where('code', strtoupper($data['coupon_code']))->first() : null;
        $couponDiscount = $coupon?->discountFor($subtotal) ?? 0;
        $manualDiscount = (float) ($data['discount_total'] ?? 0);
        $discount = min($subtotal, $couponDiscount + $manualDiscount);
        $total = max(0, $subtotal - $discount);
        $isCash = in_array($data['payment_method'], ['cash', 'pos'], true);
        $amountTendered = $isCash ? (float) ($data['amount_tendered'] ?? 0) : $total;
        abort_if($isCash && $amountTendered < $total, 422, 'Amount tendered must cover the sale total.');
        $changeDue = $isCash ? max(0, $amountTendered - $total) : 0;

        $order = DB::transaction(function () use ($client, $items, $data, $subtotal, $discount, $total, $coupon, $amountTendered, $changeDue) {
            $order = Order::create([
                'order_number' => 'POS'.now()->format('ymdHis').random_int(100, 999),
                'full_name' => $client->name,
                'email' => $client->email ?: 'walkin@luxury.local',
                'phone' => $client->phone ?: 'N/A',
                'address' => $client->address ?: (($data['sale_channel'] ?? 'in_store') === 'online' ? 'Online order' : 'Walk-in sale'),
                'city' => $client->city ?: 'Nairobi',
                'county' => $client->county,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => 0,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'payment_method' => $data['payment_method'] === 'pos' ? 'cash_on_delivery' : $data['payment_method'],
                'payment_status' => $data['payment_status'] ?? 'paid',
                'status' => 'delivered',
                'payment_reference' => 'POS-'.$client->id,
                'payment_payload' => [
                    'source' => 'admin_pos',
                    'client_id' => $client->id,
                    'sale_channel' => $data['sale_channel'] ?? 'in_store',
                    'amount_tendered' => $amountTendered,
                    'change_due' => $changeDue,
                ],
            ]);

            foreach ($items as $item) {
                $product = Product::active()->lockForUpdate()->findOrFail($item['product']->id);
                $variant = null;
                if ($item['variant_id'] && Schema::hasTable('product_variants')) {
                    $variant = $product->variants()->lockForUpdate()->findOrFail($item['variant_id']);
                    $available = $variant->stock_quantity;
                } else {
                    abort_if(Schema::hasTable('product_variants') && $product->variants()->exists(), 422, "Choose a size for {$product->name}.");
                    $available = $product->stock_quantity;
                }
                $quantity = min($item['quantity'], $available);
                abort_if($quantity < $item['quantity'], 422, "{$product->name}".($variant ? " size {$variant->size}" : '').' has insufficient stock.');
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'size' => $variant?->size,
                    'quantity' => $quantity,
                    'price' => $item['price'],
                    'total' => $quantity * $item['price'],
                ]);
                if ($variant) {
                    $variant->decrement('stock_quantity', $quantity);
                    $product->decrement('stock_quantity', $quantity);
                } else {
                    $product->decrement('stock_quantity', $quantity);
                }
                $product->increment('sold_count', $quantity);
            }

            $coupon?->increment('used_count');

            return $order;
        });

        $order->load('items.product.images');

        if (($data['send_email'] ?? false) && $client->email) {
            $this->sendReceipt($client, $order);
        }

        return response()->json([
            'order' => $order,
            'invoice' => $this->invoicePayload($order),
            'email_sent' => (bool) (($data['send_email'] ?? false) && $client->email),
        ], 201);
    }

    public function invoice(Order $order)
    {
        return response()->json($this->invoicePayload($order->load('items.product')));
    }

    public function emailInvoice(Request $request, Order $order)
    {
        $data = $request->validate(['email' => ['nullable', 'email']]);
        $email = $data['email'] ?? $order->email;
        abort_if(! $email || $email === 'walkin@luxury.local', 422, 'A valid email address is required.');

        Mail::raw($this->receiptText($order->load('items')), function ($message) use ($email, $order) {
            $message->to($email)->subject('LUXURY '.$this->documentLabel($order).' '.$order->order_number);
        });

        return response()->json(['message' => 'Receipt email queued/sent.']);
    }

    private function resolveClient(array $data): PosClient
    {
        if (! empty($data['client_id'])) {
            return PosClient::findOrFail($data['client_id']);
        }

        return PosClient::create($data['client']);
    }

    private function clientData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'county' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function invoicePayload(Order $order): array
    {
        $label = $this->documentLabel($order);

        return [
            'id' => $order->id,
            'number' => $order->order_number,
            'title' => $label,
            'document_type' => strtolower($label),
            'date' => $order->created_at?->toDateTimeString(),
            'client' => [
                'name' => $order->full_name,
                'email' => $order->email,
                'phone' => $order->phone,
                'address' => $order->address,
                'city' => $order->city,
                'county' => $order->county,
            ],
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->product_name,
                'sku' => $item->sku,
                'size' => $item->size,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'total' => (float) $item->total,
            ]),
            'subtotal' => (float) $order->subtotal,
            'discount_total' => (float) $order->discount_total,
            'total' => (float) $order->total,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'sale_channel' => $order->payment_payload['sale_channel'] ?? 'in_store',
            'amount_tendered' => (float) ($order->payment_payload['amount_tendered'] ?? $order->total),
            'change_due' => (float) ($order->payment_payload['change_due'] ?? 0),
        ];
    }

    private function sendReceipt(PosClient $client, Order $order): void
    {
        Mail::raw($this->receiptText($order), function ($message) use ($client, $order) {
            $message->to($client->email)->subject('LUXURY '.$this->documentLabel($order).' '.$order->order_number);
        });
    }

    private function receiptText(Order $order): string
    {
        $label = $this->documentLabel($order);
        $lines = [
            'LUXURY Modern Essentials',
            $label.': '.$order->order_number,
            'Client: '.$order->full_name,
            'Sale channel: '.str_replace('_', ' ', $order->payment_payload['sale_channel'] ?? 'in_store'),
            'Total: KES '.number_format((float) $order->total, 2),
            'Tendered: KES '.number_format((float) ($order->payment_payload['amount_tendered'] ?? $order->total), 2),
            'Change: KES '.number_format((float) ($order->payment_payload['change_due'] ?? 0), 2),
            '',
            'Items:',
        ];

        foreach ($order->items as $item) {
            $size = $item->size ? " · size {$item->size}" : '';
            $lines[] = "{$item->quantity} x {$item->product_name}{$size} ({$item->sku}) - KES ".number_format((float) $item->total, 2);
        }

        $lines[] = '';
        $lines[] = 'Thank you for shopping with LUXURY.';

        return implode("\n", $lines);
    }

    private function documentLabel(Order $order): string
    {
        if (str_starts_with($order->order_number, 'INV')) {
            return 'Invoice';
        }

        if (str_starts_with($order->order_number, 'REC')) {
            return 'Receipt';
        }

        return $order->payment_status === 'paid' ? 'Receipt' : 'Invoice';
    }
}
