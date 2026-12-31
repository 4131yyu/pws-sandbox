<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVendorRequest;
use App\Http\Requests\UpdateVendorRequest;
use App\Http\Resources\VendorResource;
use App\Models\Vendor;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Vendors')]
class VendorController extends Controller
{
    /**
     * Daftar vendor.
     *
     * Mengembalikan daftar vendor yang dipaginasi sebanyak 15 data per halaman.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function index(): AnonymousResourceCollection
    {
        $vendors = Vendor::query()
            ->latest()
            ->paginate(15);

        return VendorResource::collection($vendors);
    }

    /**
     * Detail vendor.
     *
     * Mengembalikan detail satu vendor berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function show(Vendor $vendor): VendorResource
    {
        return new VendorResource($vendor);
    }

    /**
     * Tambah vendor.
     *
     * Membuat data vendor baru dengan nama yang unik. Field kontak, telepon, email,
     * dan alamat bersifat opsional.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreVendorRequest $request): JsonResponse
    {
        $vendor = Vendor::create($request->validated());

        return (new VendorResource($vendor))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui vendor.
     *
     * PUT mengganti seluruh data vendor sehingga name, contact_person, phone, email, dan address
     * wajib dikirim (boleh null untuk field opsional), sedangkan PATCH hanya mengubah field yang
     * dikirim saja.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateVendorRequest $request, Vendor $vendor): VendorResource
    {
        $vendor->update($request->validated());

        return new VendorResource($vendor->refresh());
    }

    /**
     * Hapus vendor.
     *
     * Menghapus vendor menggunakan soft delete sehingga data tidak tampil pada pembacaan biasa.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Vendor $vendor): Response
    {
        $vendor->delete();

        return response()->noContent();
    }
}
