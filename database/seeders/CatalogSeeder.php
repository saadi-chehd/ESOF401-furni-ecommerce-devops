<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', env('ADMIN_SEED_EMAIL', 'admin@furni.com'))->first()
            ?? User::first();

        if (! $owner) {
            return;
        }

        $livingRoom = Category::firstOrCreate(
            ['title' => 'Living Room'],
            [
                'parent_id' => 0,
                'keywords' => 'sofa, armchair, living room',
                'description' => 'Modern living room seating and accent tables.',
                'status' => true,
            ]
        );

        $diningRoom = Category::firstOrCreate(
            ['title' => 'Dining Room'],
            [
                'parent_id' => 0,
                'keywords' => 'dining table, chairs',
                'description' => 'Handcrafted dining tables and chair sets.',
                'status' => true,
            ]
        );

        $bedroom = Category::firstOrCreate(
            ['title' => 'Bedroom'],
            [
                'parent_id' => 0,
                'keywords' => 'bed frame, nightstand',
                'description' => 'Minimalist solid wood bedroom furnishings.',
                'status' => true,
            ]
        );

        $products = [
            [
                'title' => 'Nordic Oak Lounge Chair',
                'category_id' => $livingRoom->id,
                'keywords' => 'chair, oak, lounge',
                'description' => 'Ergonomic Scandinavian oak lounge chair with woven cushion.',
                'detail' => 'Solid European oak frame finished with matte oil and breathable linen upholstery.',
                'price' => 249.00,
                'stock' => 25,
                'minstock' => 5,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Kruzo Aero Accent Armchair',
                'category_id' => $livingRoom->id,
                'keywords' => 'armchair, modern, velvet',
                'description' => 'Curved backrest accent chair tailored for compact living spaces.',
                'detail' => 'Steel-reinforced base with high-density foam seating and stain-resistant fabric.',
                'price' => 320.00,
                'stock' => 25,
                'minstock' => 5,
                'discount' => 10,
                'status' => true,
            ],
            [
                'title' => 'Solis Six-Seat Dining Table',
                'category_id' => $diningRoom->id,
                'keywords' => 'dining, walnut, table',
                'description' => 'Spacious walnut dining table for modern family gatherings.',
                'detail' => 'Kiln-dried walnut tabletop with bevelled edges and sturdy tapered legs.',
                'price' => 680.00,
                'stock' => 15,
                'minstock' => 3,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Fjord Platform Bed Frame',
                'category_id' => $bedroom->id,
                'keywords' => 'bed, bedroom, birch',
                'description' => 'Low-profile birch platform bed with integrated slat support.',
                'detail' => 'Quiet joinery construction designed for queen mattresses without a box spring.',
                'price' => 540.00,
                'stock' => 20,
                'minstock' => 4,
                'discount' => 0,
                'status' => true,
            ],
        ];

        foreach ($products as $item) {
            Product::firstOrCreate(
                ['title' => $item['title']],
                array_merge($item, ['user_id' => $owner->id])
            );
        }
    }
}
