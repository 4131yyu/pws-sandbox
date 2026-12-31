<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteMaintenanceRequest;
use App\Http\Requests\StoreMaintenanceRequest;
use App\Http\Requests\UpdateMaintenanceRequest;
use App\Http\Resources\MaintenanceResource;
use App\Models\Maintenance;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

#[Group('Maintenances')]
class MaintenanceController extends Controller
{
    /**
     * Daftar perawatan aset.
     *
     * Mengembalikan daftar catatan perawatan beserta relasi aset dan pelapornya yang dipaginasi
     * sebanyak 15 data per halaman.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function index(): AnonymousResourceCollection
    {
        $maintenances = Maintenance::query()
            ->with(['asset', 'reporter'])
            ->latest()
            ->paginate(15);

        return MaintenanceResource::collection($maintenances);
    }

    /**
     * Detail perawatan aset.
     *
     * Mengembalikan detail satu catatan perawatan beserta relasi aset dan pelapornya.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function show(Maintenance $maintenance): MaintenanceResource
    {
        $maintenance->loadMissing(['asset', 'reporter']);

        return new MaintenanceResource($maintenance);
    }

    /**
     * Tambah perawatan aset.
     *
     * Membuat catatan perawatan baru dengan status awal dilaporkan dan reported_by diambil dari
     * pengguna yang login. reported_at diisi waktu saat ini jika tidak dikirim. Field status dan
     * completed_at tidak dapat diisi melalui endpoint ini.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreMaintenanceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['reported_at'] = $data['reported_at'] ?? now();

        $maintenance = Maintenance::create(array_merge(
            $data,
            ['reported_by' => $request->user()->id],
        ));
        $maintenance->load(['asset', 'reporter']);

        return (new MaintenanceResource($maintenance))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui perawatan aset.
     *
     * PUT mengganti data perawatan sehingga asset_id, issue_description, dan action_taken wajib
     * dikirim (action_taken boleh null), sedangkan PATCH hanya mengubah field yang dikirim saja.
     * reported_by, status, dan completed_at tidak dapat diubah melalui endpoint ini.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateMaintenanceRequest $request, Maintenance $maintenance): MaintenanceResource
    {
        $maintenance->update($request->validated());

        return new MaintenanceResource($maintenance->refresh()->load(['asset', 'reporter']));
    }

    /**
     * Hapus perawatan aset.
     *
     * Menghapus catatan perawatan berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Maintenance $maintenance): Response
    {
        $maintenance->delete();

        return response()->noContent();
    }

    /**
     * Selesaikan perawatan aset.
     *
     * Menandai perawatan sebagai selesai, mengisi completed_at dengan waktu saat ini, dan
     * mengembalikan status aset terkait menjadi tersedia. action_taken dapat dikirim secara
     * opsional untuk mencatat tindakan terakhir. Perawatan yang sudah selesai tidak dapat
     * diselesaikan kembali.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function complete(CompleteMaintenanceRequest $request, Maintenance $maintenance): MaintenanceResource
    {
        if ($maintenance->status === MaintenanceStatus::Selesai) {
            abort(422, 'Perawatan sudah selesai.');
        }

        $validated = $request->validated();

        $maintenance = DB::transaction(function () use ($maintenance, $validated): Maintenance {
            $attributes = [
                'status' => MaintenanceStatus::Selesai,
                'completed_at' => now(),
            ];

            if (array_key_exists('action_taken', $validated)) {
                $attributes['action_taken'] = $validated['action_taken'];
            }

            $maintenance->update($attributes);
            $maintenance->asset()->update(['status' => AssetStatus::Tersedia]);

            return $maintenance->refresh()->load(['asset', 'reporter']);
        });

        return new MaintenanceResource($maintenance);
    }
}
