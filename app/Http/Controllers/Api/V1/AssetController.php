<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Assets')]
class AssetController extends Controller
{
    /**
     * Daftar aset.
     *
     * Mengembalikan daftar aset beserta relasi kategori dan lokasi yang dipaginasi
     * sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $assets = Asset::query()
            ->with(['category', 'location'])
            ->latest()
            ->paginate(15);

        return AssetResource::collection($assets);
    }

    /**
     * Detail aset.
     *
     * Mengembalikan detail satu aset beserta relasi kategori dan lokasi berdasarkan ID.
     */
    public function show(Asset $asset): AssetResource
    {
        $asset->loadMissing(['category', 'location']);

        return new AssetResource($asset);
    }

    /**
     * Tambah aset.
     *
     * Membuat data aset baru. Status default adalah tersedia jika tidak dikirim.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreAssetRequest $request): JsonResponse
    {
        $asset = Asset::create($request->validated());
        $asset->load(['category', 'location']);

        return (new AssetResource($asset))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui aset.
     *
     * PUT mengganti seluruh data aset sehingga semua field wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateAssetRequest $request, Asset $asset): AssetResource
    {
        $asset->update($request->validated());

        return new AssetResource($asset->refresh()->load(['category', 'location']));
    }

    /**
     * Hapus aset.
     *
     * Menghapus aset menggunakan soft delete.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Asset $asset): Response
    {
        $asset->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan aset.
     *
     * Memulihkan aset yang sudah dihapus (soft delete) berdasarkan ID.
     * Hanya admin yang dapat mengakses.
     */
    public function restore(int $id): AssetResource
    {
        $asset = Asset::withTrashed()->findOrFail($id);
        $asset->restore();

        return new AssetResource($asset->refresh()->load(['category', 'location']));
    }
}
