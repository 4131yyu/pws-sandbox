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
        // === START FASE 0: CORE (Abiyyu) ===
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
        // === END FASE 0: CORE (Abiyyu) ===

        // === START R1: categories (Abiyyu) ===
        $this->call(CategorySeeder::class);
        // === END R1: categories (Abiyyu) ===

        // === START R5: locations (Haekal) ===
        $this->call(LocationSeeder::class);
        // === END R5: locations (Haekal) ===

        // === START R7: departments (Abiyyu) ===
        $this->call(DepartmentSeeder::class);
        // === END R7: departments (Abiyyu) ===

        // === START R11: vendors (Haekal) ===
        $this->call(VendorSeeder::class);
        // === END R11: vendors (Haekal) ===

        // === START R2: assets (Abiyyu) ===
        $this->call(AssetSeeder::class);
        // === END R2: assets (Abiyyu) ===

        // === START R8: announcements (Abiyyu) ===
        $this->call(AnnouncementSeeder::class);
        // === END R8: announcements (Abiyyu) ===

        // === START R3: loans (Irham) ===
        $this->call(LoanSeeder::class);
        // === END R3: loans (Irham) ===

        // === START R4: loan-items (Irham) ===
        $this->call(LoanItemSeeder::class);
        // === END R4: loan-items (Irham) ===

        // === START R10: fines (Irham) ===
        $this->call(FineSeeder::class);
        // === END R10: fines (Irham) ===

        // === START R6: maintenances (Haekal) ===
        $this->call(MaintenanceSeeder::class);
        // === END R6: maintenances (Haekal) ===

        // === START R12: feedbacks (Haekal) ===
        $this->call(FeedbackSeeder::class);
        // === END R12: feedbacks (Haekal) ===

        // === START R9: loan-extensions (Irham) ===
        $this->call(LoanExtensionSeeder::class);
        // === END R9: loan-extensions (Irham) ===
    }
}
