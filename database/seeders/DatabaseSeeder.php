<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Admin Kampus', 'email' => 'admin@kampus.ac.id', 'role' => Role::Admin, 'password' => 'admin123'],
            ['name' => 'Petugas Peminjaman', 'email' => 'petugas@kampus.ac.id', 'role' => Role::Petugas, 'password' => 'petugas123'],
            ['name' => 'Mahasiswa Peminjam', 'email' => 'mahasiswa@kampus.ac.id', 'role' => Role::Mahasiswa, 'password' => 'mahasiswa123'],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $account['password'],
                    'role' => $account['role'],
                ],
            );
        }

        $this->call(CategorySeeder::class);
        $this->call(LocationSeeder::class);
        $this->call(DepartmentSeeder::class);
        $this->call(VendorSeeder::class);
        $this->call(AssetSeeder::class);
        $this->call(AnnouncementSeeder::class);
        $this->call(LoanSeeder::class);
        $this->call(LoanItemSeeder::class);
        $this->call(FineSeeder::class);
        $this->call(MaintenanceSeeder::class);
        $this->call(FeedbackSeeder::class);
        $this->call(LoanExtensionSeeder::class);
    }
}
