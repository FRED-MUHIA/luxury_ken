<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CmsController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->model($request);

        if ($this->modelClass($request) === Banner::class) {
            $query->orderBy('sort_order')->orderByDesc('id');
        } else {
            $query->latest();
        }

        return response()->json($query->paginate(50));
    }

    public function store(Request $request)
    {
        $class = $this->modelClass($request);
        $item = $class::create($this->data($request));
        Cache::forget('home_page_data_v2');

        return response()->json($item, 201);
    }

    public function show(Request $request, string $id)
    {
        return response()->json($this->model($request)->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $item = $this->model($request)->findOrFail($id);
        $item->update($this->data($request, (int) $id));
        Cache::forget('home_page_data_v2');

        return response()->json($item);
    }

    public function destroy(Request $request, string $id)
    {
        $this->model($request)->findOrFail($id)->delete();
        Cache::forget('home_page_data_v2');

        return response()->json(['message' => 'CMS item deleted.']);
    }

    private function model(Request $request)
    {
        return ($this->modelClass($request))::query();
    }

    private function modelClass(Request $request): string
    {
        return match ($request->segment(3)) {
            'testimonials' => Testimonial::class,
            'pages' => Page::class,
            'blog-posts' => BlogPost::class,
            default => Banner::class,
        };
    }

    private function data(Request $request, ?int $id = null): array
    {
        return match ($request->segment(3)) {
            'testimonials' => $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'company' => ['nullable', 'string', 'max:255'],
                'avatar' => ['nullable', 'string'],
                'rating' => ['required', 'integer', 'min:1', 'max:5'],
                'message' => ['required', 'string'],
                'active' => ['boolean'],
            ]),
            'pages' => $this->pageData($request, $id),
            'blog-posts' => $this->postData($request, $id),
            default => $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'subtitle' => ['nullable', 'string', 'max:255'],
                'image' => ['required', 'string'],
                'button_text' => ['nullable', 'string', 'max:80'],
                'button_url' => ['nullable', 'string', 'max:255'],
                'placement' => ['nullable', 'string', 'max:80'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'active' => ['boolean'],
            ]),
        };
    }

    private function pageData(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:pages,slug,'.$id],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'published' => ['boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? Str::slug($data['title']);

        return $data;
    }

    private function postData(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:blog_posts,slug,'.$id],
            'excerpt' => ['nullable', 'string'],
            'body' => ['required', 'string'],
            'image' => ['nullable', 'string'],
            'published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);
        $data['slug'] = $data['slug'] ?? Str::slug($data['title']);
        $data['user_id'] = $request->user()->id;

        return $data;
    }
}
