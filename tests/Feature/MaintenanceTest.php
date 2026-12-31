<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\User;
use Database\Seeders\MaintenanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MaintenanceTest extends TestCase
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

    private function createAsset(
        string $code = 'ELK-001',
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

    private function createMaintenance(
        Asset $asset,
        User $reporter,
        string $issueDescription = 'Layar laptop rusak.',
        MaintenanceStatus $status = MaintenanceStatus::Dilaporkan,
        ?string $actionTaken = null,
        string $reportedAt = '2026-12-20 08:00:00',
        ?string $completedAt = null,
    ): Maintenance {
        return Maintenance::create([
            'asset_id' => $asset->id,
            'reported_by' => $reporter->id,
            'issue_description' => $issueDescription,
            'action_taken' => $actionTaken,
            'status' => $status,
            'reported_at' => $reportedAt,
            'completed_at' => $completedAt,
        ]);
    }

    public function test_index_returns_paginated_maintenances_with_relations(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset();
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->createMaintenance(
                $asset,
                $reporter,
                'Kerusakan nomor '.$index.'.',
                MaintenanceStatus::Dilaporkan,
                'Tindakan nomor '.$index.'.',
            );
        }

        $response = $this->api('GET', '/api/v1/maintenances', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.asset_id', $asset->id)
            ->assertJsonPath('data.0.reported_by', $reporter->id)
            ->assertJsonPath('data.0.status', 'dilaporkan')
            ->assertJsonPath('data.0.completed_at', null)
            ->assertJsonPath('data.0.asset.id', $asset->id)
            ->assertJsonPath('data.0.asset.code', 'ELK-001')
            ->assertJsonPath('data.0.reporter.id', $reporter->id)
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
                        'reporter' => [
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

        $this->assertNotNull($response->json('data.0.reported_at'));
    }

    public function test_staff_can_view_maintenance_detail_with_relations(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset();
        $maintenance = $this->createMaintenance($asset, $reporter);

        foreach ([
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ] as $staff) {
            $this->api('GET', '/api/v1/maintenances/'.$maintenance->id, token: $this->tokenFor($staff))
                ->assertOk()
                ->assertJsonPath('data.id', $maintenance->id)
                ->assertJsonPath('data.asset_id', $asset->id)
                ->assertJsonPath('data.reported_by', $reporter->id)
                ->assertJsonPath('data.issue_description', 'Layar laptop rusak.')
                ->assertJsonPath('data.action_taken', null)
                ->assertJsonPath('data.status', 'dilaporkan')
                ->assertJsonPath('data.completed_at', null)
                ->assertJsonPath('data.asset.id', $asset->id)
                ->assertJsonPath('data.reporter.id', $reporter->id);
        }
    }

    public function test_store_creates_maintenance_with_authenticated_reporter_and_current_reported_at(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset();
        $now = Carbon::parse('2027-01-05 10:00:00');

        $this->travelTo($now);
        $token = $this->tokenFor($reporter);

        $response = $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Layar laptop rusak.',
            'reported_by' => $reporter->id + 100,
            'status' => 'selesai',
            'completed_at' => '2027-01-06 10:00:00',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.asset_id', $asset->id)
            ->assertJsonPath('data.reported_by', $reporter->id)
            ->assertJsonPath('data.issue_description', 'Layar laptop rusak.')
            ->assertJsonPath('data.action_taken', null)
            ->assertJsonPath('data.status', 'dilaporkan')
            ->assertJsonPath('data.completed_at', null)
            ->assertJsonPath('data.asset.id', $asset->id)
            ->assertJsonPath('data.reporter.id', $reporter->id);

        $this->assertSame($now->toISOString(), $response->json('data.reported_at'));

        $this->assertDatabaseHas('maintenances', [
            'asset_id' => $asset->id,
            'reported_by' => $reporter->id,
            'issue_description' => 'Layar laptop rusak.',
            'action_taken' => null,
            'status' => 'dilaporkan',
            'reported_at' => $now->format('Y-m-d H:i:s'),
            'completed_at' => null,
        ]);

        $this->travelBack();
    }

    public function test_store_accepts_provided_reported_at_and_optional_fields(): void
    {
        $reporter = User::factory()->admin()->create();
        $asset = $this->createAsset();
        $token = $this->tokenFor($reporter);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Kipas proyektor berbunyi keras.',
            'action_taken' => 'Pemeriksaan awal sedang dilakukan.',
            'reported_at' => '2026-12-20 08:00:00',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.reported_by', $reporter->id)
            ->assertJsonPath('data.action_taken', 'Pemeriksaan awal sedang dilakukan.')
            ->assertJsonPath('data.status', 'dilaporkan')
            ->assertJsonPath('data.reported_at', '2026-12-20T08:00:00.000000Z');

        $this->assertDatabaseHas('maintenances', [
            'asset_id' => $asset->id,
            'reported_by' => $reporter->id,
            'reported_at' => '2026-12-20 08:00:00',
        ]);
    }

    public function test_store_validates_payload(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $asset = $this->createAsset();
        $deletedAsset = $this->createAsset('ELK-002', 'Proyektor Epson');
        $deletedAsset->delete();

        $this->api('POST', '/api/v1/maintenances', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id', 'issue_description']);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => 999999,
            'issue_description' => 'Kerusakan.',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $deletedAsset->id,
            'issue_description' => 'Kerusakan.',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asset_id']);

        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Kerusakan.',
            'reported_at' => 'bukan-tanggal',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reported_at']);

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_staff_can_update_maintenance_with_put_and_patch(): void
    {
        $reporter = User::factory()->petugas()->create();
        $firstAsset = $this->createAsset('ELK-001', 'Laptop ASUS Vivobook');
        $secondAsset = $this->createAsset('ELK-002', 'Proyektor Epson');
        $maintenance = $this->createMaintenance($firstAsset, $reporter);
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $petugasToken = $this->tokenFor($petugas);
        $adminToken = $this->tokenFor($admin);

        $this->api('PATCH', '/api/v1/maintenances/'.$maintenance->id, [
            'action_taken' => 'Pemeriksaan awal oleh petugas.',
            'reported_by' => $petugas->id,
            'status' => 'selesai',
            'completed_at' => '2027-01-06 10:00:00',
        ], $petugasToken)
            ->assertOk()
            ->assertJsonPath('data.action_taken', 'Pemeriksaan awal oleh petugas.')
            ->assertJsonPath('data.reported_by', $reporter->id)
            ->assertJsonPath('data.status', 'dilaporkan')
            ->assertJsonPath('data.completed_at', null);

        $this->api('PATCH', '/api/v1/maintenances/'.$maintenance->id, [
            'asset_id' => $secondAsset->id,
            'reported_at' => '2026-12-21 09:30:00',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.asset_id', $secondAsset->id)
            ->assertJsonPath('data.asset.id', $secondAsset->id)
            ->assertJsonPath('data.reported_at', '2026-12-21T09:30:00.000000Z')
            ->assertJsonPath('data.status', 'dilaporkan');

        $this->api('PUT', '/api/v1/maintenances/'.$maintenance->id, [
            'asset_id' => $firstAsset->id,
            'issue_description' => 'Layar laptop pecah.',
        ], $adminToken)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['action_taken']);

        $this->api('PUT', '/api/v1/maintenances/'.$maintenance->id, [
            'asset_id' => $firstAsset->id,
            'issue_description' => 'Layar laptop pecah.',
            'action_taken' => null,
            'reported_at' => '2026-12-22 11:00:00',
        ], $adminToken)
            ->assertOk()
            ->assertJsonPath('data.asset_id', $firstAsset->id)
            ->assertJsonPath('data.issue_description', 'Layar laptop pecah.')
            ->assertJsonPath('data.action_taken', null)
            ->assertJsonPath('data.reported_at', '2026-12-22T11:00:00.000000Z')
            ->assertJsonPath('data.reported_by', $reporter->id)
            ->assertJsonPath('data.status', 'dilaporkan')
            ->assertJsonPath('data.completed_at', null);

        $this->assertDatabaseHas('maintenances', [
            'id' => $maintenance->id,
            'asset_id' => $firstAsset->id,
            'reported_by' => $reporter->id,
            'issue_description' => 'Layar laptop pecah.',
            'action_taken' => null,
            'status' => 'dilaporkan',
            'reported_at' => '2026-12-22 11:00:00',
            'completed_at' => null,
        ]);
    }

    public function test_admin_and_petugas_can_complete_maintenance_and_restore_asset_status(): void
    {
        $scenarios = [
            [
                'role' => 'petugas',
                'uri' => '/api/maintenances/',
                'status' => MaintenanceStatus::Dilaporkan,
                'action' => null,
                'payload' => ['action_taken' => 'Penggantian komponen selesai.'],
                'expected_action' => 'Penggantian komponen selesai.',
                'time' => '2027-01-10 09:15:00',
            ],
            [
                'role' => 'admin',
                'uri' => '/api/v1/maintenances/',
                'status' => MaintenanceStatus::Diproses,
                'action' => 'Sedang diperbaiki.',
                'payload' => [],
                'expected_action' => 'Sedang diperbaiki.',
                'time' => '2027-01-11 14:30:00',
            ],
        ];

        foreach ($scenarios as $index => $scenario) {
            $reporter = User::factory()->petugas()->create();
            $asset = $this->createAsset(
                'ELK-00'.($index + 1),
                'Aset maintenance '.$index,
                AssetStatus::Rusak,
            );
            $maintenance = $this->createMaintenance(
                $asset,
                $reporter,
                'Kerusakan aset '.$index.'.',
                $scenario['status'],
                $scenario['action'],
            );
            $staff = User::factory()->{$scenario['role']}()->create();
            $completedAt = Carbon::parse($scenario['time']);

            $this->travelTo($completedAt);
            $token = $this->tokenFor($staff);

            $response = $this->api(
                'POST',
                $scenario['uri'].$maintenance->id.'/complete',
                $scenario['payload'],
                $token,
            )
                ->assertOk()
                ->assertJsonPath('data.id', $maintenance->id)
                ->assertJsonPath('data.status', 'selesai')
                ->assertJsonPath('data.action_taken', $scenario['expected_action'])
                ->assertJsonPath('data.asset.id', $asset->id)
                ->assertJsonPath('data.asset.status', 'tersedia');

            $this->assertSame($completedAt->toISOString(), $response->json('data.completed_at'));

            $this->assertDatabaseHas('maintenances', [
                'id' => $maintenance->id,
                'status' => 'selesai',
                'action_taken' => $scenario['expected_action'],
                'completed_at' => $completedAt->format('Y-m-d H:i:s'),
            ]);
            $this->assertDatabaseHas('assets', [
                'id' => $asset->id,
                'status' => 'tersedia',
            ]);

            $this->api(
                'POST',
                $scenario['uri'].$maintenance->id.'/complete',
                token: $token,
            )->assertUnprocessable();

            $this->assertDatabaseHas('maintenances', [
                'id' => $maintenance->id,
                'status' => 'selesai',
                'completed_at' => $completedAt->format('Y-m-d H:i:s'),
            ]);

            $this->travelBack();
        }
    }

    public function test_completed_maintenance_cannot_be_completed_again_and_keeps_asset_status(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset('ELK-001', 'Laptop ASUS Vivobook', AssetStatus::Rusak);
        $maintenance = $this->createMaintenance(
            $asset,
            $reporter,
            'Layar laptop rusak.',
            MaintenanceStatus::Selesai,
            'Sudah diperbaiki.',
            completedAt: '2026-12-25 10:00:00',
        );
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('POST', '/api/maintenances/'.$maintenance->id.'/complete', token: $token)
            ->assertUnprocessable();

        $this->assertDatabaseHas('maintenances', [
            'id' => $maintenance->id,
            'status' => 'selesai',
            'completed_at' => '2026-12-25 10:00:00',
        ]);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'rusak',
        ]);
    }

    public function test_mahasiswa_is_forbidden_and_guest_is_unauthenticated(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset();
        $maintenance = $this->createMaintenance($asset, $reporter);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $this->api('GET', '/api/v1/maintenances', token: $token)->assertForbidden();
        $this->api('GET', '/api/v1/maintenances/'.$maintenance->id, token: $token)->assertForbidden();
        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Kerusakan.',
        ], $token)->assertForbidden();
        $this->api('PUT', '/api/v1/maintenances/'.$maintenance->id, [
            'asset_id' => $asset->id,
            'issue_description' => 'Kerusakan.',
            'action_taken' => null,
        ], $token)->assertForbidden();
        $this->api('PATCH', '/api/v1/maintenances/'.$maintenance->id, [
            'issue_description' => 'Kerusakan.',
        ], $token)->assertForbidden();
        $this->api('DELETE', '/api/v1/maintenances/'.$maintenance->id, token: $token)->assertForbidden();
        $this->api('POST', '/api/maintenances/'.$maintenance->id.'/complete', token: $token)->assertForbidden();
        $this->api('POST', '/api/v1/maintenances/'.$maintenance->id.'/complete', token: $token)->assertForbidden();

        $this->api('GET', '/api/v1/maintenances')->assertUnauthorized();
        $this->api('GET', '/api/v1/maintenances/'.$maintenance->id)->assertUnauthorized();
        $this->api('POST', '/api/v1/maintenances', [
            'asset_id' => $asset->id,
            'issue_description' => 'Kerusakan.',
        ])->assertUnauthorized();
        $this->api('PUT', '/api/v1/maintenances/'.$maintenance->id, [
            'asset_id' => $asset->id,
            'issue_description' => 'Kerusakan.',
            'action_taken' => null,
        ])->assertUnauthorized();
        $this->api('PATCH', '/api/v1/maintenances/'.$maintenance->id, [
            'issue_description' => 'Kerusakan.',
        ])->assertUnauthorized();
        $this->api('DELETE', '/api/v1/maintenances/'.$maintenance->id)->assertUnauthorized();
        $this->api('POST', '/api/maintenances/'.$maintenance->id.'/complete')->assertUnauthorized();
        $this->api('POST', '/api/v1/maintenances/'.$maintenance->id.'/complete')->assertUnauthorized();

        $this->assertDatabaseHas('maintenances', [
            'id' => $maintenance->id,
            'status' => 'dilaporkan',
            'completed_at' => null,
        ]);
    }

    public function test_staff_can_delete_maintenance(): void
    {
        $reporter = User::factory()->petugas()->create();
        $asset = $this->createAsset();
        $maintenance = $this->createMaintenance($asset, $reporter);
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('DELETE', '/api/v1/maintenances/'.$maintenance->id, token: $token)
            ->assertNoContent();

        $this->assertDatabaseMissing('maintenances', ['id' => $maintenance->id]);

        $this->api('DELETE', '/api/v1/maintenances/'.$maintenance->id, token: $token)
            ->assertNotFound();
    }

    public function test_maintenance_seeder_is_idempotent_and_consistent(): void
    {
        $this->seed(MaintenanceSeeder::class);
        $this->seed(MaintenanceSeeder::class);

        $this->assertDatabaseCount('maintenances', 3);
        $this->assertSame(1, Maintenance::where('status', MaintenanceStatus::Dilaporkan)->count());
        $this->assertSame(1, Maintenance::where('status', MaintenanceStatus::Diproses)->count());
        $this->assertSame(1, Maintenance::where('status', MaintenanceStatus::Selesai)->count());
        $this->assertDatabaseHas('users', ['email' => 'petugas@kampus.ac.id']);

        $reported = Maintenance::where('status', MaintenanceStatus::Dilaporkan)->firstOrFail();
        $inProgress = Maintenance::where('status', MaintenanceStatus::Diproses)->firstOrFail();
        $completed = Maintenance::where('status', MaintenanceStatus::Selesai)->firstOrFail();

        $this->assertNull($reported->completed_at);
        $this->assertNull($inProgress->completed_at);
        $this->assertNotNull($completed->completed_at);
        $this->assertNotNull($reported->reporter);
        $this->assertSame(AssetStatus::Rusak, $inProgress->asset->status);
        $this->assertSame(AssetStatus::Tersedia, $completed->asset->status);
    }
}
