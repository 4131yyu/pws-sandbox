<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Database\Seeder;

class LoanItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            LoanSeeder::class,
            AssetSeeder::class,
        ]);

        $items = [
            [
                'purpose' => 'Peminjaman laptop untuk praktikum pemrograman.',
                'asset_code' => 'ELK-001',
            ],
            [
                'purpose' => 'Peminjaman proyektor untuk seminar himpunan.',
                'asset_code' => 'ELK-002',
            ],
            [
                'purpose' => 'Peminjaman kamera untuk dokumentasi kegiatan kampus.',
                'asset_code' => 'ELK-003',
            ],
            [
                'purpose' => 'Peminjaman bola basket untuk turnamen antarprogram studi.',
                'asset_code' => 'OLR-001',
            ],
            [
                'purpose' => 'Peminjaman meja rapat untuk rapat pengurus himpunan.',
                'asset_code' => 'FUR-001',
            ],
            [
                'purpose' => 'Peminjaman proyektor untuk acara internal yang ditunda.',
                'asset_code' => 'ELK-002',
            ],
        ];

        foreach ($items as $item) {
            $loan = Loan::where('purpose', $item['purpose'])->firstOrFail();
            $asset = Asset::where('code', $item['asset_code'])->firstOrFail();

            LoanItem::updateOrCreate([
                'loan_id' => $loan->id,
                'asset_id' => $asset->id,
            ]);
        }
    }
}
