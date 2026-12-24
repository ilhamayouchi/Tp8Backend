<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $informatique = Category::firstOrCreate(['name' => 'Informatique']);
        $accessoires = Category::firstOrCreate(['name' => 'Accessoires']);
        $multimedia = Category::firstOrCreate(['name' => 'Multimédia']);

        // Plus de 10 produits afin de démontrer la pagination.
        $demo = [
            ['Lenovo ThinkPad E14', 'Intel Core i7, RAM 16 Go, SSD 512 Go', 8500, 10, $informatique->id],
            ['Lenovo IdeaPad 3', 'Portable étudiant, SSD 256 Go', 5800, 12, $informatique->id],
            ['HP Pavilion', 'Portable 15 pouces', 7200, 7, $informatique->id],
            ['Dell Latitude', 'Portable professionnel', 8500, 4, $informatique->id],
            ['Asus VivoBook', 'Portable polyvalent', 6500, 9, $informatique->id],
            ['Écran Samsung 24 pouces', 'Moniteur Full HD', 1600, 14, $multimedia->id],
            ['Écran LG 27 pouces', 'Moniteur IPS', 2300, 8, $multimedia->id],
            ['Souris sans fil', 'Souris USB', 149.90, 30, $accessoires->id],
            ['Clavier mécanique', 'Clavier AZERTY', 450, 18, $accessoires->id],
            ['Casque Bluetooth', 'Casque stéréo', 399, 20, $multimedia->id],
            ['Webcam HD', 'Webcam USB 1080p', 350, 17, $multimedia->id],
            ['Disque SSD 1 To', 'Stockage interne', 850, 25, $informatique->id],
            ['Câble HDMI', 'Câble 2 mètres', 79.90, 50, $accessoires->id],
            ['Hub USB-C', 'Adaptateur 5 ports', 299.90, 21, $accessoires->id],
            ['Lenovo Legion', 'Portable haute performance', 11900, 3, $informatique->id],
        ];

        foreach ($demo as [$name, $description, $price, $quantity, $categoryId]) {
            Product::firstOrCreate(['name' => $name], [
                'description' => $description,
                'price' => $price,
                'quantity' => $quantity,
                'category_id' => $categoryId,
            ]);
        }
    }
}
