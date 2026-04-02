<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Wireless Mouse', 'price' => 29.99, 'description' => 'Ergonomic wireless mouse with USB receiver.', 'stock_quantity' => 50],
            ['name' => 'Mechanical Keyboard', 'price' => 89.99, 'description' => 'RGB mechanical keyboard with blue switches.', 'stock_quantity' => 30],
            ['name' => 'USB-C Hub', 'price' => 45.99, 'description' => '7-in-1 USB-C hub with HDMI, USB 3.0, and SD card reader.', 'stock_quantity' => 40],
            ['name' => 'Noise Cancelling Headphones', 'price' => 199.99, 'description' => 'Over-ear headphones with active noise cancellation.', 'stock_quantity' => 25],
            ['name' => 'Webcam HD 1080p', 'price' => 59.99, 'description' => 'Full HD webcam with built-in microphone.', 'stock_quantity' => 35],
            ['name' => 'Laptop Stand', 'price' => 34.99, 'description' => 'Adjustable aluminum laptop stand.', 'stock_quantity' => 60],
            ['name' => 'External SSD 1TB', 'price' => 109.99, 'description' => 'Portable SSD with USB 3.2 Gen 2 interface.', 'stock_quantity' => 20],
            ['name' => 'Monitor Light Bar', 'price' => 49.99, 'description' => 'LED monitor light bar with adjustable color temperature.', 'stock_quantity' => 45],
            ['name' => 'Desk Mat XL', 'price' => 24.99, 'description' => 'Extra-large desk mat with stitched edges.', 'stock_quantity' => 70],
            ['name' => 'Bluetooth Speaker', 'price' => 39.99, 'description' => 'Portable Bluetooth speaker with 12-hour battery life.', 'stock_quantity' => 55],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
