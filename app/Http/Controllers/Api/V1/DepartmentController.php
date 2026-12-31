<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Departments')]
class DepartmentController extends Controller
{
    /**
     * Daftar departemen.
     *
     * Mengembalikan daftar departemen (unit kerja/fakultas pengelola aset) yang dipaginasi
     * sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $departments = Department::query()
            ->latest()
            ->paginate(15);

        return DepartmentResource::collection($departments);
    }

    /**
     * Detail departemen.
     *
     * Mengembalikan detail satu departemen berdasarkan ID.
     */
    public function show(Department $department): DepartmentResource
    {
        return new DepartmentResource($department);
    }

    /**
     * Tambah departemen.
     *
     * Membuat data departemen baru dengan nama dan kode yang unik.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $department = Department::create($request->validated());

        return (new DepartmentResource($department))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui departemen.
     *
     * PUT mengganti seluruh data departemen sehingga name, code, dan description wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateDepartmentRequest $request, Department $department): DepartmentResource
    {
        $department->update($request->validated());

        return new DepartmentResource($department->refresh());
    }

    /**
     * Hapus departemen.
     *
     * Menghapus departemen menggunakan soft delete.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Department $department): Response
    {
        $department->delete();

        return response()->noContent();
    }
}
