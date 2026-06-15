<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosClient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'phone', 'company', 'address', 'city', 'county', 'notes'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'email', 'email');
    }
}
