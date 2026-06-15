<?php

namespace App\Services;

use App\Models\Order;

class PaymentGatewayService
{
    public function initialize(Order $order): array
    {
        return match ($order->payment_method) {
            'mpesa' => $this->mobileMoney($order, 'M-Pesa STK Push'),
            'airtel_money' => $this->mobileMoney($order, 'Airtel Money Push'),
            'card' => $this->card($order),
            'bank_transfer' => $this->bankTransfer($order),
            default => $this->cashOnDelivery($order),
        };
    }

    private function mobileMoney(Order $order, string $provider): array
    {
        return [
            'status' => 'pending',
            'provider' => $provider,
            'reference' => 'CORELIX-'.$order->order_number,
            'instructions' => 'Configure provider credentials, then send an STK/push request for '.$order->phone.'.',
        ];
    }

    private function card(Order $order): array
    {
        return [
            'status' => 'pending',
            'provider' => 'Card gateway',
            'reference' => 'CARD-'.$order->order_number,
            'instructions' => 'Redirect to the selected PCI-compliant card processor checkout session.',
        ];
    }

    private function bankTransfer(Order $order): array
    {
        return [
            'status' => 'awaiting_transfer',
            'provider' => 'Bank transfer',
            'reference' => 'BANK-'.$order->order_number,
            'instructions' => 'Use the order number as the bank payment reference.',
        ];
    }

    private function cashOnDelivery(Order $order): array
    {
        return [
            'status' => 'payment_on_delivery',
            'provider' => 'Cash on Delivery',
            'reference' => 'COD-'.$order->order_number,
            'instructions' => 'Payment will be collected by the delivery team.',
        ];
    }
}
