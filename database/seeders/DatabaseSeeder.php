<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. BUAT USERS (AKTOR)
        // SEC (mass assignment): `role` tidak ada di User::$fillable, jadi
        // role harus di-set eksplisit (bukan lewat array create).
        $admin = User::create([
            'name' => 'Admin Kantin',
            'email' => 'admin@sekolah.com',
            'password' => Hash::make('password'),
            'phone' => '08111111111',
        ]);
        $admin->role = 'admin';
        $admin->save();

        $cashier = User::create([
            'name' => 'Mbak Kasir',
            'email' => 'kasir@sekolah.com',
            'password' => Hash::make('password'),
            'phone' => '08222222222',
        ]);
        $cashier->role = 'cashier';
        $cashier->save();

        $parent = User::create([
            'name' => 'Pak Budi (Ortu)',
            'email' => 'ortu@rumah.com',
            'password' => Hash::make('password'),
            'phone' => '08333333333',
        ]);
        $parent->role = 'parent';
        $parent->save();

        // 2. BUAT KELAS & LIMIT (TIERED LIMIT)
        $kelas1 = SchoolClass::create([
            'name' => '1 SD',
            'daily_limit_regular' => 20000, // Limit Senin-Kamis
            'daily_limit_free_day' => 40000, // Limit Jumat
        ]);

        $kelas6 = SchoolClass::create([
            'name' => '6 SD',
            'daily_limit_regular' => 30000,
            'daily_limit_free_day' => 50000,
        ]);

        // 3. BUAT SISWA
        // SEC (mass assignment): `wallet_balance` & `status` tidak lagi
        // mass-assignable di model Student, jadi di-set eksplisit.
        $budi = Student::create([
            'user_id' => $parent->id, // Anaknya Pak Budi
            'class_id' => $kelas1->id,
            'name' => 'Budi Kecil',
            'nis' => '1001',
            'nfc_card_id' => 'CARD001', // Simulasi Kartu A
        ]);
        $budi->wallet_balance = 50000; // Saldo Awal Cukup
        $budi->status = 'active';
        $budi->save();

        $siti = Student::create([
            'user_id' => $parent->id,
            'class_id' => $kelas6->id,
            'name' => 'Siti Senior',
            'nis' => '6001',
            'nfc_card_id' => 'CARD002', // Simulasi Kartu B
        ]);
        $siti->wallet_balance = 5000; // Saldo Mepet (Buat test Gagal Bayar)
        $siti->status = 'active';
        $siti->save();

        // 4. BUAT SUPPLIER & PRODUK
        $supplier1 = Supplier::create([
            'name' => 'Agen Sembako',
            'phone' => '08123456789'
        ]);

        $supplier2 = Supplier::create([
            'name' => 'Ibu Titip Kue',
            'phone' => '08987654321'
        ]);

        // Produk A: Stok Sendiri (Beli Putus)
        Product::create([
            'supplier_id' => $supplier1->id,
            'sku' => 'PRD001',
            'name' => 'Es Teh Manis',
            'price_capital' => 2000,
            'price_sell' => 3000,
            'stock' => 100,
            'type' => 'own_stock',
        ]);

        // Produk B: Konsinyasi (Titipan)
        Product::create([
            'supplier_id' => $supplier2->id,
            'sku' => 'PRD002',
            'name' => 'Donat Gula',
            'price_capital' => 1500,
            'price_sell' => 2000,
            'stock' => 20, // Stok cuma 20
            'type' => 'consignment',
            'profit_share_percent' => 10, // Kantin dapat 10%
        ]);
        
        $this->command->info('✅ Data Dummy Berhasil Ditanam! Siap tempur!');
    }
}