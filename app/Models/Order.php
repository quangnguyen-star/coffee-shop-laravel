<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = ['status'];

    public static $fieldOptions = [
        'In Process',
        'Successful',
        'Cancelled',
    ];

    public function canBeCancelled(): bool
    {
        return $this->status === 'In Process';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class)->withPivot('quantity', 'price', 'size')->withTimestamps();
    }
}
