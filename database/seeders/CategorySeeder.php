<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Jaringan & Internet' => 'Masalah koneksi LAN/Wi-Fi, VPN, dan akses internet.',
            'Hardware/PC/Laptop' => 'Kerusakan atau gangguan perangkat keras komputer dan laptop.',
            'Software/Aplikasi' => 'Instalasi, error, lisensi, dan akses aplikasi atau sistem internal.',
            'Printer/Scanner' => 'Gangguan printer, scanner, dan perangkat cetak lainnya.',
        ];

        foreach ($categories as $name => $description) {
            Category::query()->firstOrCreate(['categories' => $name], ['description' => $description]);
        }
    }
}
