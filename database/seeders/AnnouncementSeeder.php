<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $creator = User::firstOrCreate(
            ['email' => 'admin@kampus.ac.id'],
            [
                'name' => 'Admin Kampus',
                'password' => 'password',
                'role' => Role::Admin,
            ],
        );

        $announcements = [
            [
                'title' => 'Jadwal Peminjaman Aset Semester Ganjil',
                'content' => 'Peminjaman aset kampus untuk kegiatan akademik semester ganjil dibuka setiap hari kerja pukul 08.00-16.00 WIB.',
                'published_at' => '2026-12-01 08:00:00',
            ],
            [
                'title' => 'Perawatan Berkala Laboratorium Komputer',
                'content' => 'Laboratorium Komputer B-201 akan menjalani perawatan berkala sehingga tidak dapat digunakan pada akhir pekan.',
                'published_at' => '2026-12-15 09:00:00',
            ],
            [
                'title' => 'Pengembalian Aset Sebelum Masa Libur',
                'content' => 'Seluruh aset yang dipinjam harus dikembalikan paling lambat sehari sebelum masa libur kampus dimulai.',
                'published_at' => '2026-12-20 10:00:00',
            ],
            [
                'title' => 'Pembukaan Layanan Peminjaman Tahun Baru',
                'content' => 'Informasi jadwal pembukaan layanan peminjaman aset pada awal tahun akan segera diumumkan.',
                'published_at' => null,
            ],
        ];

        foreach ($announcements as $announcement) {
            $announcementModel = Announcement::withTrashed()->firstOrNew([
                'title' => $announcement['title'],
            ]);

            $announcementModel->fill([
                'title' => $announcement['title'],
                'content' => $announcement['content'],
                'published_at' => $announcement['published_at'],
                'created_by' => $creator->id,
            ]);
            $announcementModel->deleted_at = null;
            $announcementModel->save();
        }
    }
}
