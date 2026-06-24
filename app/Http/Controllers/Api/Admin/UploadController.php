<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadController extends Controller
{
    public function image(Request $request)
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,jfif,png,webp,gif,ico,avif,bmp,svg', 'max:10240'],
            'folder' => ['nullable', 'string', 'max:40'],
        ]);

        $folder = Str::slug($data['folder'] ?? 'uploads') ?: 'uploads';
        $directory = public_path('uploads/'.$folder);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $file = $request->file('image');
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());

        if ($extension === 'svg') {
            $this->ensureSafeSvg($file->getPathname());
        }

        $filename = Str::uuid().'.'.$extension;
        $file->move($directory, $filename);

        $path = 'uploads/'.$folder.'/'.$filename;

        return response()->json([
            'url' => asset($path),
            'path' => $path,
        ], 201);
    }

    private function ensureSafeSvg(string $path): void
    {
        $contents = file_get_contents($path);
        $unsafe = ! is_string($contents)
            || ! preg_match('/<svg\b/i', $contents)
            || preg_match('/<!DOCTYPE|<!ENTITY|<\s*(script|foreignObject|iframe|object|embed)\b|on[a-z]+\s*=|(?:href|xlink:href)\s*=\s*["\']\s*(?:javascript:|data:text\/html)/i', $contents);

        if ($unsafe) {
            throw ValidationException::withMessages([
                'image' => 'The SVG contains unsupported or unsafe content.',
            ]);
        }
    }
}
