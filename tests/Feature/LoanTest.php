<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\LoanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoanTest extends TestCase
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
        LoanStatus $status = LoanStatus::Diajukan,
        ?User $processor = null,
        string $purpose = 'Peminjaman laptop untuk praktikum.',
        string $loanDate = '2027-01-05',
        string $dueDate = '2027-01-07',
        ?string $returnedAt = null,
        ?string $rejectionReason = null,
    ): Loan {
        return Loan::create([
            'user_id' => $user->id,
            'processed_by' => $processor?->id,
            'status' => $status,
            'purpose' => $purpose,
            'loan_date' => $loanDate,
            'due_date' => $dueDate,
            'returned_at' => $returnedAt,
            'rejection_reason' => $rejectionReason,
        ]);
    }

    public function test_index_returns_paginated_loans_with_relations_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $token = $this->tokenFor($admin);

        foreach (range(1, 16) as $index) {
            $this->createLoan(
                $mahasiswa,
                LoanStatus::Disetujui,
                $petugas,
                'Peminjaman aset ke-'.$index,
            );
        }

        $this->api('GET', '/api/v1/loans', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.loan_date', '2027-01-05')
            ->assertJsonPath('data.0.due_date', '2027-01-07')
            ->assertJsonPath('data.0.user.id', $mahasiswa->id)
            ->assertJsonPath('data.0.processor.id', $petugas->id)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'user_id',
                        'processed_by',
                        'status',
                        'purpose',
                        'loan_date',
                        'due_date',
                        'returned_at',
                        'rejection_reason',
                        'user' => ['id', 'name', 'email', 'role', 'created_at'],
                        'processor' => ['id', 'name', 'email', 'role', 'created_at'],
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_mahasiswa_only_sees_own_loans_in_index_while_staff_sees_all(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherMahasiswa = User::factory()->mahasiswa()->create();
        $this->createLoan($owner, purpose: 'Peminjaman milik pemilik pertama.');
        $this->createLoan($owner, purpose: 'Peminjaman milik pemilik kedua.');
        $this->createLoan($otherMahasiswa, purpose: 'Peminjaman milik mahasiswa lain.');

        $ownerToken = $this->tokenFor($owner);

        $this->api('GET', '/api/v1/loans', token: $ownerToken)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.user_id', $owner->id)
            ->assertJsonPath('data.1.user_id', $owner->id);

        foreach ([User::factory()->petugas()->create(), User::factory()->admin()->create()] as $staff) {
            $staffToken = $this->tokenFor($staff);

            $this->api('GET', '/api/v1/loans', token: $staffToken)
                ->assertOk()
                ->assertJsonPath('meta.total', 3);
        }
    }

    public function test_show_allows_owner_and_staff_but_forbids_other_mahasiswa(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherMahasiswa = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $loan = $this->createLoan(
            $owner,
            LoanStatus::Disetujui,
            $petugas,
            'Peminjaman proyektor untuk seminar.',
            '2027-02-01',
            '2027-02-03',
        );

        foreach ([$owner, $petugas, User::factory()->admin()->create()] as $allowedUser) {
            $token = $this->tokenFor($allowedUser);

            $this->api('GET', "/api/v1/loans/{$loan->id}", token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $loan->id)
                ->assertJsonPath('data.user_id', $owner->id)
                ->assertJsonPath('data.processed_by', $petugas->id)
                ->assertJsonPath('data.status', 'disetujui')
                ->assertJsonPath('data.purpose', 'Peminjaman proyektor untuk seminar.')
                ->assertJsonPath('data.loan_date', '2027-02-01')
                ->assertJsonPath('data.due_date', '2027-02-03')
                ->assertJsonPath('data.user.id', $owner->id)
                ->assertJsonPath('data.processor.id', $petugas->id);
        }

        $this->api('GET', "/api/v1/loans/{$loan->id}", token: $this->tokenFor($otherMahasiswa))
            ->assertForbidden();

        $adminToken = $this->tokenFor(User::factory()->admin()->create());

        $this->api('GET', '/api/v1/loans/999999', token: $adminToken)
            ->assertNotFound();

        $this->api('GET', "/api/v1/loans/{$loan->id}")
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_loan_with_default_status_and_authenticated_owner(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $otherUser = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $token = $this->tokenFor($mahasiswa);

        $this->api('POST', '/api/v1/loans', [
            'purpose' => 'Peminjaman kamera untuk dokumentasi.',
            'loan_date' => '2027-02-01',
            'due_date' => '2027-02-03',
            'user_id' => $otherUser->id,
            'status' => 'dipinjam',
            'processed_by' => $petugas->id,
            'returned_at' => '2027-02-02 10:00:00',
            'rejection_reason' => 'Tidak boleh diisi.',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.user_id', $mahasiswa->id)
            ->assertJsonPath('data.processed_by', null)
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.purpose', 'Peminjaman kamera untuk dokumentasi.')
            ->assertJsonPath('data.loan_date', '2027-02-01')
            ->assertJsonPath('data.due_date', '2027-02-03')
            ->assertJsonPath('data.returned_at', null)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.user.id', $mahasiswa->id)
            ->assertJsonPath('data.processor', null);

        $this->assertDatabaseHas('loans', [
            'user_id' => $mahasiswa->id,
            'processed_by' => null,
            'status' => 'diajukan',
            'purpose' => 'Peminjaman kamera untuk dokumentasi.',
            'loan_date' => '2027-02-01 00:00:00',
            'due_date' => '2027-02-03 00:00:00',
            'returned_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function test_store_validates_required_fields_and_due_date_order(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('POST', '/api/v1/loans', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purpose', 'loan_date', 'due_date']);

        $this->api('POST', '/api/v1/loans', [
            'purpose' => 'Peminjaman proyektor.',
            'loan_date' => '2027-02-05',
            'due_date' => '2027-02-01',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_staff_can_update_loan_fields_with_put_and_patch_without_changing_status_or_owner(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $token = $this->tokenFor($petugas);
        $loan = $this->createLoan($owner);

        $this->api('PUT', "/api/v1/loans/{$loan->id}", [
            'purpose' => 'Peminjaman kamera.',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_date', 'due_date']);

        $this->api('PUT', "/api/v1/loans/{$loan->id}", [
            'purpose' => 'Peminjaman kamera untuk dokumentasi.',
            'loan_date' => '2027-02-10',
            'due_date' => '2027-02-12',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.purpose', 'Peminjaman kamera untuk dokumentasi.')
            ->assertJsonPath('data.loan_date', '2027-02-10')
            ->assertJsonPath('data.due_date', '2027-02-12')
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.processed_by', null);

        $this->api('PATCH', "/api/v1/loans/{$loan->id}", [
            'purpose' => 'Peminjaman kamera untuk dokumentasi kegiatan.',
            'status' => 'dipinjam',
            'user_id' => $petugas->id,
            'processed_by' => $petugas->id,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.purpose', 'Peminjaman kamera untuk dokumentasi kegiatan.')
            ->assertJsonPath('data.loan_date', '2027-02-10')
            ->assertJsonPath('data.due_date', '2027-02-12')
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.processed_by', null);

        $this->api('PATCH', "/api/v1/loans/{$loan->id}", [
            'due_date' => '2027-02-09',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);

        $this->api('PATCH', "/api/v1/loans/{$loan->id}", [
            'loan_date' => '2027-02-13',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'user_id' => $owner->id,
            'processed_by' => null,
            'status' => 'diajukan',
            'purpose' => 'Peminjaman kamera untuk dokumentasi kegiatan.',
            'loan_date' => '2027-02-10 00:00:00',
            'due_date' => '2027-02-12 00:00:00',
        ]);
    }

    public function test_mahasiswa_cannot_update_or_delete_loan_and_admin_can_delete_loan(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $ownerToken = $this->tokenFor($owner);
        $loan = $this->createLoan($owner);

        $payload = [
            'purpose' => 'Peminjaman ubahan.',
            'loan_date' => '2027-02-01',
            'due_date' => '2027-02-02',
        ];

        $this->api('PUT', "/api/v1/loans/{$loan->id}", $payload, $ownerToken)
            ->assertForbidden();
        $this->api('PATCH', "/api/v1/loans/{$loan->id}", ['purpose' => 'Peminjaman ubahan.'], $ownerToken)
            ->assertForbidden();
        $this->api('DELETE', "/api/v1/loans/{$loan->id}", token: $ownerToken)
            ->assertForbidden();

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'purpose' => 'Peminjaman laptop untuk praktikum.',
        ]);

        $adminToken = $this->tokenFor(User::factory()->admin()->create());

        $this->api('DELETE', "/api/v1/loans/{$loan->id}", token: $adminToken)
            ->assertNoContent();

        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
    }

    public function test_mahasiswa_owner_can_cancel_submitted_loan_and_cannot_cancel_processed_loan(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $token = $this->tokenFor($owner);
        $loan = $this->createLoan($owner);

        $this->api('POST', "/api/v1/loans/{$loan->id}/cancel", token: $token)
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan')
            ->assertJsonPath('data.processed_by', null)
            ->assertJsonPath('data.processor', null)
            ->assertJsonPath('data.user.id', $owner->id);

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'dibatalkan',
            'processed_by' => null,
        ]);

        $approvedLoan = $this->createLoan(
            $owner,
            LoanStatus::Disetujui,
            $petugas,
            'Peminjaman yang sudah disetujui.',
        );

        $this->api('POST', "/api/v1/loans/{$approvedLoan->id}/cancel", token: $token)
            ->assertUnprocessable();

        $this->assertDatabaseHas('loans', [
            'id' => $approvedLoan->id,
            'status' => 'disetujui',
            'processed_by' => $petugas->id,
        ]);
    }

    public function test_cancel_is_forbidden_for_other_mahasiswa_and_staff_and_unauthenticated_guest(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);

        foreach ([
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ] as $user) {
            $token = $this->tokenFor($user);

            $this->api('POST', "/api/v1/loans/{$loan->id}/cancel", token: $token)
                ->assertForbidden();
        }

        $this->api('POST', "/api/v1/loans/{$loan->id}/cancel")
            ->assertUnauthorized();

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'diajukan',
        ]);
    }

    public function test_staff_can_approve_and_handover_loan_and_records_processor(): void
    {
        foreach ([
            ['role' => 'petugas'],
            ['role' => 'admin'],
        ] as $case) {
            $owner = User::factory()->mahasiswa()->create();
            $actor = User::factory()->{$case['role']}()->create();
            $token = $this->tokenFor($actor);
            $loan = $this->createLoan($owner);

            $this->api('POST', "/api/v1/loans/{$loan->id}/approve", token: $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'disetujui')
                ->assertJsonPath('data.processed_by', $actor->id)
                ->assertJsonPath('data.processor.id', $actor->id)
                ->assertJsonPath('data.processor.role', $case['role']);

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'disetujui',
                'processed_by' => $actor->id,
            ]);

            $this->api('POST', "/api/v1/loans/{$loan->id}/approve", token: $token)
                ->assertUnprocessable();

            $this->api('POST', "/api/v1/loans/{$loan->id}/handover", token: $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'dipinjam')
                ->assertJsonPath('data.processed_by', $actor->id)
                ->assertJsonPath('data.processor.id', $actor->id);

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'dipinjam',
                'processed_by' => $actor->id,
            ]);

            $this->api('POST', "/api/v1/loans/{$loan->id}/handover", token: $token)
                ->assertUnprocessable();

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'dipinjam',
            ]);
        }
    }

    public function test_staff_can_reject_loan_with_reason_and_validation_requires_rejection_reason(): void
    {
        foreach ([
            ['role' => 'petugas'],
            ['role' => 'admin'],
        ] as $case) {
            $owner = User::factory()->mahasiswa()->create();
            $actor = User::factory()->{$case['role']}()->create();
            $token = $this->tokenFor($actor);
            $loan = $this->createLoan($owner);

            $this->api('POST', "/api/v1/loans/{$loan->id}/reject", [], $token)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['rejection_reason']);

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'diajukan',
                'rejection_reason' => null,
            ]);

            $this->api('POST', "/api/v1/loans/{$loan->id}/reject", [
                'rejection_reason' => 'Aset sedang digunakan untuk kegiatan kampus.',
            ], $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'ditolak')
                ->assertJsonPath('data.rejection_reason', 'Aset sedang digunakan untuk kegiatan kampus.')
                ->assertJsonPath('data.processed_by', $actor->id)
                ->assertJsonPath('data.processor.id', $actor->id)
                ->assertJsonPath('data.processor.role', $case['role']);

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'ditolak',
                'rejection_reason' => 'Aset sedang digunakan untuk kegiatan kampus.',
                'processed_by' => $actor->id,
            ]);

            $this->api('POST', "/api/v1/loans/{$loan->id}/reject", [
                'rejection_reason' => 'Alasan kedua.',
            ], $token)
                ->assertUnprocessable();
        }
    }

    public function test_staff_can_record_return_and_returned_at_is_set_to_current_time(): void
    {
        foreach ([
            ['role' => 'petugas'],
            ['role' => 'admin'],
        ] as $case) {
            $this->travelTo(Carbon::parse('2027-01-10 08:00:00'));

            $owner = User::factory()->mahasiswa()->create();
            $actor = User::factory()->{$case['role']}()->create();
            $token = $this->tokenFor($actor);
            $loan = $this->createLoan(
                $owner,
                LoanStatus::Dipinjam,
                null,
                'Peminjaman proyektor untuk kuliah.',
                '2027-01-05',
                '2027-01-07',
            );

            $this->api('POST', "/api/v1/loans/{$loan->id}/return", token: $token)
                ->assertOk()
                ->assertJsonPath('data.status', 'dikembalikan')
                ->assertJsonPath('data.returned_at', '2027-01-10T08:00:00.000000Z')
                ->assertJsonPath('data.processed_by', $actor->id)
                ->assertJsonPath('data.processor.id', $actor->id);

            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'dikembalikan',
                'processed_by' => $actor->id,
                'returned_at' => '2027-01-10 08:00:00',
            ]);

            $this->api('POST', "/api/v1/loans/{$loan->id}/return", token: $token)
                ->assertUnprocessable();
        }
    }

    public function test_actions_reject_invalid_source_status(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $token = $this->tokenFor($petugas);
        $submittedLoan = $this->createLoan($owner);
        $approvedLoan = $this->createLoan(
            $owner,
            LoanStatus::Disetujui,
            $petugas,
            'Peminjaman yang sudah disetujui.',
        );

        $this->api('POST', "/api/v1/loans/{$submittedLoan->id}/handover", token: $token)
            ->assertUnprocessable();
        $this->api('POST', "/api/v1/loans/{$submittedLoan->id}/return", token: $token)
            ->assertUnprocessable();
        $this->assertDatabaseHas('loans', [
            'id' => $submittedLoan->id,
            'status' => 'diajukan',
        ]);

        $this->api('POST', "/api/v1/loans/{$approvedLoan->id}/reject", [
            'rejection_reason' => 'Alasan penolakan.',
        ], $token)
            ->assertUnprocessable();
        $this->assertDatabaseHas('loans', [
            'id' => $approvedLoan->id,
            'status' => 'disetujui',
            'rejection_reason' => null,
        ]);
    }

    public function test_mahasiswa_cannot_process_loans(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $token = $this->tokenFor($owner);
        $loan = $this->createLoan($owner);

        $this->api('POST', "/api/v1/loans/{$loan->id}/approve", token: $token)
            ->assertForbidden();
        $this->api('POST', "/api/v1/loans/{$loan->id}/reject", [
            'rejection_reason' => 'Alasan penolakan.',
        ], $token)->assertForbidden();
        $this->api('POST', "/api/v1/loans/{$loan->id}/handover", token: $token)
            ->assertForbidden();
        $this->api('POST', "/api/v1/loans/{$loan->id}/return", token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'diajukan',
            'processed_by' => null,
        ]);
    }

    public function test_guest_gets_401_for_loan_endpoints(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);

        $this->api('GET', '/api/v1/loans')->assertUnauthorized();
        $this->api('GET', "/api/v1/loans/{$loan->id}")->assertUnauthorized();
        $this->api('POST', '/api/v1/loans', [])->assertUnauthorized();
        $this->api('PUT', "/api/v1/loans/{$loan->id}", [])->assertUnauthorized();
        $this->api('PATCH', "/api/v1/loans/{$loan->id}", [])->assertUnauthorized();
        $this->api('DELETE', "/api/v1/loans/{$loan->id}")->assertUnauthorized();
        $this->api('POST', "/api/v1/loans/{$loan->id}/cancel")->assertUnauthorized();
        $this->api('POST', "/api/v1/loans/{$loan->id}/approve")->assertUnauthorized();
        $this->api('POST', "/api/v1/loans/{$loan->id}/reject")->assertUnauthorized();
        $this->api('POST', "/api/v1/loans/{$loan->id}/handover")->assertUnauthorized();
        $this->api('POST', "/api/v1/loans/{$loan->id}/return")->assertUnauthorized();
    }

    public function test_loan_seeder_is_idempotent_and_creates_each_status(): void
    {
        $this->seed(LoanSeeder::class);
        $this->seed(LoanSeeder::class);

        $this->assertDatabaseCount('loans', 6);
        $this->assertDatabaseHas('users', ['email' => 'petugas@kampus.ac.id', 'role' => 'petugas']);
        $this->assertDatabaseHas('users', ['email' => 'mahasiswa@kampus.ac.id', 'role' => 'mahasiswa']);

        foreach (LoanStatus::cases() as $status) {
            $this->assertSame(1, Loan::where('status', $status)->count());
        }

        $rejectedLoan = Loan::where('status', LoanStatus::Ditolak)->firstOrFail();
        $returnedLoan = Loan::where('status', LoanStatus::Dikembalikan)->firstOrFail();

        $this->assertNotNull($rejectedLoan->rejection_reason);
        $this->assertNotNull($returnedLoan->returned_at);
    }
}
