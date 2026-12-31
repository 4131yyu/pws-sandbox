<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            ['name' => 'Fakultas Teknik', 'code' => 'FT', 'description' => 'Unit pengelola aset untuk Fakultas Teknik.'],
            ['name' => 'Fakultas Ekonomi dan Bisnis', 'code' => 'FEB', 'description' => 'Unit pengelola aset untuk Fakultas Ekonomi dan Bisnis.'],
            ['name' => 'Fakultas Sains dan Matematika', 'code' => 'FSM', 'description' => 'Unit pengelola aset untuk Fakultas Sains dan Matematika.'],
            ['name' => 'Fakultas Ilmu Sosial dan Ilmu Politik', 'code' => 'FISIP', 'description' => 'Unit pengelola aset untuk Fakultas Ilmu Sosial dan Ilmu Politik.'],
            ['name' => 'Fakultas Keguruan dan Ilmu Pendidikan', 'code' => 'FKIP', 'description' => 'Unit pengelola aset untuk Fakultas Keguruan dan Ilmu Pendidikan.'],
            ['name' => 'Biro Umum dan Aset', 'code' => 'BUA', 'description' => 'Unit pengelola aset untuk kebutuhan administrasi kampus.'],
        ];

        foreach ($departments as $department) {
            $departmentModel = Department::withTrashed()->firstOrNew([
                'code' => $department['code'],
            ]);

            $departmentModel->fill($department);
            $departmentModel->deleted_at = null;
            $departmentModel->save();
        }
    }
}
