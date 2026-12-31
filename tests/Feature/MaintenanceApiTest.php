<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Pengujian endpoint perawatan aset.
 *
 * @author Haekal
 */
class MaintenanceApiTest extends TestCase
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

    private function makeAsset(string $code = 'ELK-001'): Asset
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
            'name' => 'Aset '.$code,
            'description' => 'Aset untuk pengujian.',
            'status' => AssetStatus::Rusak,
        ]);
    }

    private function makeMaintenance(
        Asset $asset,
        User $reporter,
        string $issueDescription = 'Layar laptop rusak.',
    ): Maintenance {
        return Maintenance::create([
            'asset_id' => $asset->id,
            'reported_by' => $reporter->id,
            'issue_description' => $issueDescription,
            'status' => MaintenanceStatus::Dilaporkan,
            'reported_at' => '2026-12-20 08:00:00',
        ]);
    }

    public function test_index_returns_paginated_maintenances(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->makeAsset();
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->makeMaintenance($asset, $reporter, 'Kerusakan nomor '.$index.'.');
        }

        $this->api('GET', '/api/v1/maintenances', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'asset_id',
                        'reported_by',
                        'issue_description',
                        'action_taken',
                        'status',
                        'reported_at',
                        'completed_at',
                        'asset',
                        'reporter',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_store_creates_maintenance_with_201_status(): void
    {
        $petugas = User::factory()->petugas()->create();
        $asset = $this->makeAsset();
        $token = $this->tokenFor($petugas);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Kipas proyektor berbunyi keras.',
            'action_taken' => 'Pemeriksaan awal sedang dilakukan.',
            'reported_at' => '2026-12-20 08:00:00',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.asset_id', $asset->id)
            ->assertJsonPath('data.reported_by', $petugas->id)
            ->assertJsonPath('data.issue_description', 'Kipas proyektor berbunyi keras.')
            ->assertJsonPath('data.action_taken', 'Pemeriksaan awal sedang dilakukan.')
            ->assertJsonPath('data.status', 'dilaporkan')
            ->assertJsonPath('data.completed_at', null)
            ->assertJsonPath('data.asset.id', $asset->id)
            ->assertJsonPath('data.reporter.id', $petugas->id);

        $this->assertDatabaseHas('maintenances', [
            'asset_id' => $asset->id,
            'reported_by' => $petugas->id,
            'issue_description' => 'Kipas proyektor berbunyi keras.',
            'status' => 'dilaporkan',
            'completed_at' => null,
        ]);
    }

    public function test_store_validation_fails_with_422_for_invalid_payload(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $asset = $this->makeAsset();

        $this->api('POST', '/api/v1/maintenances', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id', 'issue_description']);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => 999999,
            'issue_description' => 'Kerusakan aset.',
            'reported_at' => 'bukan-tanggal',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id', 'reported_at']);

        $this->assertDatabaseCount('maintenances', 0);
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);
    }

    public function test_access_is_denied_for_guest_and_forbidden_role(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->makeAsset();
        $maintenance = $this->makeMaintenance($asset, $reporter);
        $mahasiswaToken = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('GET', '/api/v1/maintenances')->assertUnauthorized();
        $this->api('GET', '/api/v1/maintenances', token: $mahasiswaToken)->assertForbidden();
        $this->api('POST', '/api/maintenances/'.$maintenance->id.'/complete', token: $mahasiswaToken)
            ->assertForbidden();
    }

    public function test_show_returns_404_for_nonexistent_maintenance(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('GET', '/api/v1/maintenances/999999', token: $token)
            ->assertNotFound();
    }
}
