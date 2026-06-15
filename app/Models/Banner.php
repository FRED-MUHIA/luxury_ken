<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'subtitle', 'image', 'button_text', 'button_url', 'placement', 'sort_order', 'active'];

    protected $casts = ['active' => 'boolean'];
}
