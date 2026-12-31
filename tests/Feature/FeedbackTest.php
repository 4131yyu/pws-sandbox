<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\FeedbackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FeedbackTest extends TestCase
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

    private function createFeedback(
        Loan $loan,
        User $user,
        int $rating = 5,
        ?string $comment = 'Pelayanan sangat baik.',
    ): Feedback {
        return Feedback::create([
            'loan_id' => $loan->id,
            'user_id' => $user->id,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }

    public function test_model_uses_feedbacks_table(): void
    {
        $this->assertSame('feedbacks', (new Feedback)->getTable());
    }

    public function test_index_returns_paginated_feedbacks_with_relations(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->createFeedback(
                $loan,
                $owner,
                comment: 'Komentar feedback '.$index.'.',
            );
        }

        $this->api('GET', '/api/v1/feedbacks', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.loan_id', $loan->id)
            ->assertJsonPath('data.0.user_id', $owner->id)
            ->assertJsonPath('data.0.rating', 5)
            ->assertJsonPath('data.0.loan.id', $loan->id)
            ->assertJsonPath('data.0.loan.purpose', 'Peminjaman alat untuk kegiatan kampus.')
            ->assertJsonPath('data.0.user.id', $owner->id)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'loan_id',
                        'user_id',
                        'rating',
                        'comment',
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
                        'user' => [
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

    public function test_mahasiswa_only_sees_own_feedbacks_while_staff_sees_all(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherOwner = User::factory()->mahasiswa()->create();
        $ownFeedback = $this->createFeedback(
            $this->createLoan($owner, 'Peminjaman milik mahasiswa.'),
            $owner,
        );
        $otherFeedback = $this->createFeedback(
            $this->createLoan($otherOwner, 'Peminjaman milik mahasiswa lain.'),
            $otherOwner,
            4,
            'Komentar lain.',
        );

        $this->api('GET', '/api/v1/feedbacks', token: $this->tokenFor($owner))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $ownFeedback->id);

        foreach ([
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ] as $staff) {
            $this->api('GET', '/api/v1/feedbacks', token: $this->tokenFor($staff))
                ->assertOk()
                ->assertJsonPath('meta.total', 2);
        }

        $this->assertNotSame($ownFeedback->id, $otherFeedback->id);
    }

    public function test_show_allows_owner_and_staff_but_forbids_other_mahasiswa(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherMahasiswa = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $feedback = $this->createFeedback($loan, $owner);

        $allowedUsers = [
            $owner,
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($allowedUsers as $user) {
            $this->api('GET', '/api/v1/feedbacks/'.$feedback->id, token: $this->tokenFor($user))
                ->assertOk()
                ->assertJsonPath('data.id', $feedback->id)
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.user_id', $owner->id)
                ->assertJsonPath('data.rating', 5)
                ->assertJsonPath('data.comment', 'Pelayanan sangat baik.')
                ->assertJsonPath('data.loan.id', $loan->id)
                ->assertJsonPath('data.user.id', $owner->id);
        }

        $this->api('GET', '/api/v1/feedbacks/'.$feedback->id, token: $this->tokenFor($otherMahasiswa))
            ->assertForbidden();
    }

    public function test_authenticated_user_can_create_feedback_with_own_user_id(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $otherUser = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor($owner);

        $this->api('POST', '/api/v1/feedbacks', [
            'loan_id' => $loan->id,
            'user_id' => $otherUser->id,
            'rating' => 5,
            'comment' => 'Proses peminjaman sangat mudah.',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.loan_id', $loan->id)
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.comment', 'Proses peminjaman sangat mudah.')
            ->assertJsonPath('data.loan.id', $loan->id)
            ->assertJsonPath('data.user.id', $owner->id);

        $this->assertDatabaseHas('feedbacks', [
            'loan_id' => $loan->id,
            'user_id' => $owner->id,
            'rating' => 5,
            'comment' => 'Proses peminjaman sangat mudah.',
        ]);
    }

    public function test_staff_can_create_feedback_without_comment(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $staff = User::factory()->petugas()->create();
        $loan = $this->createLoan($owner);

        $this->api('POST', '/api/v1/feedbacks', [
            'loan_id' => $loan->id,
            'rating' => 4,
        ], token: $this->tokenFor($staff))
            ->assertCreated()
            ->assertJsonPath('data.user_id', $staff->id)
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.comment', null)
            ->assertJsonPath('data.user.id', $staff->id);

        $this->assertDatabaseHas('feedbacks', [
            'loan_id' => $loan->id,
            'user_id' => $staff->id,
            'rating' => 4,
            'comment' => null,
        ]);
    }

    public function test_store_validates_payload(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor($owner);

        $this->api('POST', '/api/v1/feedbacks', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'rating']);

        $this->api('POST', '/api/v1/feedbacks', [
            'loan_id' => 999999,
            'rating' => 5,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id']);

        foreach ([0, 6, -1, 'abc', 1.5] as $invalidRating) {
            $this->api('POST', '/api/v1/feedbacks', [
                'loan_id' => $loan->id,
                'rating' => $invalidRating,
            ], $token)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['rating']);
        }

        $this->api('POST', '/api/v1/feedbacks', [
            'loan_id' => $loan->id,
            'rating' => 5,
            'comment' => ['bukan string'],
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);

        $this->assertDatabaseCount('feedbacks', 0);
    }

    public function test_staff_can_update_feedback_with_put_and_patch(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $firstLoan = $this->createLoan($owner, 'Peminjaman pertama.');
        $secondLoan = $this->createLoan($owner, 'Peminjaman kedua.');
        $feedback = $this->createFeedback($firstLoan, $owner);
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $petugasToken = $this->tokenFor($petugas);
        $adminToken = $this->tokenFor($admin);

        $this->api('PATCH', '/api/v1/feedbacks/'.$feedback->id, [
            'rating' => 4,
            'user_id' => $petugas->id,
        ], $petugasToken)
            ->assertOk()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.comment', 'Pelayanan sangat baik.')
            ->assertJsonPath('data.user_id', $owner->id);

        $this->api('PATCH', '/api/v1/feedbacks/'.$feedback->id, [
            'comment' => null,
            'loan_id' => $secondLoan->id,
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $secondLoan->id)
            ->assertJsonPath('data.loan.id', $secondLoan->id)
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.comment', null)
            ->assertJsonPath('data.user_id', $owner->id);

        foreach ([0, 6, 'abc'] as $invalidRating) {
            $this->api('PATCH', '/api/v1/feedbacks/'.$feedback->id, [
                'rating' => $invalidRating,
            ], $adminToken)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['rating']);
        }

        $this->api('PUT', '/api/v1/feedbacks/'.$feedback->id, [
            'loan_id' => $firstLoan->id,
            'rating' => 3,
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);

        $this->api('PUT', '/api/v1/feedbacks/'.$feedback->id, [
            'loan_id' => $firstLoan->id,
            'rating' => 3,
            'comment' => 'Pelayanan cukup baik.',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $firstLoan->id)
            ->assertJsonPath('data.rating', 3)
            ->assertJsonPath('data.comment', 'Pelayanan cukup baik.')
            ->assertJsonPath('data.user_id', $owner->id);

        $this->assertDatabaseHas('feedbacks', [
            'id' => $feedback->id,
            'loan_id' => $firstLoan->id,
            'user_id' => $owner->id,
            'rating' => 3,
            'comment' => 'Pelayanan cukup baik.',
        ]);
    }

    public function test_mahasiswa_cannot_update_or_delete_feedback(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $feedback = $this->createFeedback($loan, $owner);
        $token = $this->tokenFor($owner);

        $this->api('PUT', '/api/v1/feedbacks/'.$feedback->id, [
            'loan_id' => $loan->id,
            'rating' => 1,
            'comment' => 'Diubah.',
        ], $token)->assertForbidden();

        $this->api('PATCH', '/api/v1/feedbacks/'.$feedback->id, [
            'rating' => 1,
        ], $token)->assertForbidden();

        $this->api('DELETE', '/api/v1/feedbacks/'.$feedback->id, token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('feedbacks', [
            'id' => $feedback->id,
            'rating' => 5,
            'comment' => 'Pelayanan sangat baik.',
        ]);
    }

    public function test_staff_can_delete_feedback(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $feedback = $this->createFeedback($loan, $owner);
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('DELETE', '/api/v1/feedbacks/'.$feedback->id, token: $token)
            ->assertNoContent();

        $this->assertDatabaseMissing('feedbacks', ['id' => $feedback->id]);

        $this->api('DELETE', '/api/v1/feedbacks/'.$feedback->id, token: $token)
            ->assertNotFound();
    }

    public function test_guest_cannot_access_feedback_endpoints(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $feedback = $this->createFeedback($loan, $owner);

        $this->api('GET', '/api/v1/feedbacks')->assertUnauthorized();
        $this->api('GET', '/api/v1/feedbacks/'.$feedback->id)->assertUnauthorized();

        $this->api('POST', '/api/v1/feedbacks', [
            'loan_id' => $loan->id,
            'rating' => 5,
        ])->assertUnauthorized();

        $this->api('PUT', '/api/v1/feedbacks/'.$feedback->id, [
            'loan_id' => $loan->id,
            'rating' => 5,
            'comment' => null,
        ])->assertUnauthorized();

        $this->api('PATCH', '/api/v1/feedbacks/'.$feedback->id, [
            'rating' => 5,
        ])->assertUnauthorized();

        $this->api('DELETE', '/api/v1/feedbacks/'.$feedback->id)->assertUnauthorized();
    }

    public function test_feedback_seeder_is_idempotent_and_consistent(): void
    {
        $this->seed(FeedbackSeeder::class);
        $this->seed(FeedbackSeeder::class);

        $this->assertDatabaseCount('feedbacks', 3);

        foreach (Feedback::with(['loan', 'user'])->get() as $feedback) {
            $this->assertGreaterThanOrEqual(1, $feedback->rating);
            $this->assertLessThanOrEqual(5, $feedback->rating);
            $this->assertNotNull($feedback->loan);
            $this->assertNotNull($feedback->user);
        }

        $this->assertSame(1, Feedback::whereNull('comment')->count());
    }
}
