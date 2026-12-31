<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanItemRequest;
use App\Http\Requests\UpdateLoanItemRequest;
use App\Http\Resources\LoanItemResource;
use App\Models\LoanItem;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Loan Items')]
class LoanItemController extends Controller
{
    /**
     * Daftar item peminjaman.
     *
     * Mengembalikan daftar item peminjaman beserta relasi peminjaman dan asetnya yang dipaginasi
     * sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $loanItems = LoanItem::query()
            ->with(['loan', 'asset'])
            ->latest()
            ->paginate(15);

        return LoanItemResource::collection($loanItems);
    }

    /**
     * Detail item peminjaman.
     *
     * Mengembalikan detail satu item peminjaman beserta relasi peminjaman dan asetnya berdasarkan ID.
     */
    public function show(LoanItem $loanItem): LoanItemResource
    {
        $loanItem->loadMissing(['loan', 'asset']);

        return new LoanItemResource($loanItem);
    }

    /**
     * Tambah item peminjaman.
     *
     * Menambahkan aset ke dalam peminjaman. Pasangan peminjaman dan aset tidak boleh duplikat.
     * Hanya admin dan petugas yang dapat mengakses.
     *
     * @status 201
     */
    public function store(StoreLoanItemRequest $request): JsonResponse
    {
        $loanItem = LoanItem::create($request->validated());
        $loanItem->load(['loan', 'asset']);

        return (new LoanItemResource($loanItem))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui item peminjaman.
     *
     * PUT mengganti seluruh data item peminjaman sehingga loan_id dan asset_id wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateLoanItemRequest $request, LoanItem $loanItem): LoanItemResource
    {
        $loanItem->update($request->validated());

        return new LoanItemResource($loanItem->refresh()->load(['loan', 'asset']));
    }

    /**
     * Hapus item peminjaman.
     *
     * Menghapus aset dari peminjaman berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(LoanItem $loanItem): Response
    {
        $loanItem->delete();

        return response()->noContent();
    }
}
