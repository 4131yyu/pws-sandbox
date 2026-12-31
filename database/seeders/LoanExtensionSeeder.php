<?php

namespace Database\Seeders;

use App\Enums\LoanExtensionStatus;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoanExtensionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(LoanSeeder::class);

        $petugas = User::where('email', 'petugas@kampus.ac.id')->firstOrFail();

        $extensions = [
            [
                'purpose' => 'Peminjaman bola basket untuk turnamen antarprogram studi.',
                'requested_due_date' => '2027-01-11',
                'reason' => 'Kegiatan turnamen diperpanjang hingga babak final.',
                'status' => LoanExtensionStatus::Diajukan,
                'processed_by' => null,
            ],
            [
                'purpose' => 'Peminjaman proyektor untuk seminar himpunan.',
                'requested_due_date' => '2027-01-15',
                'reason' => 'Seminar membutuhkan waktu tambahan untuk sesi diskusi.',
                'status' => LoanExtensionStatus::Disetujui,
                'processed_by' => $petugas->id,
            ],
            [
                'purpose' => 'Peminjaman kamera untuk dokumentasi kegiatan kampus.',
                'requested_due_date' => '2026-12-15',
                'reason' => 'Dokumentasi kegiatan berlanjut hingga akhir pekan.',
                'status' => LoanExtensionStatus::Ditolak,
                'processed_by' => $petugas->id,
            ],
        ];

        foreach ($extensions as $extension) {
            $loan = Loan::where('purpose', $extension['purpose'])->firstOrFail();

            LoanExtension::updateOrCreate(
                [
                    'loan_id' => $loan->id,
                    'reason' => $extension['reason'],
                ],
                [
                    'requested_due_date' => $extension['requested_due_date'],
                    'status' => $extension['status'],
                    'processed_by' => $extension['processed_by'],
                ],
            );

            if ($extension['status'] === LoanExtensionStatus::Disetujui) {
                $loan->update(['due_date' => $extension['requested_due_date']]);
            }
        }
    }
}
