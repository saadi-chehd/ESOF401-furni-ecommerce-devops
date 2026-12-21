<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'parent_id',
        'title',
        'keywords',
        'description',
        'status',
        'image'
    ];

    public function getImageUrlAttribute(): string
    {
        if (! $this->image) {
            return asset('images/editorial/hero-living-room.jpg');
        }

        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }

        if (Str::startsWith($this->image, ['images/', 'assets/'])) {
            return asset($this->image);
        }

        return asset('storage/'.ltrim($this->image, '/'));
    }

    public function parent(){
        return $this->belongsTo(Category::class, 'parent_id');
    }
    public function children(){
        return $this->hasMany(Category::class, 'parent_id');
    }
    public function getFullPathAttribute(){
        $titles= [];
        $current = $this;
        while ($current) {
            $titles[] = $current->title;
            if(!$current->parent_id || $current->parent_id == 0) {
                break;
            }
            $current = $current->parent;
        }
        return implode('->', array_reverse($titles));
    }
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

}
