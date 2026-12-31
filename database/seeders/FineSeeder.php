<?php

namespace Database\Seeders;

use App\Enums\FineStatus;
use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Database\Seeder;

class FineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(LoanSeeder::class);

        $loan = Loan::where('purpose', 'Peminjaman meja rapat untuk rapat pengurus himpunan.')->firstOrFail();

        $fines = [
            [
                'amount' => 15000,
                'reason' => 'Denda keterlambatan pengembalian meja rapat.',
                'status' => FineStatus::BelumDibayar,
                'paid_at' => null,
            ],
            [
                'amount' => 25000,
                'reason' => 'Denda kerusakan ringan pada meja rapat.',
                'status' => FineStatus::Lunas,
                'paid_at' => '2026-12-20 10:00:00',
            ],
        ];

        foreach ($fines as $fine) {
            Fine::updateOrCreate(
                [
                    'loan_id' => $loan->id,
                    'reason' => $fine['reason'],
                ],
                [
                    'amount' => $fine['amount'],
                    'status' => $fine['status'],
                    'paid_at' => $fine['paid_at'],
                ],
            );
        }
    }
}
