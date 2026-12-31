<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\Loan;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Reports')]
class ReportController extends Controller
{
    /**
     * Ringkasan peminjaman.
     *
     * Mengembalikan total peminjaman dan jumlah peminjaman untuk setiap status.
     * Hanya admin yang dapat mengakses.
     */
    public function loansSummary(): JsonResponse
    {
        $counts = Loan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => [
                'total' => (int) $counts->sum(),
                'diajukan' => (int) ($counts[LoanStatus::Diajukan->value] ?? 0),
                'disetujui' => (int) ($counts[LoanStatus::Disetujui->value] ?? 0),
                'ditolak' => (int) ($counts[LoanStatus::Ditolak->value] ?? 0),
                'dipinjam' => (int) ($counts[LoanStatus::Dipinjam->value] ?? 0),
                'dikembalikan' => (int) ($counts[LoanStatus::Dikembalikan->value] ?? 0),
                'dibatalkan' => (int) ($counts[LoanStatus::Dibatalkan->value] ?? 0),
            ],
        ]);
    }
}
