<?php

namespace Database\Seeders;

use App\Enums\LoanStatus;
use App\Enums\Role;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $petugas = User::firstOrCreate(
            ['email' => 'petugas@kampus.ac.id'],
            [
                'name' => 'Petugas Peminjaman',
                'password' => 'password',
                'role' => Role::Petugas,
            ],
        );

        $mahasiswa = User::firstOrCreate(
            ['email' => 'mahasiswa@kampus.ac.id'],
            [
                'name' => 'Mahasiswa Peminjam',
                'password' => 'password',
                'role' => Role::Mahasiswa,
            ],
        );

        $loans = [
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => null,
                'status' => LoanStatus::Diajukan,
                'purpose' => 'Peminjaman laptop untuk praktikum pemrograman.',
                'loan_date' => '2027-01-05',
                'due_date' => '2027-01-07',
                'returned_at' => null,
                'rejection_reason' => null,
            ],
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => $petugas->id,
                'status' => LoanStatus::Disetujui,
                'purpose' => 'Peminjaman proyektor untuk seminar himpunan.',
                'loan_date' => '2027-01-06',
                'due_date' => '2027-01-08',
                'returned_at' => null,
                'rejection_reason' => null,
            ],
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => $petugas->id,
                'status' => LoanStatus::Ditolak,
                'purpose' => 'Peminjaman kamera untuk dokumentasi kegiatan kampus.',
                'loan_date' => '2026-12-10',
                'due_date' => '2026-12-12',
                'returned_at' => null,
                'rejection_reason' => 'Kamera sedang digunakan untuk kegiatan dokumentasi kampus.',
            ],
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => $petugas->id,
                'status' => LoanStatus::Dipinjam,
                'purpose' => 'Peminjaman bola basket untuk turnamen antarprogram studi.',
                'loan_date' => '2026-12-28',
                'due_date' => '2027-01-04',
                'returned_at' => null,
                'rejection_reason' => null,
            ],
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => $petugas->id,
                'status' => LoanStatus::Dikembalikan,
                'purpose' => 'Peminjaman meja rapat untuk rapat pengurus himpunan.',
                'loan_date' => '2026-12-15',
                'due_date' => '2026-12-18',
                'returned_at' => '2026-12-18 15:30:00',
                'rejection_reason' => null,
            ],
            [
                'user_id' => $mahasiswa->id,
                'processed_by' => null,
                'status' => LoanStatus::Dibatalkan,
                'purpose' => 'Peminjaman proyektor untuk acara internal yang ditunda.',
                'loan_date' => '2026-12-22',
                'due_date' => '2026-12-23',
                'returned_at' => null,
                'rejection_reason' => null,
            ],
        ];

        foreach ($loans as $loan) {
            Loan::updateOrCreate(
                ['purpose' => $loan['purpose']],
                $loan,
            );
        }
    }
}
