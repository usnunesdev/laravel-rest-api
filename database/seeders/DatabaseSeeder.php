<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $hardware = Category::query()->firstOrCreate(
            ['slug' => 'informatica'],
            ['name' => 'Informática', 'active' => true]
        );
        $office = Category::query()->firstOrCreate(
            ['slug' => 'escritorio'],
            ['name' => 'Escritório', 'active' => true]
        );

        User::query()->updateOrCreate(
            ['email' => 'leitor@catalogo.test'],
            ['name' => 'Leitor de demonstração', 'password' => Hash::make('CatalogoDemo#2026'), 'access_level' => 'reader']
        );
        User::query()->updateOrCreate(
            ['email' => 'editor@catalogo.test'],
            ['name' => 'Editor de demonstração', 'password' => Hash::make('CatalogoDemo#2026'), 'access_level' => 'writer']
        );

        $names = [
            'Notebook 14 polegadas', 'Monitor 24 polegadas', 'Teclado mecânico', 'Mouse sem fio',
            'Webcam Full HD', 'Headset USB', 'SSD externo 1 TB', 'Hub USB-C', 'Docking station',
            'Cabo HDMI 2 m', 'Impressora térmica', 'Leitor de código de barras', 'Suporte articulado',
            'Microfone condensador', 'Roteador Wi-Fi 6', 'Switch 8 portas', 'Memória 16 GB',
            'Adaptador Bluetooth', 'Caixa de som USB', 'Filtro de linha',
            'Cadeira ergonômica', 'Mesa compacta', 'Organizador de mesa', 'Luminária LED',
            'Arquivo de aço', 'Quadro branco', 'Grampeador profissional', 'Calculadora de mesa',
            'Kit de marcadores', 'Suporte para notebook',
        ];

        foreach ($names as $index => $name) {
            $product = Product::query()->firstOrCreate(
                ['sku' => sprintf('DEMO-%03d', $index + 1)],
                [
                    'name' => $name,
                    'category_id' => $index < 20 ? $hardware->id : $office->id,
                    'price_cents' => 2500 + ($index * 875),
                    'active' => true,
                ]
            );

            if ($product->wasRecentlyCreated) {
                $product->forceFill(['stock' => 5 + ($index % 8)])->save();
            }
        }
    }
}
