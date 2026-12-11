<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Product Categories
            [
                'name' => 'Kuliner',
                'slug' => 'kuliner',
                'type' => 'product',
            ],
            [
                'name' => 'Kerajinan',
                'slug' => 'kerajinan',
                'type' => 'product',
            ],
            [
                'name' => 'Fashion',
                'slug' => 'fashion',
                'type' => 'product',
            ],
            // Creative Service Categories
            [
                'name' => 'Desain Grafis',
                'slug' => 'desain-grafis',
                'type' => 'creative',
            ],
            [
                'name' => 'Fotografi Produk',
                'slug' => 'fotografi-produk',
                'type' => 'creative',
            ],
            [
                'name' => 'Branding',
                'slug' => 'branding',
                'type' => 'creative',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'type' => $category['type'],
                ]
            );
        }
    }
}
