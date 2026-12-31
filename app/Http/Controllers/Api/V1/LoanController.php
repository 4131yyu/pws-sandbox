<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoanStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Loans')]
class LoanController extends Controller
{
    /**
     * Daftar peminjaman.
     *
     * Mengembalikan daftar peminjaman beserta relasi pengguna dan pemrosesnya yang dipaginasi
     * sebanyak 15 data per halaman. Mahasiswa hanya melihat peminjaman miliknya sendiri,
     * sedangkan petugas dan admin melihat seluruh peminjaman.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $loans = Loan::query()
            ->with(['user', 'processor'])
            ->when(
                $user->role === Role::Mahasiswa,
                fn ($query) => $query->whereBelongsTo($user, 'user'),
            )
            ->latest()
            ->paginate(15);

        return LoanResource::collection($loans);
    }

    /**
     * Detail peminjaman.
     *
     * Mengembalikan detail satu peminjaman beserta relasi pengguna dan pemrosesnya.
     * Mahasiswa hanya dapat melihat peminjaman miliknya sendiri.
     */
    public function show(Request $request, Loan $loan): LoanResource
    {
        $user = $request->user();

        if ($user->role === Role::Mahasiswa) {
            abort_unless($loan->user_id === $user->id, 403, 'Anda tidak dapat melihat peminjaman milik pengguna lain.');
        }

        $loan->loadMissing(['user', 'processor']);

        return new LoanResource($loan);
    }

    /**
     * Tambah peminjaman.
     *
     * Membuat pengajuan peminjaman baru atas nama pengguna yang login dengan status awal diajukan.
     * Field status, processed_by, returned_at, dan rejection_reason tidak dapat diisi melalui endpoint ini.
     *
     * @status 201
     */
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = Loan::create(array_merge(
            $request->validated(),
            ['user_id' => $request->user()->id],
        ));
        $loan->load(['user', 'processor']);

        return (new LoanResource($loan))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui peminjaman.
     *
     * PUT mengganti seluruh data peminjaman sehingga purpose, loan_date, dan due_date wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja. Status peminjaman hanya dapat diubah
     * melalui endpoint aksi. Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateLoanRequest $request, Loan $loan): LoanResource
    {
        $loan->update($request->validated());

        return new LoanResource($loan->refresh()->load(['user', 'processor']));
    }

    /**
     * Hapus peminjaman.
     *
     * Menghapus data peminjaman berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Loan $loan): Response
    {
        $loan->delete();

        return response()->noContent();
    }

    /**
     * Setujui peminjaman.
     *
     * Mengubah status peminjaman dari diajukan menjadi disetujui dan mencatat pemrosesnya.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function approve(Request $request, Loan $loan): LoanResource
    {
        $loan = $this->transition($loan, LoanStatus::Diajukan, LoanStatus::Disetujui, [
            'processed_by' => $request->user()->id,
        ]);

        return new LoanResource($loan);
    }

    /**
     * Tolak peminjaman.
     *
     * Mengubah status peminjaman dari diajukan menjadi ditolak, mencatat pemrosesnya,
     * dan menyimpan alasan penolakan.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function reject(RejectLoanRequest $request, Loan $loan): LoanResource
    {
        $loan = $this->transition($loan, LoanStatus::Diajukan, LoanStatus::Ditolak, [
            'processed_by' => $request->user()->id,
            'rejection_reason' => $request->validated('rejection_reason'),
        ]);

        return new LoanResource($loan);
    }

    /**
     * Serahkan peminjaman.
     *
     * Mengubah status peminjaman dari disetujui menjadi dipinjam dan mencatat pemrosesnya.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function handover(Request $request, Loan $loan): LoanResource
    {
        $loan = $this->transition($loan, LoanStatus::Disetujui, LoanStatus::Dipinjam, [
            'processed_by' => $request->user()->id,
        ]);

        return new LoanResource($loan);
    }

    /**
     * Catat pengembalian peminjaman.
     *
     * Mengubah status peminjaman dari dipinjam menjadi dikembalikan, mencatat waktu pengembalian
     * dan pemrosesnya. Hanya admin dan petugas yang dapat mengakses.
     */
    public function return(Request $request, Loan $loan): LoanResource
    {
        $loan = $this->transition($loan, LoanStatus::Dipinjam, LoanStatus::Dikembalikan, [
            'processed_by' => $request->user()->id,
            'returned_at' => now(),
        ]);

        return new LoanResource($loan);
    }

    /**
     * Batalkan peminjaman.
     *
     * Mengubah status peminjaman dari diajukan menjadi dibatalkan.
     * Hanya mahasiswa pemilik peminjaman yang dapat mengakses.
     */
    public function cancel(Request $request, Loan $loan): LoanResource
    {
        $user = $request->user();

        abort_unless($loan->user_id === $user->id, 403, 'Anda hanya dapat membatalkan peminjaman milik sendiri.');

        $loan = $this->transition($loan, LoanStatus::Diajukan, LoanStatus::Dibatalkan);

        return new LoanResource($loan);
    }

    /**
     * Apply a status transition to the loan.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Loan $loan, LoanStatus $from, LoanStatus $to, array $attributes = []): Loan
    {
        if ($loan->status !== $from) {
            abort(422, "Peminjaman berstatus {$loan->status->value} tidak dapat diubah menjadi {$to->value}.");
        }

        $loan->update(array_merge(['status' => $to], $attributes));

        return $loan->refresh()->load(['user', 'processor']);
    }
}
