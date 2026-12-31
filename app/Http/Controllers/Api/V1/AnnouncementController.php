<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Announcements')]
class AnnouncementController extends Controller
{
    /**
     * Daftar pengumuman.
     *
     * Mengembalikan daftar pengumuman beserta relasi pembuatnya yang dipaginasi
     * sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $announcements = Announcement::query()
            ->with('creator')
            ->latest()
            ->paginate(15);

        return AnnouncementResource::collection($announcements);
    }

    /**
     * Detail pengumuman.
     *
     * Mengembalikan detail satu pengumuman beserta relasi pembuatnya berdasarkan ID.
     */
    public function show(Announcement $announcement): AnnouncementResource
    {
        $announcement->loadMissing('creator');

        return new AnnouncementResource($announcement);
    }

    /**
     * Tambah pengumuman.
     *
     * Membuat pengumuman baru dengan created_by diambil dari pengguna yang login.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $announcement = Announcement::create(array_merge(
            $request->validated(),
            ['created_by' => $request->user()->id],
        ));
        $announcement->load('creator');

        return (new AnnouncementResource($announcement))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui pengumuman.
     *
     * PUT mengganti seluruh data pengumuman sehingga title, content, dan published_at wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja. created_by tidak dapat diubah.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): AnnouncementResource
    {
        $announcement->update($request->validated());

        return new AnnouncementResource($announcement->refresh()->load('creator'));
    }

    /**
     * Hapus pengumuman.
     *
     * Menghapus pengumuman menggunakan soft delete.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Announcement $announcement): Response
    {
        $announcement->delete();

        return response()->noContent();
    }
}
