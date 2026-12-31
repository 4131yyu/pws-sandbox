<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            LocationSeeder::class,
        ]);

        $assets = [
            [
                'code' => 'ELK-001',
                'name' => 'Laptop ASUS Vivobook',
                'description' => 'Laptop untuk kegiatan praktikum dan presentasi.',
                'category' => 'Elektronik',
                'location' => 'Laboratorium Komputer B-201',
                'status' => AssetStatus::Tersedia,
            ],
            [
                'code' => 'ELK-002',
                'name' => 'Proyektor Epson EB-X06',
                'description' => 'Proyektor untuk kegiatan perkuliahan.',
                'category' => 'Elektronik',
                'location' => 'Ruang Kuliah A-101',
                'status' => AssetStatus::Tersedia,
            ],
            [
                'code' => 'ELK-003',
                'name' => 'Kamera DSLR Canon EOS 200D',
                'description' => 'Kamera untuk dokumentasi kegiatan kampus.',
                'category' => 'Elektronik',
                'location' => 'Gudang Logistik',
                'status' => AssetStatus::Tersedia,
            ],
            [
                'code' => 'OLR-001',
                'name' => 'Bola Basket',
                'description' => 'Bola basket untuk kegiatan olahraga mahasiswa.',
                'category' => 'Perlengkapan Olahraga',
                'location' => 'Aula Serbaguna',
                'status' => AssetStatus::Dipinjam,
            ],
            [
                'code' => 'FUR-001',
                'name' => 'Meja Rapat',
                'description' => 'Meja rapat untuk ruang pertemuan.',
                'category' => 'Furnitur',
                'location' => 'Ruang Rapat D-301',
                'status' => AssetStatus::Rusak,
            ],
        ];

        foreach ($assets as $asset) {
            $category = Category::where('name', $asset['category'])->firstOrFail();
            $location = Location::where('name', $asset['location'])->firstOrFail();

            $assetModel = Asset::withTrashed()->firstOrNew([
                'code' => $asset['code'],
            ]);

            $assetModel->fill([
                'category_id' => $category->id,
                'location_id' => $location->id,
                'code' => $asset['code'],
                'name' => $asset['name'],
                'description' => $asset['description'],
                'status' => $asset['status'],
            ]);
            $assetModel->deleted_at = null;
            $assetModel->save();
        }
    }
}
