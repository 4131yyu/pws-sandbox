<?php

namespace Database\Seeders;

use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [
            [
                'name' => 'PT Elektronik Nusantara',
                'contact_person' => 'Budi Santoso',
                'phone' => '021-5550101',
                'email' => 'sales@elektroniknusantara.co.id',
                'address' => 'Jl. Merdeka No. 10, Jakarta Pusat.',
            ],
            [
                'name' => 'CV Sumber Furnitur',
                'contact_person' => 'Siti Aminah',
                'phone' => '022-5550202',
                'email' => 'pemesanan@sumberfurnitur.co.id',
                'address' => 'Jl. Industri Raya No. 25, Bandung.',
            ],
            [
                'name' => 'PT Alat Laboratorium Mandiri',
                'contact_person' => 'Andi Wijaya',
                'phone' => '031-5550303',
                'email' => 'info@alatlaboratoriummandiri.co.id',
                'address' => 'Jl. Pendidikan No. 8, Surabaya.',
            ],
            [
                'name' => 'Toko Perlengkapan Olahraga Jaya',
                'contact_person' => 'Rudi Hartono',
                'phone' => '0274-5550404',
                'email' => 'olahragajaya@mail.co.id',
                'address' => 'Jl. Kaliurang Km. 5, Yogyakarta.',
            ],
            [
                'name' => 'PT Kebersihan Prima',
                'contact_person' => 'Dewi Lestari',
                'phone' => '024-5550505',
                'email' => 'layanan@kebersihanprima.co.id',
                'address' => 'Jl. Pandanaran No. 12, Semarang.',
            ],
        ];

        foreach ($vendors as $vendor) {
            $vendorModel = Vendor::withTrashed()->firstOrNew([
                'name' => $vendor['name'],
            ]);

            $vendorModel->contact_person = $vendor['contact_person'];
            $vendorModel->phone = $vendor['phone'];
            $vendorModel->email = $vendor['email'];
            $vendorModel->address = $vendor['address'];
            $vendorModel->deleted_at = null;
            $vendorModel->save();
        }
    }
}
