<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\VendorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class VendorTest extends TestCase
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

    private function createVendor(string $name = 'PT Elektronik Nusantara'): Vendor
    {
        return Vendor::create([
            'name' => $name,
            'contact_person' => 'Budi Santoso',
            'phone' => '021-5550101',
            'email' => 'sales@elektroniknusantara.co.id',
            'address' => 'Jl. Merdeka No. 10, Jakarta Pusat.',
        ]);
    }

    public function test_index_returns_paginated_vendors(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            $this->createVendor('Vendor '.$index);
        }

        $this->api('GET', '/api/v1/vendors', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'name',
                        'contact_person',
                        'phone',
                        'email',
                        'address',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_show_returns_a_single_vendor_for_petugas(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $vendor = $this->createVendor();

        $this->api('GET', "/api/v1/vendors/{$vendor->id}", token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $vendor->id)
            ->assertJsonPath('data.name', 'PT Elektronik Nusantara')
            ->assertJsonPath('data.contact_person', 'Budi Santoso')
            ->assertJsonPath('data.phone', '021-5550101')
            ->assertJsonPath('data.email', 'sales@elektroniknusantara.co.id')
            ->assertJsonPath('data.address', 'Jl. Merdeka No. 10, Jakarta Pusat.');
    }

    public function test_store_creates_a_vendor_with_201_status(): void
    {
        foreach (['admin', 'petugas'] as $role) {
            $token = $this->tokenFor(User::factory()->{$role}()->create());

            $this->api('POST', '/api/v1/vendors', [
                'name' => 'CV Sumber Furnitur '.$role,
                'contact_person' => 'Siti Aminah',
                'phone' => '022-5550202',
                'email' => 'pemesanan@sumberfurnitur.co.id',
                'address' => 'Jl. Industri Raya No. 25, Bandung.',
            ], $token)
                ->assertCreated()
                ->assertJsonPath('data.name', 'CV Sumber Furnitur '.$role)
                ->assertJsonPath('data.contact_person', 'Siti Aminah')
                ->assertJsonPath('data.phone', '022-5550202')
                ->assertJsonPath('data.email', 'pemesanan@sumberfurnitur.co.id')
                ->assertJsonPath('data.address', 'Jl. Industri Raya No. 25, Bandung.');

            $this->assertDatabaseHas('vendors', [
                'name' => 'CV Sumber Furnitur '.$role,
                'contact_person' => 'Siti Aminah',
                'phone' => '022-5550202',
                'email' => 'pemesanan@sumberfurnitur.co.id',
                'address' => 'Jl. Industri Raya No. 25, Bandung.',
                'deleted_at' => null,
            ]);
        }
    }

    public function test_store_allows_nullable_fields(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/vendors', [
            'name' => 'Vendor Tanpa Kontak',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Vendor Tanpa Kontak')
            ->assertJsonPath('data.contact_person', null)
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.address', null);
    }

    public function test_store_validation_rejects_missing_or_duplicate_name_and_invalid_email(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $this->createVendor();

        $this->api('POST', '/api/v1/vendors', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->api('POST', '/api/v1/vendors', ['name' => 'PT Elektronik Nusantara'], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->api('POST', '/api/v1/vendors', [
            'name' => 'Vendor Baru',
            'email' => 'bukan-email',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('vendors', 1);
    }

    public function test_put_requires_complete_payload_and_replaces_vendor(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $vendor = $this->createVendor();

        $this->api('PUT', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'PT Elektronik Nusantara Baru',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_person', 'phone', 'email', 'address']);

        $this->api('PUT', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'PT Elektronik Nusantara Baru',
            'contact_person' => 'Andi Wijaya',
            'phone' => '031-5550303',
            'email' => 'info@elektronikbaru.co.id',
            'address' => 'Jl. Pendidikan No. 8, Surabaya.',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'PT Elektronik Nusantara Baru')
            ->assertJsonPath('data.contact_person', 'Andi Wijaya')
            ->assertJsonPath('data.phone', '031-5550303')
            ->assertJsonPath('data.email', 'info@elektronikbaru.co.id')
            ->assertJsonPath('data.address', 'Jl. Pendidikan No. 8, Surabaya.');

        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'name' => 'PT Elektronik Nusantara Baru',
            'contact_person' => 'Andi Wijaya',
            'phone' => '031-5550303',
            'email' => 'info@elektronikbaru.co.id',
            'address' => 'Jl. Pendidikan No. 8, Surabaya.',
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $vendor = $this->createVendor();

        $this->api('PATCH', "/api/v1/vendors/{$vendor->id}", [
            'phone' => '021-5559999',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'PT Elektronik Nusantara')
            ->assertJsonPath('data.phone', '021-5559999')
            ->assertJsonPath('data.contact_person', 'Budi Santoso');

        $this->api('PATCH', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'PT Elektronik Nusantara Terbaru',
            'email' => null,
            'address' => null,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'PT Elektronik Nusantara Terbaru')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.address', null)
            ->assertJsonPath('data.phone', '021-5559999');
    }

    public function test_update_rejects_duplicate_name_but_allows_its_own_name(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $vendor = $this->createVendor('PT Elektronik Nusantara');
        $this->createVendor('CV Sumber Furnitur');

        $this->api('PATCH', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'PT Elektronik Nusantara',
        ], $token)->assertOk();

        $this->api('PUT', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'CV Sumber Furnitur',
            'contact_person' => null,
            'phone' => null,
            'email' => null,
            'address' => null,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_destroy_soft_deletes_vendor_and_hides_it_from_reads(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $vendor = $this->createVendor();

        $this->api('DELETE', "/api/v1/vendors/{$vendor->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('vendors', ['id' => $vendor->id]);

        $this->api('GET', "/api/v1/vendors/{$vendor->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/vendors', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_mahasiswa_is_forbidden_and_guest_is_unauthenticated(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());
        $vendor = $this->createVendor();

        $this->api('GET', '/api/v1/vendors', token: $token)->assertForbidden();
        $this->api('GET', "/api/v1/vendors/{$vendor->id}", token: $token)->assertForbidden();
        $this->api('POST', '/api/v1/vendors', ['name' => 'Vendor Baru'], $token)->assertForbidden();
        $this->api('PUT', "/api/v1/vendors/{$vendor->id}", [
            'name' => 'Vendor Baru',
            'contact_person' => null,
            'phone' => null,
            'email' => null,
            'address' => null,
        ], $token)->assertForbidden();
        $this->api('PATCH', "/api/v1/vendors/{$vendor->id}", ['name' => 'Vendor Baru'], $token)->assertForbidden();
        $this->api('DELETE', "/api/v1/vendors/{$vendor->id}", token: $token)->assertForbidden();

        $this->api('GET', '/api/v1/vendors')->assertUnauthorized();
        $this->api('POST', '/api/v1/vendors', ['name' => 'Vendor Baru'])->assertUnauthorized();
        $this->api('GET', "/api/v1/vendors/{$vendor->id}")->assertUnauthorized();
        $this->api('PUT', "/api/v1/vendors/{$vendor->id}", ['name' => 'Vendor Baru'])->assertUnauthorized();
        $this->api('PATCH', "/api/v1/vendors/{$vendor->id}", ['name' => 'Vendor Baru'])->assertUnauthorized();
        $this->api('DELETE', "/api/v1/vendors/{$vendor->id}")->assertUnauthorized();
    }

    public function test_vendor_seeder_is_idempotent_and_restores_soft_deleted_vendors(): void
    {
        $this->seed(VendorSeeder::class);
        $this->seed(VendorSeeder::class);

        $this->assertDatabaseCount('vendors', 5);

        $vendor = Vendor::where('name', 'PT Elektronik Nusantara')->firstOrFail();
        $vendor->delete();

        $this->seed(VendorSeeder::class);

        $this->assertNotSoftDeleted('vendors', ['id' => $vendor->id]);
        $this->assertDatabaseCount('vendors', 5);
    }
}
