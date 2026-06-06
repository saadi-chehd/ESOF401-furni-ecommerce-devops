<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'zip_code',
        'subtotal',
        'shipping_price',
        'total',
        'shipping_method',
        'payment_method',
        'status'
    ];
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
