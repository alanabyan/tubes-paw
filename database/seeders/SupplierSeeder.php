<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Supplier contoh untuk uji coba restok.
     */
    public function run(): void
    {
        $suppliers = [
            ['name' => 'Koperasi Kopi Gayo Lestari', 'phone' => '081260001111', 'address' => 'Takengon, Aceh Tengah, Aceh'],
            ['name' => 'CV Toraja Highland Coffee', 'phone' => '081340002222', 'address' => 'Rantepao, Toraja Utara, Sulawesi Selatan'],
            ['name' => 'UD Robusta Dampit Jaya', 'phone' => '081230003333', 'address' => 'Dampit, Kabupaten Malang, Jawa Timur'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['name' => $supplier['name']], $supplier);
        }
    }
}
