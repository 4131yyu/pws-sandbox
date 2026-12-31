<?php

namespace Database\Seeders;

use App\Models\Feedback;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;

class FeedbackSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(LoanSeeder::class);

        $mahasiswa = User::where('email', 'mahasiswa@kampus.ac.id')->firstOrFail();

        $feedbacks = [
            [
                'purpose' => 'Peminjaman meja rapat untuk rapat pengurus himpunan.',
                'rating' => 5,
                'comment' => 'Proses peminjaman cepat dan meja dalam kondisi baik.',
            ],
            [
                'purpose' => 'Peminjaman bola basket untuk turnamen antarprogram studi.',
                'rating' => 4,
                'comment' => 'Bola basket sesuai standar dan nyaman digunakan.',
            ],
            [
                'purpose' => 'Peminjaman proyektor untuk acara internal yang ditunda.',
                'rating' => 2,
                'comment' => null,
            ],
        ];

        foreach ($feedbacks as $feedback) {
            $loan = Loan::where('purpose', $feedback['purpose'])->firstOrFail();

            Feedback::updateOrCreate(
                [
                    'loan_id' => $loan->id,
                    'user_id' => $mahasiswa->id,
                ],
                [
                    'rating' => $feedback['rating'],
                    'comment' => $feedback['comment'],
                ],
            );
        }
    }
}
