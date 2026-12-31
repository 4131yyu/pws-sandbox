<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoanReportTest extends TestCase
{
    use RefreshDatabase;

    private function api(string $method, string $uri, array $data = [], ?string $token = null): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();

        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->json($method, $uri, $data, $headers);
    }

    private function tokenFor(User $user): string
    {
        return $this->api('POST', '/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('data.access_token');
    }

    private function createLoan(User $user, LoanStatus $status, string $purpose): Loan
    {
        return Loan::create([
            'user_id' => $user->id,
            'status' => $status,
            'purpose' => $purpose,
            'loan_date' => '2027-01-05',
            'due_date' => '2027-01-07',
        ]);
    }

    public function test_admin_gets_loan_summary_counts_by_status(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->createLoan($owner, LoanStatus::Diajukan, 'Pengajuan pertama.');
        $this->createLoan($owner, LoanStatus::Diajukan, 'Pengajuan kedua.');
        $this->createLoan($owner, LoanStatus::Disetujui, 'Peminjaman disetujui.');
        $this->createLoan($owner, LoanStatus::Ditolak, 'Peminjaman ditolak.');
        $this->createLoan($owner, LoanStatus::Dipinjam, 'Peminjaman berjalan.');
        $this->createLoan($owner, LoanStatus::Dikembalikan, 'Peminjaman dikembalikan.');
        $this->createLoan($owner, LoanStatus::Dibatalkan, 'Peminjaman dibatalkan.');

        $this->api('GET', '/api/v1/reports/loans-summary', token: $token)
            ->assertOk()
            ->assertJsonPath('data.total', 7)
            ->assertJsonPath('data.diajukan', 2)
            ->assertJsonPath('data.disetujui', 1)
            ->assertJsonPath('data.ditolak', 1)
            ->assertJsonPath('data.dipinjam', 1)
            ->assertJsonPath('data.dikembalikan', 1)
            ->assertJsonPath('data.dibatalkan', 1);
    }

    public function test_non_admin_roles_are_forbidden_and_guest_is_unauthenticated_for_loan_summary(): void
    {
        foreach ([
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
        ] as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/reports/loans-summary', token: $token)
                ->assertForbidden();
        }

        $this->api('GET', '/api/v1/reports/loans-summary')
            ->assertUnauthorized();
    }
}
