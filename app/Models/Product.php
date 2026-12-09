<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'image_url', 'description', 'price', 'category_id', 'hidden'];

    protected $casts = ['hidden' => 'boolean'];

    public function scopeVisible($query)
    {
        return $query->where('hidden', false);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class)->withPivot('quantity', 'price', 'size')->withTimestamps();
    }
}
