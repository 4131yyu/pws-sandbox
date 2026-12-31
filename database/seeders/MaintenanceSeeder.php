<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\Role;
use App\Models\Asset;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Seeder;

class MaintenanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(AssetSeeder::class);

        $petugas = User::firstOrCreate(
            ['email' => 'petugas@kampus.ac.id'],
            [
                'name' => 'Petugas Peminjaman',
                'password' => 'password',
                'role' => Role::Petugas,
            ],
        );

        $maintenances = [
            [
                'asset_code' => 'FUR-001',
                'issue_description' => 'Kaki meja rapat retak dan tidak stabil.',
                'action_taken' => null,
                'status' => MaintenanceStatus::Dilaporkan,
                'reported_at' => '2026-12-19 08:30:00',
                'completed_at' => null,
                'asset_status' => null,
            ],
            [
                'asset_code' => 'ELK-003',
                'issue_description' => 'Lensa kamera berjamur dan fokus tidak berfungsi.',
                'action_taken' => 'Pembersihan lensa dan kalibrasi fokus sedang dilakukan.',
                'status' => MaintenanceStatus::Diproses,
                'reported_at' => '2026-12-21 10:15:00',
                'completed_at' => null,
                'asset_status' => AssetStatus::Rusak,
            ],
            [
                'asset_code' => 'ELK-002',
                'issue_description' => 'Lampu proyektor redup dan kipas berbunyi keras.',
                'action_taken' => 'Pembersihan filter udara dan penggantian lampu proyektor.',
                'status' => MaintenanceStatus::Selesai,
                'reported_at' => '2026-12-18 09:00:00',
                'completed_at' => '2026-12-20 14:00:00',
                'asset_status' => AssetStatus::Tersedia,
            ],
        ];

        foreach ($maintenances as $maintenance) {
            $asset = Asset::where('code', $maintenance['asset_code'])->firstOrFail();

            Maintenance::updateOrCreate(
                [
                    'asset_id' => $asset->id,
                    'issue_description' => $maintenance['issue_description'],
                ],
                [
                    'reported_by' => $petugas->id,
                    'action_taken' => $maintenance['action_taken'],
                    'status' => $maintenance['status'],
                    'reported_at' => $maintenance['reported_at'],
                    'completed_at' => $maintenance['completed_at'],
                ],
            );

            if ($maintenance['asset_status'] !== null) {
                $asset->update(['status' => $maintenance['asset_status']]);
            }
        }
    }
}
