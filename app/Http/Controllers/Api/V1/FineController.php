<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FineStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFineRequest;
use App\Http\Requests\UpdateFineRequest;
use App\Http\Resources\FineResource;
use App\Models\Fine;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Fines')]
class FineController extends Controller
{
    /**
     * Daftar denda.
     *
     * Mengembalikan daftar denda beserta relasi peminjamannya yang dipaginasi sebanyak 15 data
     * per halaman. Mahasiswa hanya melihat denda dari peminjaman miliknya sendiri, sedangkan
     * petugas dan admin melihat seluruh denda.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $fines = Fine::query()
            ->with('loan')
            ->when(
                $user->role === Role::Mahasiswa,
                fn ($query) => $query->whereHas(
                    'loan',
                    fn ($loanQuery) => $loanQuery->where('user_id', $user->id),
                ),
            )
            ->latest()
            ->paginate(15);

        return FineResource::collection($fines);
    }

    /**
     * Detail denda.
     *
     * Mengembalikan detail satu denda beserta relasi peminjamannya.
     * Mahasiswa hanya dapat melihat denda dari peminjaman miliknya sendiri.
     */
    public function show(Request $request, Fine $fine): FineResource
    {
        $fine->loadMissing('loan');

        if ($request->user()->role === Role::Mahasiswa) {
            abort_unless(
                $fine->loan->user_id === $request->user()->id,
                403,
                'Anda tidak dapat melihat denda milik pengguna lain.',
            );
        }

        return new FineResource($fine);
    }

    /**
     * Tambah denda.
     *
     * Membuat data denda baru dengan status awal belum_dibayar dan paid_at kosong.
     * Field status dan paid_at tidak dapat diisi melalui endpoint ini.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreFineRequest $request): JsonResponse
    {
        $fine = Fine::create($request->validated());
        $fine->load('loan');

        return (new FineResource($fine))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui denda.
     *
     * PUT mengganti seluruh data denda sehingga loan_id, amount, dan reason wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja. Status dan paid_at hanya dapat
     * diubah melalui endpoint pembayaran. Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateFineRequest $request, Fine $fine): FineResource
    {
        $fine->update($request->validated());

        return new FineResource($fine->refresh()->load('loan'));
    }

    /**
     * Hapus denda.
     *
     * Menghapus data denda berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Fine $fine): Response
    {
        $fine->delete();

        return response()->noContent();
    }

    /**
     * Bayar denda.
     *
     * Menandai denda sebagai lunas dan mencatat waktu pembayaran pada paid_at.
     * Denda yang sudah lunas tidak dapat dibayar kembali.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function pay(Fine $fine): FineResource
    {
        if ($fine->status === FineStatus::Lunas) {
            abort(422, 'Denda sudah lunas.');
        }

        $fine->update([
            'status' => FineStatus::Lunas,
            'paid_at' => now(),
        ]);

        return new FineResource($fine->refresh()->load('loan'));
    }
}
