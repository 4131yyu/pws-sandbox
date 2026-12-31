<?php

namespace Tests\Feature;

use App\Enums\LoanExtensionStatus;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\User;
use Database\Seeders\LoanExtensionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoanExtensionTest extends TestCase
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

    private function createLoan(
        User $user,
        string $dueDate = '2027-01-07',
        string $purpose = 'Peminjaman alat untuk kegiatan kampus.',
    ): Loan {
        return Loan::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'loan_date' => '2027-01-05',
            'due_date' => $dueDate,
        ]);
    }

    private function createLoanExtension(
        Loan $loan,
        string $requestedDueDate = '2027-01-20',
        string $reason = 'Kegiatan berlanjut hingga akhir pekan.',
        LoanExtensionStatus $status = LoanExtensionStatus::Diajukan,
        ?User $processor = null,
    ): LoanExtension {
        return LoanExtension::create([
            'loan_id' => $loan->id,
            'requested_due_date' => $requestedDueDate,
            'reason' => $reason,
            'status' => $status,
            'processed_by' => $processor?->id,
        ]);
    }

    public function test_index_returns_paginated_loan_extensions_with_relations(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $processor = User::factory()->petugas()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->createLoanExtension(
                $loan,
                requestedDueDate: '2027-01-20',
                reason: 'Alasan perpanjangan '.$index,
                status: LoanExtensionStatus::Disetujui,
                processor: $processor,
            );
        }

        $this->api('GET', '/api/v1/loan-extensions', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.loan_id', $loan->id)
            ->assertJsonPath('data.0.requested_due_date', '2027-01-20')
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.processed_by', $processor->id)
            ->assertJsonPath('data.0.loan.id', $loan->id)
            ->assertJsonPath('data.0.loan.purpose', 'Peminjaman alat untuk kegiatan kampus.')
            ->assertJsonPath('data.0.processor.id', $processor->id)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'loan_id',
                        'requested_due_date',
                        'reason',
                        'status',
                        'processed_by',
                        'loan' => [
                            'id',
                            'user_id',
                            'processed_by',
                            'status',
                            'purpose',
                            'loan_date',
                            'due_date',
                            'returned_at',
                            'rejection_reason',
                            'created_at',
                            'updated_at',
                        ],
                        'processor' => [
                            'id',
                            'name',
                            'email',
                            'role',
                            'created_at',
                        ],
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_all_roles_can_view_loan_extension_detail_with_relations(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $loanExtension = $this->createLoanExtension($loan);

        $users = [
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/loan-extensions/'.$loanExtension->id, token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $loanExtension->id)
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.requested_due_date', '2027-01-20')
                ->assertJsonPath('data.reason', 'Kegiatan berlanjut hingga akhir pekan.')
                ->assertJsonPath('data.status', 'diajukan')
                ->assertJsonPath('data.processed_by', null)
                ->assertJsonPath('data.processor', null)
                ->assertJsonPath('data.loan.id', $loan->id);
        }
    }

    public function test_authenticated_user_can_request_loan_extension(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $requester = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor($requester);

        $this->api('POST', '/api/v1/loan-extensions', [
            'loan_id' => $loan->id,
            'requested_due_date' => '2027-01-20',
            'reason' => 'Kegiatan berlanjut hingga akhir pekan.',
            'status' => 'disetujui',
            'processed_by' => $requester->id,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.loan_id', $loan->id)
            ->assertJsonPath('data.requested_due_date', '2027-01-20')
            ->assertJsonPath('data.reason', 'Kegiatan berlanjut hingga akhir pekan.')
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.processed_by', null)
            ->assertJsonPath('data.processor', null)
            ->assertJsonPath('data.loan.id', $loan->id);

        $this->assertDatabaseHas('loan_extensions', [
            'loan_id' => $loan->id,
            'requested_due_date' => '2027-01-20 00:00:00',
            'reason' => 'Kegiatan berlanjut hingga akhir pekan.',
            'status' => 'diajukan',
            'processed_by' => null,
        ]);
    }

    public function test_store_validates_payload_and_requested_due_date(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('POST', '/api/v1/loan-extensions', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'requested_due_date', 'reason']);

        $this->api('POST', '/api/v1/loan-extensions', [
            'loan_id' => 999999,
            'requested_due_date' => '2027-01-20',
            'reason' => 'Alasan.',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id']);

        foreach (['2027-01-07', '2027-01-06'] as $requestedDueDate) {
            $this->api('POST', '/api/v1/loan-extensions', [
                'loan_id' => $loan->id,
                'requested_due_date' => $requestedDueDate,
                'reason' => 'Alasan.',
            ], $token)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['requested_due_date']);
        }

        $this->assertDatabaseCount('loan_extensions', 0);
    }

    public function test_staff_can_update_loan_extension_with_put_and_patch(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $firstLoan = $this->createLoan($owner, '2027-01-07', 'Peminjaman pertama.');
        $secondLoan = $this->createLoan($owner, '2027-01-25', 'Peminjaman kedua.');
        $loanExtension = $this->createLoanExtension($firstLoan);
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $petugasToken = $this->tokenFor($petugas);
        $adminToken = $this->tokenFor($admin);

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'reason' => 'Alasan diperbarui oleh petugas.',
            'status' => 'disetujui',
            'processed_by' => $petugas->id,
        ], $petugasToken)
            ->assertOk()
            ->assertJsonPath('data.reason', 'Alasan diperbarui oleh petugas.')
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.processed_by', null);

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'loan_id' => $secondLoan->id,
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['requested_due_date']);

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'loan_id' => $secondLoan->id,
            'requested_due_date' => '2027-02-01',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $secondLoan->id)
            ->assertJsonPath('data.requested_due_date', '2027-02-01')
            ->assertJsonPath('data.loan.id', $secondLoan->id);

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'requested_due_date' => '2027-01-10',
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['requested_due_date']);

        $this->api('PUT', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'reason' => 'Hanya mengirim alasan.',
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'requested_due_date']);

        $this->api('PUT', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'loan_id' => $firstLoan->id,
            'requested_due_date' => '2027-02-15',
            'reason' => 'Data final perpanjangan.',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $firstLoan->id)
            ->assertJsonPath('data.requested_due_date', '2027-02-15')
            ->assertJsonPath('data.reason', 'Data final perpanjangan.')
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.processed_by', null);

        $this->assertDatabaseHas('loan_extensions', [
            'id' => $loanExtension->id,
            'loan_id' => $firstLoan->id,
            'requested_due_date' => '2027-02-15 00:00:00',
            'reason' => 'Data final perpanjangan.',
            'status' => 'diajukan',
            'processed_by' => null,
        ]);
    }

    public function test_mahasiswa_cannot_update_or_delete_loan_extension(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $loanExtension = $this->createLoanExtension($loan);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('PUT', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'loan_id' => $loan->id,
            'requested_due_date' => '2027-02-01',
            'reason' => 'Alasan baru.',
        ], $token)->assertForbidden();

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'reason' => 'Alasan baru.',
        ], $token)->assertForbidden();

        $this->api('DELETE', '/api/v1/loan-extensions/'.$loanExtension->id, token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('loan_extensions', [
            'id' => $loanExtension->id,
            'reason' => 'Kegiatan berlanjut hingga akhir pekan.',
        ]);
    }

    public function test_staff_can_delete_loan_extension(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $loanExtension = $this->createLoanExtension($loan);
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('DELETE', '/api/v1/loan-extensions/'.$loanExtension->id, token: $token)
            ->assertNoContent();

        $this->assertDatabaseMissing('loan_extensions', ['id' => $loanExtension->id]);

        $this->api('DELETE', '/api/v1/loan-extensions/'.$loanExtension->id, token: $token)
            ->assertNotFound();
    }

    public function test_admin_and_petugas_can_approve_loan_extension_and_extend_loan_due_date(): void
    {
        $owner = User::factory()->mahasiswa()->create();

        foreach ([
            ['factory' => 'petugas', 'due_date' => '2027-01-07', 'requested' => '2027-01-20'],
            ['factory' => 'admin', 'due_date' => '2027-02-01', 'requested' => '2027-02-10'],
        ] as $index => $scenario) {
            $processor = User::factory()->{$scenario['factory']}()->create();
            $loan = $this->createLoan(
                $owner,
                $scenario['due_date'],
                'Peminjaman untuk approve '.$index.'.',
            );
            $loanExtension = $this->createLoanExtension(
                $loan,
                $scenario['requested'],
                'Alasan approve '.$index.'.',
            );
            $token = $this->tokenFor($processor);

            $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/approve', token: $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'disetujui')
                ->assertJsonPath('data.processed_by', $processor->id)
                ->assertJsonPath('data.processor.id', $processor->id)
                ->assertJsonPath('data.requested_due_date', $scenario['requested'])
                ->assertJsonPath('data.loan.due_date', $scenario['requested']);

            $this->assertDatabaseHas('loan_extensions', [
                'id' => $loanExtension->id,
                'status' => 'disetujui',
                'processed_by' => $processor->id,
            ]);
            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'due_date' => $scenario['requested'].' 00:00:00',
            ]);

            $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/approve', token: $token)
                ->assertUnprocessable();
        }
    }

    public function test_admin_and_petugas_can_reject_loan_extension_without_changing_loan_due_date(): void
    {
        $owner = User::factory()->mahasiswa()->create();

        foreach (['petugas', 'admin'] as $index => $role) {
            $processor = User::factory()->{$role}()->create();
            $loan = $this->createLoan(
                $owner,
                '2027-03-01',
                'Peminjaman untuk reject '.$index.'.',
            );
            $loanExtension = $this->createLoanExtension(
                $loan,
                '2027-03-05',
                'Alasan reject '.$index.'.',
            );
            $token = $this->tokenFor($processor);

            $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/reject', token: $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'ditolak')
                ->assertJsonPath('data.processed_by', $processor->id)
                ->assertJsonPath('data.processor.id', $processor->id)
                ->assertJsonPath('data.loan.due_date', '2027-03-01');

            $this->assertDatabaseHas('loan_extensions', [
                'id' => $loanExtension->id,
                'status' => 'ditolak',
                'processed_by' => $processor->id,
            ]);
            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'due_date' => '2027-03-01 00:00:00',
            ]);

            $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/reject', token: $token)
                ->assertUnprocessable();
        }
    }

    public function test_processed_loan_extension_cannot_be_approved_or_rejected_again(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $approved = $this->createLoanExtension($loan, status: LoanExtensionStatus::Disetujui);
        $rejected = $this->createLoanExtension($loan, '2027-01-25', 'Alasan lain.', LoanExtensionStatus::Ditolak);

        $this->api('POST', '/api/v1/loan-extensions/'.$approved->id.'/reject', token: $token)
            ->assertUnprocessable();
        $this->api('POST', '/api/v1/loan-extensions/'.$rejected->id.'/approve', token: $token)
            ->assertUnprocessable();

        $this->assertDatabaseHas('loan_extensions', [
            'id' => $approved->id,
            'status' => 'disetujui',
        ]);
        $this->assertDatabaseHas('loan_extensions', [
            'id' => $rejected->id,
            'status' => 'ditolak',
        ]);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'due_date' => '2027-01-07 00:00:00',
        ]);
    }

    public function test_mahasiswa_cannot_approve_or_reject_loan_extension(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $loanExtension = $this->createLoanExtension($loan);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/approve', token: $token)
            ->assertForbidden();
        $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/reject', token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('loan_extensions', [
            'id' => $loanExtension->id,
            'status' => 'diajukan',
            'processed_by' => null,
        ]);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'due_date' => '2027-01-07 00:00:00',
        ]);
    }

    public function test_guest_cannot_access_loan_extension_endpoints(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $loanExtension = $this->createLoanExtension($loan);

        $this->api('GET', '/api/v1/loan-extensions')->assertUnauthorized();
        $this->api('GET', '/api/v1/loan-extensions/'.$loanExtension->id)->assertUnauthorized();

        $this->api('POST', '/api/v1/loan-extensions', [
            'loan_id' => $loan->id,
            'requested_due_date' => '2027-01-20',
            'reason' => 'Alasan.',
        ])->assertUnauthorized();

        $this->api('PUT', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'loan_id' => $loan->id,
            'requested_due_date' => '2027-01-20',
            'reason' => 'Alasan.',
        ])->assertUnauthorized();

        $this->api('PATCH', '/api/v1/loan-extensions/'.$loanExtension->id, [
            'reason' => 'Alasan.',
        ])->assertUnauthorized();

        $this->api('DELETE', '/api/v1/loan-extensions/'.$loanExtension->id)->assertUnauthorized();
        $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/approve')->assertUnauthorized();
        $this->api('POST', '/api/v1/loan-extensions/'.$loanExtension->id.'/reject')->assertUnauthorized();
    }

    public function test_loan_extension_seeder_is_idempotent_and_consistent(): void
    {
        $this->seed(LoanExtensionSeeder::class);
        $this->seed(LoanExtensionSeeder::class);

        $this->assertDatabaseCount('loan_extensions', 3);
        $this->assertSame(1, LoanExtension::where('status', LoanExtensionStatus::Diajukan)->count());
        $this->assertSame(1, LoanExtension::where('status', LoanExtensionStatus::Disetujui)->count());
        $this->assertSame(1, LoanExtension::where('status', LoanExtensionStatus::Ditolak)->count());

        $pending = LoanExtension::where('status', LoanExtensionStatus::Diajukan)->firstOrFail();
        $approved = LoanExtension::where('status', LoanExtensionStatus::Disetujui)->firstOrFail();
        $rejected = LoanExtension::where('status', LoanExtensionStatus::Ditolak)->firstOrFail();

        $this->assertNull($pending->processed_by);
        $this->assertNotNull($approved->processed_by);
        $this->assertNotNull($rejected->processed_by);
        $this->assertNotNull($approved->processor);
        $this->assertSame(
            $approved->requested_due_date->toDateString(),
            $approved->loan->due_date->toDateString(),
        );
        $this->assertNotSame(
            $rejected->requested_due_date->toDateString(),
            $rejected->loan->due_date->toDateString(),
        );
    }
}
