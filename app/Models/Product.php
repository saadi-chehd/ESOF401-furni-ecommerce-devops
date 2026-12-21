<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'keywords',
        'description',
        'detail',
        'image',
        'price',
        'stock',
        'minstock',
        'discount',
        'status',
    ];

    public function getImageUrlAttribute(): string
    {
        if (! $this->image) {
            return asset('images/catalog/nordic-oak-lounge-chair.jpg');
        }

        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }

        if (Str::startsWith($this->image, ['images/', 'assets/'])) {
            return asset($this->image);
        }

        return asset('storage/'.ltrim($this->image, '/'));
    }

    public function getHasDiscountAttribute(): bool
    {
        return (int) $this->discount > 0;
    }

    public function getEffectivePriceAttribute(): float
    {
        $price = (float) $this->price;

        if ((int) $this->discount > 0) {
            return round($price * (1 - ((int) $this->discount / 100)), 2);
        }

        return round($price, 2);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    public function carts()
    {
        return $this->hasMany(Cart::class);
    }
}
