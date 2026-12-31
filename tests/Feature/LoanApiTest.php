<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Pengujian endpoint peminjaman.
 *
 * @author Irham
 */
class LoanApiTest extends TestCase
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

    private function makeLoan(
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

    public function test_index_returns_paginated_loans(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->makeLoan($owner, 'Peminjaman aset ke-'.$index.'.');
        }

        $this->api('GET', '/api/v1/loans', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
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
                        'user',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_store_creates_loan_with_201_status(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $token = $this->tokenFor($mahasiswa);

        $this->api('POST', '/api/v1/loans', [
            'purpose' => 'Peminjaman laptop untuk praktikum.',
            'loan_date' => '2027-01-05',
            'due_date' => '2027-01-07',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.user_id', $mahasiswa->id)
            ->assertJsonPath('data.status', 'diajukan')
            ->assertJsonPath('data.purpose', 'Peminjaman laptop untuk praktikum.')
            ->assertJsonPath('data.loan_date', '2027-01-05')
            ->assertJsonPath('data.due_date', '2027-01-07')
            ->assertJsonPath('data.user.id', $mahasiswa->id);

        $this->assertDatabaseHas('loans', [
            'user_id' => $mahasiswa->id,
            'status' => 'diajukan',
            'purpose' => 'Peminjaman laptop untuk praktikum.',
        ]);
    }

    public function test_store_validation_fails_with_422_for_invalid_payload(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('POST', '/api/v1/loans', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purpose', 'loan_date', 'due_date']);

        $this->api('POST', '/api/v1/loans', [
            'purpose' => 'Peminjaman dengan tanggal tidak valid.',
            'loan_date' => '2027-01-10',
            'due_date' => '2027-01-05',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_access_is_denied_for_guest_and_forbidden_role(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherMahasiswa = User::factory()->mahasiswa()->create();
        $loan = $this->makeLoan($owner, 'Peminjaman milik mahasiswa lain.');

        $this->api('GET', '/api/v1/loans')->assertUnauthorized();
        $this->api('GET', '/api/v1/loans/'.$loan->id, token: $this->tokenFor($otherMahasiswa))
            ->assertForbidden();
        $this->api('PUT', '/api/v1/loans/'.$loan->id, [
            'purpose' => 'Peminjaman diubah mahasiswa.',
            'loan_date' => '2027-01-05',
            'due_date' => '2027-01-07',
        ], $this->tokenFor($owner))->assertForbidden();
    }

    public function test_show_returns_404_for_nonexistent_loan(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('GET', '/api/v1/loans/999999', token: $token)
            ->assertNotFound();
    }
}
