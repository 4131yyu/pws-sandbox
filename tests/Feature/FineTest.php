<?php

namespace Tests\Feature;

use App\Enums\FineStatus;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\FineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FineTest extends TestCase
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
        string $purpose = 'Peminjaman alat untuk kegiatan kampus.',
    ): Loan {
        return Loan::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'loan_date' => '2027-01-05',
            'due_date' => '2027-01-07',
        ]);
    }

    private function createFine(
        Loan $loan,
        int $amount = 50000,
        string $reason = 'Denda keterlambatan pengembalian.',
        FineStatus $status = FineStatus::BelumDibayar,
        ?string $paidAt = null,
    ): Fine {
        return Fine::create([
            'loan_id' => $loan->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => $status,
            'paid_at' => $paidAt,
        ]);
    }

    public function test_index_returns_paginated_fines_with_loan_relation(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->createFine(
                $loan,
                reason: 'Denda keterlambatan '.$index.'.',
            );
        }

        $this->api('GET', '/api/v1/fines', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.loan_id', $loan->id)
            ->assertJsonPath('data.0.amount', 50000)
            ->assertJsonPath('data.0.status', 'belum_dibayar')
            ->assertJsonPath('data.0.paid_at', null)
            ->assertJsonPath('data.0.loan.id', $loan->id)
            ->assertJsonPath('data.0.loan.purpose', 'Peminjaman alat untuk kegiatan kampus.')
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'loan_id',
                        'amount',
                        'reason',
                        'status',
                        'paid_at',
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
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_mahasiswa_only_sees_own_fines_while_staff_sees_all(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherOwner = User::factory()->mahasiswa()->create();
        $ownFine = $this->createFine($this->createLoan($owner, 'Peminjaman milik mahasiswa.'));
        $otherFine = $this->createFine($this->createLoan($otherOwner, 'Peminjaman milik mahasiswa lain.'));

        $this->api('GET', '/api/v1/fines', token: $this->tokenFor($owner))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $ownFine->id);

        foreach ([
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ] as $staff) {
            $this->api('GET', '/api/v1/fines', token: $this->tokenFor($staff))
                ->assertOk()
                ->assertJsonPath('meta.total', 2);
        }

        $this->assertNotSame($ownFine->id, $otherFine->id);
    }

    public function test_show_allows_owner_and_staff_but_forbids_other_mahasiswa(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherMahasiswa = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $fine = $this->createFine($loan);

        $allowedUsers = [
            $owner,
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($allowedUsers as $user) {
            $this->api('GET', '/api/v1/fines/'.$fine->id, token: $this->tokenFor($user))
                ->assertOk()
                ->assertJsonPath('data.id', $fine->id)
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.amount', 50000)
                ->assertJsonPath('data.reason', 'Denda keterlambatan pengembalian.')
                ->assertJsonPath('data.status', 'belum_dibayar')
                ->assertJsonPath('data.paid_at', null)
                ->assertJsonPath('data.loan.id', $loan->id);
        }

        $this->api('GET', '/api/v1/fines/'.$fine->id, token: $this->tokenFor($otherMahasiswa))
            ->assertForbidden();
    }

    public function test_admin_and_petugas_can_create_fine_with_initial_status(): void
    {
        foreach (['petugas', 'admin'] as $index => $role) {
            $owner = User::factory()->mahasiswa()->create();
            $loan = $this->createLoan($owner, 'Peminjaman untuk denda '.$index.'.');
            $staff = User::factory()->{$role}()->create();

            $this->api('POST', '/api/v1/fines', [
                'loan_id' => $loan->id,
                'amount' => 50000,
                'reason' => 'Denda keterlambatan pengembalian.',
                'status' => 'lunas',
                'paid_at' => '2026-12-25 10:00:00',
            ], token: $this->tokenFor($staff))
                ->assertCreated()
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.amount', 50000)
                ->assertJsonPath('data.reason', 'Denda keterlambatan pengembalian.')
                ->assertJsonPath('data.status', 'belum_dibayar')
                ->assertJsonPath('data.paid_at', null)
                ->assertJsonPath('data.loan.id', $loan->id);

            $this->assertDatabaseHas('fines', [
                'loan_id' => $loan->id,
                'amount' => 50000,
                'reason' => 'Denda keterlambatan pengembalian.',
                'status' => 'belum_dibayar',
                'paid_at' => null,
            ]);
        }

        $this->assertDatabaseCount('fines', 2);
    }

    public function test_store_validates_payload(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/fines', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'amount', 'reason']);

        $this->api('POST', '/api/v1/fines', [
            'loan_id' => 999999,
            'amount' => 50000,
            'reason' => 'Denda.',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id']);

        foreach ([0, -100, 'abc', 12.5] as $invalidAmount) {
            $this->api('POST', '/api/v1/fines', [
                'loan_id' => $loan->id,
                'amount' => $invalidAmount,
                'reason' => 'Denda.',
            ], $token)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);
        }

        $this->assertDatabaseCount('fines', 0);
    }

    public function test_staff_can_update_fine_with_put_and_patch_without_changing_status(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $firstLoan = $this->createLoan($owner, 'Peminjaman pertama.');
        $secondLoan = $this->createLoan($owner, 'Peminjaman kedua.');
        $fine = $this->createFine($firstLoan);
        $petugasToken = $this->tokenFor(User::factory()->petugas()->create());
        $admin = User::factory()->admin()->create();
        $adminToken = $this->tokenFor($admin);

        $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
            'amount' => 75000,
        ], $petugasToken)
            ->assertOk()
            ->assertJsonPath('data.amount', 75000)
            ->assertJsonPath('data.reason', 'Denda keterlambatan pengembalian.')
            ->assertJsonPath('data.status', 'belum_dibayar')
            ->assertJsonPath('data.paid_at', null);

        $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
            'reason' => 'Denda diperbarui.',
            'status' => 'lunas',
            'paid_at' => '2026-12-25 10:00:00',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $firstLoan->id)
            ->assertJsonPath('data.amount', 75000)
            ->assertJsonPath('data.reason', 'Denda diperbarui.')
            ->assertJsonPath('data.status', 'belum_dibayar')
            ->assertJsonPath('data.paid_at', null);

        $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
            'loan_id' => $secondLoan->id,
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $secondLoan->id)
            ->assertJsonPath('data.loan.id', $secondLoan->id);

        foreach ([0, -1, 'abc'] as $invalidAmount) {
            $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
                'amount' => $invalidAmount,
            ], $adminToken)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);
        }

        $this->api('PUT', '/api/v1/fines/'.$fine->id, [
            'reason' => 'Hanya mengirim alasan.',
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'amount']);

        $this->api('PUT', '/api/v1/fines/'.$fine->id, [
            'loan_id' => $firstLoan->id,
            'amount' => 100000,
            'reason' => 'Data final denda.',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $firstLoan->id)
            ->assertJsonPath('data.amount', 100000)
            ->assertJsonPath('data.reason', 'Data final denda.')
            ->assertJsonPath('data.status', 'belum_dibayar')
            ->assertJsonPath('data.paid_at', null);

        $this->assertDatabaseHas('fines', [
            'id' => $fine->id,
            'loan_id' => $firstLoan->id,
            'amount' => 100000,
            'reason' => 'Data final denda.',
            'status' => 'belum_dibayar',
            'paid_at' => null,
        ]);
    }

    public function test_mahasiswa_cannot_manage_or_pay_fines(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $fine = $this->createFine($loan);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('POST', '/api/v1/fines', [
            'loan_id' => $loan->id,
            'amount' => 50000,
            'reason' => 'Denda.',
        ], $token)->assertForbidden();

        $this->api('PUT', '/api/v1/fines/'.$fine->id, [
            'loan_id' => $loan->id,
            'amount' => 75000,
            'reason' => 'Denda baru.',
        ], $token)->assertForbidden();

        $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
            'amount' => 75000,
        ], $token)->assertForbidden();

        $this->api('DELETE', '/api/v1/fines/'.$fine->id, token: $token)
            ->assertForbidden();

        $this->api('POST', '/api/fines/'.$fine->id.'/pay', token: $token)
            ->assertForbidden();
        $this->api('POST', '/api/v1/fines/'.$fine->id.'/pay', token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('fines', [
            'id' => $fine->id,
            'amount' => 50000,
            'reason' => 'Denda keterlambatan pengembalian.',
            'status' => 'belum_dibayar',
            'paid_at' => null,
        ]);
    }

    public function test_staff_can_delete_fine(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $fine = $this->createFine($loan);
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('DELETE', '/api/v1/fines/'.$fine->id, token: $token)
            ->assertNoContent();

        $this->assertDatabaseMissing('fines', ['id' => $fine->id]);

        $this->api('DELETE', '/api/v1/fines/'.$fine->id, token: $token)
            ->assertNotFound();
    }

    public function test_admin_and_petugas_can_pay_fine_via_both_action_paths(): void
    {
        $scenarios = [
            ['role' => 'petugas', 'uri' => '/api/fines/', 'time' => '2027-01-10 09:15:00'],
            ['role' => 'admin', 'uri' => '/api/v1/fines/', 'time' => '2027-01-11 14:30:00'],
        ];

        foreach ($scenarios as $index => $scenario) {
            $owner = User::factory()->mahasiswa()->create();
            $loan = $this->createLoan($owner, 'Peminjaman untuk pembayaran '.$index.'.');
            $fine = $this->createFine($loan);
            $staff = User::factory()->{$scenario['role']}()->create();
            $paidAt = Carbon::parse($scenario['time']);

            $this->travelTo($paidAt);
            $token = $this->tokenFor($staff);

            $response = $this->api('POST', $scenario['uri'].$fine->id.'/pay', token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $fine->id)
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.amount', 50000)
                ->assertJsonPath('data.status', 'lunas')
                ->assertJsonPath('data.loan.id', $loan->id);

            $this->assertSame($paidAt->toISOString(), $response->json('data.paid_at'));

            $this->assertDatabaseHas('fines', [
                'id' => $fine->id,
                'status' => 'lunas',
                'paid_at' => $paidAt->format('Y-m-d H:i:s'),
            ]);

            $this->api('POST', $scenario['uri'].$fine->id.'/pay', token: $token)
                ->assertUnprocessable();

            $this->assertDatabaseHas('fines', [
                'id' => $fine->id,
                'status' => 'lunas',
                'paid_at' => $paidAt->format('Y-m-d H:i:s'),
            ]);

            $this->travelBack();
        }
    }

    public function test_paying_an_already_paid_fine_returns_unprocessable(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $fine = $this->createFine(
            $loan,
            status: FineStatus::Lunas,
            paidAt: '2026-12-20 10:00:00',
        );
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('POST', '/api/fines/'.$fine->id.'/pay', token: $token)
            ->assertUnprocessable();

        $this->assertDatabaseHas('fines', [
            'id' => $fine->id,
            'status' => 'lunas',
            'paid_at' => '2026-12-20 10:00:00',
        ]);
    }

    public function test_guest_cannot_access_fine_endpoints(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $fine = $this->createFine($loan);

        $this->api('GET', '/api/v1/fines')->assertUnauthorized();
        $this->api('GET', '/api/v1/fines/'.$fine->id)->assertUnauthorized();

        $this->api('POST', '/api/v1/fines', [
            'loan_id' => $loan->id,
            'amount' => 50000,
            'reason' => 'Denda.',
        ])->assertUnauthorized();

        $this->api('PUT', '/api/v1/fines/'.$fine->id, [
            'loan_id' => $loan->id,
            'amount' => 50000,
            'reason' => 'Denda.',
        ])->assertUnauthorized();

        $this->api('PATCH', '/api/v1/fines/'.$fine->id, [
            'amount' => 50000,
        ])->assertUnauthorized();

        $this->api('DELETE', '/api/v1/fines/'.$fine->id)->assertUnauthorized();
        $this->api('POST', '/api/fines/'.$fine->id.'/pay')->assertUnauthorized();
        $this->api('POST', '/api/v1/fines/'.$fine->id.'/pay')->assertUnauthorized();
    }

    public function test_fine_seeder_is_idempotent_and_consistent(): void
    {
        $this->seed(FineSeeder::class);
        $this->seed(FineSeeder::class);

        $this->assertDatabaseCount('fines', 2);
        $this->assertSame(1, Fine::where('status', FineStatus::BelumDibayar)->count());
        $this->assertSame(1, Fine::where('status', FineStatus::Lunas)->count());

        $unpaid = Fine::where('status', FineStatus::BelumDibayar)->firstOrFail();
        $paid = Fine::where('status', FineStatus::Lunas)->firstOrFail();

        $this->assertNull($unpaid->paid_at);
        $this->assertNotNull($paid->paid_at);
        $this->assertGreaterThan(0, $unpaid->amount);
        $this->assertGreaterThan(0, $paid->amount);
        $this->assertNotNull($unpaid->loan);
        $this->assertNotNull($paid->loan);
    }
}
