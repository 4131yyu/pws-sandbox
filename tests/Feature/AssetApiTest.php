<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Pengujian endpoint aset.
 *
 * @author Abiyyu
 */
class AssetApiTest extends TestCase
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

    private function makeAsset(
        string $code = 'AST-001',
        string $name = 'Laptop ASUS Vivobook',
        AssetStatus $status = AssetStatus::Tersedia,
    ): Asset {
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
            'status' => $status,
        ]);
    }

    public function test_index_returns_paginated_assets(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->makeAsset('AST-'.$index, 'Aset '.$index);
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
                        'category',
                        'location',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_store_creates_asset_with_201_status(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $existing = $this->makeAsset('AST-BASE', 'Aset Dasar');

        $this->api('POST', '/api/v1/assets', [
            'category_id' => $existing->category_id,
            'location_id' => $existing->location_id,
            'code' => 'AST-NEW',
            'name' => 'Proyektor Epson EB-X06',
            'description' => 'Proyektor untuk kegiatan perkuliahan.',
            'status' => 'tersedia',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.code', 'AST-NEW')
            ->assertJsonPath('data.name', 'Proyektor Epson EB-X06')
            ->assertJsonPath('data.status', 'tersedia')
            ->assertJsonPath('data.category.id', $existing->category_id)
            ->assertJsonPath('data.location.id', $existing->location_id);

        $this->assertDatabaseHas('assets', [
            'code' => 'AST-NEW',
            'name' => 'Proyektor Epson EB-X06',
            'status' => 'tersedia',
        ]);
    }

    public function test_store_validation_fails_with_422_for_invalid_payload(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $existing = $this->makeAsset('AST-001', 'Aset Pertama');

        $this->api('POST', '/api/v1/assets', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'location_id', 'code', 'name']);

        $this->api('POST', '/api/v1/assets', [
            'category_id' => $existing->category_id,
            'location_id' => $existing->location_id,
            'code' => 'AST-001',
            'name' => 'Aset Duplikat',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->assertDatabaseCount('assets', 1);
    }

    public function test_access_is_denied_for_guest_and_forbidden_role(): void
    {
        $mahasiswaToken = $this->tokenFor(User::factory()->mahasiswa()->create());
        $this->makeAsset();

        $this->api('GET', '/api/v1/assets')->assertUnauthorized();
        $this->api('GET', '/api/v1/assets', token: $mahasiswaToken)->assertOk();
        $this->api('POST', '/api/v1/assets', [
            'category_id' => 1,
            'location_id' => 1,
            'code' => 'AST-X',
            'name' => 'Aset X',
        ], $mahasiswaToken)->assertForbidden();
    }

    public function test_show_returns_404_for_nonexistent_asset(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('GET', '/api/v1/assets/999999', token: $token)
            ->assertNotFound();

        $asset = $this->makeAsset();
        $asset->delete();

        $this->api('GET', '/api/v1/assets/'.$asset->id, token: $token)
            ->assertNotFound();
    }
}
