<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoanExtensionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanExtensionRequest;
use App\Http\Requests\UpdateLoanExtensionRequest;
use App\Http\Resources\LoanExtensionResource;
use App\Models\LoanExtension;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

#[Group('Loan Extensions')]
class LoanExtensionController extends Controller
{
    /**
     * Daftar perpanjangan peminjaman.
     *
     * Mengembalikan daftar pengajuan perpanjangan beserta relasi peminjaman dan pemrosesnya
     * yang dipaginasi sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $loanExtensions = LoanExtension::query()
            ->with(['loan', 'processor'])
            ->latest()
            ->paginate(15);

        return LoanExtensionResource::collection($loanExtensions);
    }

    /**
     * Detail perpanjangan peminjaman.
     *
     * Mengembalikan detail satu pengajuan perpanjangan beserta relasi peminjaman dan pemrosesnya.
     */
    public function show(LoanExtension $loanExtension): LoanExtensionResource
    {
        $loanExtension->loadMissing(['loan', 'processor']);

        return new LoanExtensionResource($loanExtension);
    }

    /**
     * Tambah perpanjangan peminjaman.
     *
     * Membuat pengajuan perpanjangan baru dengan status awal diajukan. Tanggal perpanjangan
     * harus setelah tanggal jatuh tempo peminjaman saat ini.
     * Status dan processed_by tidak dapat diisi melalui endpoint ini.
     *
     * @status 201
     */
    public function store(StoreLoanExtensionRequest $request): JsonResponse
    {
        $loanExtension = LoanExtension::create($request->validated());
        $loanExtension->load(['loan', 'processor']);

        return (new LoanExtensionResource($loanExtension))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui perpanjangan peminjaman.
     *
     * PUT mengganti seluruh data pengajuan sehingga loan_id, requested_due_date, dan reason wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja. Status perpanjangan hanya dapat diubah
     * melalui endpoint aksi. Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateLoanExtensionRequest $request, LoanExtension $loanExtension): LoanExtensionResource
    {
        $loanExtension->update($request->validated());

        return new LoanExtensionResource($loanExtension->refresh()->load(['loan', 'processor']));
    }

    /**
     * Hapus perpanjangan peminjaman.
     *
     * Menghapus pengajuan perpanjangan berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(LoanExtension $loanExtension): Response
    {
        $loanExtension->delete();

        return response()->noContent();
    }

    /**
     * Setujui perpanjangan peminjaman.
     *
     * Mengubah status perpanjangan dari diajukan menjadi disetujui, mencatat pemrosesnya,
     * dan memperbarui tanggal jatuh tempo peminjaman menjadi requested_due_date.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function approve(Request $request, LoanExtension $loanExtension): LoanExtensionResource
    {
        if ($loanExtension->status !== LoanExtensionStatus::Diajukan) {
            abort(422, "Perpanjangan berstatus {$loanExtension->status->value} tidak dapat disetujui.");
        }

        DB::transaction(function () use ($request, $loanExtension): void {
            $loanExtension->update([
                'status' => LoanExtensionStatus::Disetujui,
                'processed_by' => $request->user()->id,
            ]);

            $loanExtension->loan()->update([
                'due_date' => $loanExtension->requested_due_date,
            ]);
        });

        return new LoanExtensionResource($loanExtension->refresh()->load(['loan', 'processor']));
    }

    /**
     * Tolak perpanjangan peminjaman.
     *
     * Mengubah status perpanjangan dari diajukan menjadi ditolak dan mencatat pemrosesnya
     * tanpa mengubah tanggal jatuh tempo peminjaman.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function reject(Request $request, LoanExtension $loanExtension): LoanExtensionResource
    {
        if ($loanExtension->status !== LoanExtensionStatus::Diajukan) {
            abort(422, "Perpanjangan berstatus {$loanExtension->status->value} tidak dapat ditolak.");
        }

        $loanExtension->update([
            'status' => LoanExtensionStatus::Ditolak,
            'processed_by' => $request->user()->id,
        ]);

        return new LoanExtensionResource($loanExtension->refresh()->load(['loan', 'processor']));
    }
}
