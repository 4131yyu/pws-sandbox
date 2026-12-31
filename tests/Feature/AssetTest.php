<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AssetTest extends TestCase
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

    private function createCategory(string $name = 'Elektronik'): Category
    {
        return Category::create([
            'name' => $name,
            'description' => 'Kategori aset.',
        ]);
    }

    private function createLocation(string $name = 'Laboratorium Komputer B-201'): Location
    {
        return Location::create([
            'name' => $name,
            'building' => 'Gedung B',
            'floor' => '2',
            'room' => 'B-201',
            'capacity' => 30,
        ]);
    }

    private function createAsset(
        Category $category,
        Location $location,
        string $code = 'ELK-001',
        AssetStatus $status = AssetStatus::Tersedia,
        string $name = 'Laptop ASUS Vivobook',
        ?string $description = 'Laptop untuk kegiatan praktikum.',
    ): Asset {
        return Asset::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'code' => $code,
            'name' => $name,
            'description' => $description,
            'status' => $status,
        ]);
    }

    public function test_index_returns_paginated_assets_with_loaded_relations(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();

        foreach (range(1, 16) as $index) {
            $this->createAsset(
                $category,
                $location,
                'AST-'.$index,
                AssetStatus::Tersedia,
                'Aset '.$index,
                'Deskripsi aset '.$index,
            );
        }

        $this->api('GET', '/api/v1/assets', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'category_id',
                        'location_id',
                        'code',
                        'name',
                        'description',
                        'status',
                        'category' => ['id', 'name', 'description'],
                        'location' => ['id', 'name', 'building', 'floor', 'room', 'capacity'],
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_all_roles_can_view_assets_with_relations(): void
    {
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);

        $users = [
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/assets', token: $token)
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.status', 'tersedia')
                ->assertJsonPath('data.0.category.id', $category->id)
                ->assertJsonPath('data.0.category.name', 'Elektronik')
                ->assertJsonPath('data.0.location.id', $location->id)
                ->assertJsonPath('data.0.location.name', 'Laboratorium Komputer B-201');

            $this->api('GET', "/api/v1/assets/{$asset->id}", token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $asset->id)
                ->assertJsonPath('data.category.id', $category->id)
                ->assertJsonPath('data.location.id', $location->id);
        }
    }

    public function test_petugas_can_create_asset_with_default_status_and_relations(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();

        $this->api('POST', '/api/v1/assets', [
            'category_id' => $category->id,
            'location_id' => $location->id,
            'code' => 'ELK-010',
            'name' => 'Printer LaserJet',
            'description' => 'Printer untuk ruang administrasi.',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.code', 'ELK-010')
            ->assertJsonPath('data.name', 'Printer LaserJet')
            ->assertJsonPath('data.status', 'tersedia')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.location.id', $location->id);

        $this->assertDatabaseHas('assets', [
            'code' => 'ELK-010',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'status' => 'tersedia',
        ]);
    }

    public function test_store_validation_rejects_invalid_payload_and_duplicate_code(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $this->createAsset($category, $location, 'ELK-001');

        $this->api('POST', '/api/v1/assets', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'location_id', 'code', 'name']);

        $this->api('POST', '/api/v1/assets', [
            'category_id' => 999999,
            'location_id' => 999999,
            'code' => 'ELK-001',
            'name' => 'Aset Duplikat',
            'status' => 'hilang',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'location_id', 'code', 'status']);

        $this->api('POST', '/api/v1/assets', [
            'category_id' => $category->id,
            'location_id' => $location->id,
            'code' => 'ELK-002',
            'name' => 'Aset Rusak',
            'description' => null,
            'status' => 'rusak',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.status', 'rusak')
            ->assertJsonPath('data.description', null);
    }

    public function test_put_requires_complete_payload_and_replaces_asset(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);

        $newCategory = $this->createCategory('Furnitur');
        $newLocation = $this->createLocation('Ruang Rapat D-301');

        $this->api('PUT', "/api/v1/assets/{$asset->id}", [
            'name' => 'Aset Baru',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'category_id',
                'location_id',
                'code',
                'description',
                'status',
            ]);

        $this->api('PUT', "/api/v1/assets/{$asset->id}", [
            'category_id' => $newCategory->id,
            'location_id' => $newLocation->id,
            'code' => 'ELK-001',
            'name' => 'Meja Rapat Baru',
            'description' => 'Deskripsi baru.',
            'status' => 'dipinjam',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.category_id', $newCategory->id)
            ->assertJsonPath('data.location_id', $newLocation->id)
            ->assertJsonPath('data.code', 'ELK-001')
            ->assertJsonPath('data.name', 'Meja Rapat Baru')
            ->assertJsonPath('data.description', 'Deskripsi baru.')
            ->assertJsonPath('data.status', 'dipinjam')
            ->assertJsonPath('data.category.id', $newCategory->id)
            ->assertJsonPath('data.location.id', $newLocation->id);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'category_id' => $newCategory->id,
            'location_id' => $newLocation->id,
            'code' => 'ELK-001',
            'name' => 'Meja Rapat Baru',
            'description' => 'Deskripsi baru.',
            'status' => 'dipinjam',
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);

        $this->api('PATCH', "/api/v1/assets/{$asset->id}", [
            'status' => 'rusak',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.location_id', $location->id)
            ->assertJsonPath('data.code', 'ELK-001')
            ->assertJsonPath('data.name', 'Laptop ASUS Vivobook')
            ->assertJsonPath('data.description', 'Laptop untuk kegiatan praktikum.')
            ->assertJsonPath('data.status', 'rusak');

        $this->api('PATCH', "/api/v1/assets/{$asset->id}", [
            'code' => 'ELK-099',
            'description' => null,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.code', 'ELK-099')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.status', 'rusak')
            ->assertJsonPath('data.name', 'Laptop ASUS Vivobook');
    }

    public function test_update_rejects_duplicate_code_invalid_status_and_invalid_relations(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location, 'ELK-001');
        $this->createAsset($category, $location, 'ELK-002', AssetStatus::Tersedia, 'Aset Kedua');

        $this->api('PATCH', "/api/v1/assets/{$asset->id}", [
            'code' => 'ELK-002',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->api('PATCH', "/api/v1/assets/{$asset->id}", [
            'status' => 'hilang',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->api('PATCH', "/api/v1/assets/{$asset->id}", [
            'category_id' => 999999,
            'location_id' => 999999,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'location_id']);
    }

    public function test_admin_can_soft_delete_asset_and_it_is_hidden_from_reads(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);

        $this->api('DELETE', "/api/v1/assets/{$asset->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('assets', ['id' => $asset->id]);

        $this->api('GET', "/api/v1/assets/{$asset->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/assets', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_admin_can_restore_soft_deleted_asset(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location, 'ELK-001', AssetStatus::Dipinjam);

        $asset->delete();
        $this->assertSoftDeleted('assets', ['id' => $asset->id]);

        $this->api('POST', "/api/v1/assets/{$asset->id}/restore", token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $asset->id)
            ->assertJsonPath('data.code', 'ELK-001')
            ->assertJsonPath('data.status', 'dipinjam')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.location.id', $location->id);

        $this->assertNotSoftDeleted('assets', ['id' => $asset->id]);

        $this->api('GET', "/api/v1/assets/{$asset->id}", token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $asset->id);
    }

    public function test_restore_is_admin_only_and_returns_404_for_unknown_asset(): void
    {
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);
        $asset->delete();

        foreach ([User::factory()->mahasiswa()->create(), User::factory()->petugas()->create()] as $user) {
            $token = $this->tokenFor($user);

            $this->api('POST', "/api/v1/assets/{$asset->id}/restore", token: $token)
                ->assertForbidden();
        }

        $this->api('POST', "/api/v1/assets/{$asset->id}/restore")
            ->assertUnauthorized();

        $this->assertSoftDeleted('assets', ['id' => $asset->id]);

        $adminToken = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/assets/999999/restore', token: $adminToken)
            ->assertNotFound();
    }

    public function test_mahasiswa_cannot_modify_assets(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());
        $category = $this->createCategory();
        $location = $this->createLocation();
        $asset = $this->createAsset($category, $location);

        $payload = [
            'category_id' => $category->id,
            'location_id' => $location->id,
            'code' => 'ELK-010',
            'name' => 'Aset Ubahan',
            'description' => 'Deskripsi',
            'status' => 'tersedia',
        ];

        $this->api('POST', '/api/v1/assets', $payload, $token)->assertForbidden();
        $this->api('PUT', "/api/v1/assets/{$asset->id}", $payload, $token)->assertForbidden();
        $this->api('PATCH', "/api/v1/assets/{$asset->id}", ['name' => 'Aset Ubahan'], $token)->assertForbidden();
        $this->api('DELETE', "/api/v1/assets/{$asset->id}", token: $token)->assertForbidden();

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Laptop ASUS Vivobook',
        ]);
    }

    public function test_asset_seeder_is_idempotent_and_restores_soft_deleted_assets(): void
    {
        $this->seed(AssetSeeder::class);
        $this->seed(AssetSeeder::class);

        $this->assertDatabaseCount('assets', 5);

        $asset = Asset::where('code', 'ELK-001')->firstOrFail();
        $asset->delete();

        $this->seed(AssetSeeder::class);

        $this->assertNotSoftDeleted('assets', ['id' => $asset->id]);
        $this->assertDatabaseCount('assets', 5);
    }
}
