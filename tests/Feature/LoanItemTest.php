<?php

namespace Tests\Feature;

use App\Http\Resources\LoanItemResource;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\LoanItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoanItemTest extends TestCase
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

    private function createAsset(string $code = 'ELK-001', string $name = 'Laptop ASUS Vivobook'): Asset
    {
        $category = Category::firstOrCreate(
            ['name' => 'Elektronik'],
            ['description' => 'Kategori aset elektronik.'],
        );

        $location = Location::firstOrCreate(
            ['name' => 'Laboratorium Komputer B-201'],
            [
                'building' => 'Gedung B',
                'floor' => '2',
                'room' => 'B-201',
                'capacity' => 30,
            ],
        );

        return Asset::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'code' => $code,
            'name' => $name,
            'description' => 'Aset untuk pengujian.',
            'status' => 'tersedia',
        ]);
    }

    private function createLoan(User $user, string $purpose = 'Peminjaman laptop untuk praktikum.'): Loan
    {
        return Loan::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'loan_date' => '2027-01-05',
            'due_date' => '2027-01-07',
        ]);
    }

    private function createLoanItem(Loan $loan, Asset $asset): LoanItem
    {
        return LoanItem::create([
            'loan_id' => $loan->id,
            'asset_id' => $asset->id,
        ]);
    }

    public function test_index_returns_paginated_loan_items_with_relations(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $asset = $this->createAsset('AST-'.$index, 'Aset '.$index);
            $this->createLoanItem($loan, $asset);
        }

        $this->api('GET', '/api/v1/loan-items', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.loan.id', $loan->id)
            ->assertJsonPath('data.0.loan.purpose', 'Peminjaman laptop untuk praktikum.')
            ->assertJsonPath('data.0.loan.loan_date', '2027-01-05')
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'loan_id',
                        'asset_id',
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
                        'asset' => [
                            'id',
                            'category_id',
                            'location_id',
                            'code',
                            'name',
                            'description',
                            'status',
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

    public function test_all_roles_can_view_loan_items_with_relations(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $loanItem = $this->createLoanItem($loan, $asset);

        $users = [
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/loan-items', token: $token)
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', $loanItem->id)
                ->assertJsonPath('data.0.loan.id', $loan->id)
                ->assertJsonPath('data.0.asset.id', $asset->id);

            $this->api('GET', "/api/v1/loan-items/{$loanItem->id}", token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $loanItem->id)
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.asset_id', $asset->id)
                ->assertJsonPath('data.loan.id', $loan->id)
                ->assertJsonPath('data.loan.purpose', 'Peminjaman laptop untuk praktikum.')
                ->assertJsonPath('data.asset.id', $asset->id)
                ->assertJsonPath('data.asset.code', 'ELK-001');
        }
    }

    public function test_staff_can_create_loan_item_and_returns_201_with_relations(): void
    {
        foreach ([
            ['role' => 'petugas'],
            ['role' => 'admin'],
        ] as $case) {
            $owner = User::factory()->mahasiswa()->create();
            $actor = User::factory()->{$case['role']}()->create();
            $token = $this->tokenFor($actor);
            $loan = $this->createLoan($owner, 'Peminjaman untuk '.$case['role']);
            $asset = $this->createAsset('AST-'.$case['role'], 'Aset '.$case['role']);

            $this->api('POST', '/api/v1/loan-items', [
                'loan_id' => $loan->id,
                'asset_id' => $asset->id,
            ], $token)
                ->assertCreated()
                ->assertJsonPath('data.loan_id', $loan->id)
                ->assertJsonPath('data.asset_id', $asset->id)
                ->assertJsonPath('data.loan.id', $loan->id)
                ->assertJsonPath('data.loan.purpose', 'Peminjaman untuk '.$case['role'])
                ->assertJsonPath('data.asset.id', $asset->id)
                ->assertJsonPath('data.asset.code', 'AST-'.$case['role']);

            $this->assertDatabaseHas('loan_items', [
                'loan_id' => $loan->id,
                'asset_id' => $asset->id,
            ]);
        }
    }

    public function test_store_validates_relations_soft_deleted_assets_and_duplicate_pairs(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $deletedAsset = $this->createAsset('AST-002', 'Aset Terhapus');
        $deletedAsset->delete();
        $this->createLoanItem($loan, $asset);

        $this->api('POST', '/api/v1/loan-items', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'asset_id']);

        $this->api('POST', '/api/v1/loan-items', [
            'loan_id' => 999999,
            'asset_id' => 999999,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['loan_id', 'asset_id']);

        $this->api('POST', '/api/v1/loan-items', [
            'loan_id' => $loan->id,
            'asset_id' => $deletedAsset->id,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->api('POST', '/api/v1/loan-items', [
            'loan_id' => $loan->id,
            'asset_id' => $asset->id,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->assertDatabaseCount('loan_items', 1);
    }

    public function test_put_and_patch_update_loan_item_with_validation_and_unique_pair_check(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $owner = User::factory()->mahasiswa()->create();
        $firstLoan = $this->createLoan($owner, 'Peminjaman pertama.');
        $secondLoan = $this->createLoan($owner, 'Peminjaman kedua.');
        $firstAsset = $this->createAsset('AST-001', 'Aset Pertama');
        $secondAsset = $this->createAsset('AST-002', 'Aset Kedua');
        $firstItem = $this->createLoanItem($firstLoan, $firstAsset);
        $this->createLoanItem($firstLoan, $secondAsset);

        $this->api('PUT', "/api/v1/loan-items/{$firstItem->id}", [
            'loan_id' => $secondLoan->id,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->api('PUT', "/api/v1/loan-items/{$firstItem->id}", [
            'loan_id' => $secondLoan->id,
            'asset_id' => $secondAsset->id,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $secondLoan->id)
            ->assertJsonPath('data.asset_id', $secondAsset->id)
            ->assertJsonPath('data.loan.id', $secondLoan->id)
            ->assertJsonPath('data.loan.purpose', 'Peminjaman kedua.')
            ->assertJsonPath('data.asset.id', $secondAsset->id)
            ->assertJsonPath('data.asset.code', 'AST-002');

        $this->assertDatabaseHas('loan_items', [
            'id' => $firstItem->id,
            'loan_id' => $secondLoan->id,
            'asset_id' => $secondAsset->id,
        ]);

        $this->api('PATCH', "/api/v1/loan-items/{$firstItem->id}", [
            'loan_id' => $firstLoan->id,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->assertDatabaseHas('loan_items', [
            'id' => $firstItem->id,
            'loan_id' => $secondLoan->id,
            'asset_id' => $secondAsset->id,
        ]);

        $this->api('PATCH', "/api/v1/loan-items/{$firstItem->id}", [
            'asset_id' => $firstAsset->id,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.loan_id', $secondLoan->id)
            ->assertJsonPath('data.asset_id', $firstAsset->id)
            ->assertJsonPath('data.loan.id', $secondLoan->id)
            ->assertJsonPath('data.asset.id', $firstAsset->id);

        $this->assertDatabaseHas('loan_items', [
            'id' => $firstItem->id,
            'loan_id' => $secondLoan->id,
            'asset_id' => $firstAsset->id,
        ]);
    }

    public function test_admin_and_petugas_can_delete_loan_item(): void
    {
        foreach ([
            ['role' => 'petugas'],
            ['role' => 'admin'],
        ] as $case) {
            $owner = User::factory()->mahasiswa()->create();
            $actor = User::factory()->{$case['role']}()->create();
            $loan = $this->createLoan($owner, 'Peminjaman '.$case['role']);
            $asset = $this->createAsset('DEL-'.$case['role'], 'Aset '.$case['role']);
            $loanItem = $this->createLoanItem($loan, $asset);
            $token = $this->tokenFor($actor);

            $this->api('DELETE', "/api/v1/loan-items/{$loanItem->id}", token: $token)
                ->assertNoContent();

            $this->assertDatabaseMissing('loan_items', ['id' => $loanItem->id]);
        }
    }

    public function test_mahasiswa_cannot_manage_loan_items(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $token = $this->tokenFor($owner);
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $loanItem = $this->createLoanItem($loan, $asset);
        $otherAsset = $this->createAsset('AST-002', 'Aset Kedua');

        $this->api('POST', '/api/v1/loan-items', [
            'loan_id' => $loan->id,
            'asset_id' => $otherAsset->id,
        ], $token)->assertForbidden();

        $this->api('PUT', "/api/v1/loan-items/{$loanItem->id}", [
            'loan_id' => $loan->id,
            'asset_id' => $otherAsset->id,
        ], $token)->assertForbidden();

        $this->api('PATCH', "/api/v1/loan-items/{$loanItem->id}", [
            'asset_id' => $otherAsset->id,
        ], $token)->assertForbidden();

        $this->api('DELETE', "/api/v1/loan-items/{$loanItem->id}", token: $token)
            ->assertForbidden();

        $this->assertDatabaseHas('loan_items', [
            'id' => $loanItem->id,
            'loan_id' => $loan->id,
            'asset_id' => $asset->id,
        ]);
        $this->assertDatabaseCount('loan_items', 1);
    }

    public function test_guest_gets_401_for_loan_item_endpoints(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $loanItem = $this->createLoanItem($loan, $asset);

        $this->api('GET', '/api/v1/loan-items')->assertUnauthorized();
        $this->api('GET', "/api/v1/loan-items/{$loanItem->id}")->assertUnauthorized();
        $this->api('POST', '/api/v1/loan-items', [])->assertUnauthorized();
        $this->api('PUT', "/api/v1/loan-items/{$loanItem->id}", [])->assertUnauthorized();
        $this->api('PATCH', "/api/v1/loan-items/{$loanItem->id}", [])->assertUnauthorized();
        $this->api('DELETE', "/api/v1/loan-items/{$loanItem->id}")->assertUnauthorized();
    }

    public function test_resource_only_includes_loan_and_asset_relations_when_loaded(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $loanItem = $this->createLoanItem($loan, $asset);

        $withoutRelations = (new LoanItemResource($loanItem))->resolve(request());

        $this->assertArrayNotHasKey('loan', $withoutRelations);
        $this->assertArrayNotHasKey('asset', $withoutRelations);

        $withRelations = (new LoanItemResource($loanItem->load(['loan', 'asset'])))->resolve(request());

        $this->assertArrayHasKey('loan', $withRelations);
        $this->assertArrayHasKey('asset', $withRelations);
        $this->assertSame($loan->id, $withRelations['loan']['id']);
        $this->assertSame($asset->id, $withRelations['asset']['id']);
    }

    public function test_deleting_loan_cascades_its_loan_items(): void
    {
        $owner = User::factory()->mahasiswa()->create();
        $loan = $this->createLoan($owner);
        $asset = $this->createAsset();
        $loanItem = $this->createLoanItem($loan, $asset);

        $loan->delete();

        $this->assertDatabaseMissing('loan_items', ['id' => $loanItem->id]);
    }

    public function test_loan_item_seeder_is_idempotent(): void
    {
        $this->seed(LoanItemSeeder::class);
        $this->seed(LoanItemSeeder::class);

        $this->assertDatabaseCount('loan_items', 6);

        $loan = Loan::where('purpose', 'Peminjaman laptop untuk praktikum pemrograman.')->firstOrFail();
        $asset = Asset::where('code', 'ELK-001')->firstOrFail();

        $this->assertDatabaseHas('loan_items', [
            'loan_id' => $loan->id,
            'asset_id' => $asset->id,
        ]);
    }
}
