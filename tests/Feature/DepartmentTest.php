<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DepartmentTest extends TestCase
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

    private function createDepartment(
        string $name = 'Fakultas Teknik',
        string $code = 'FT',
        ?string $description = 'Unit pengelola aset.',
    ): Department {
        return Department::create([
            'name' => $name,
            'code' => $code,
            'description' => $description,
        ]);
    }

    public function test_index_returns_paginated_departments(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            Department::create([
                'name' => 'Departemen '.$index,
                'code' => 'D'.$index,
                'description' => 'Deskripsi departemen '.$index,
            ]);
        }

        $this->api('GET', '/api/v1/departments', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'name', 'code', 'description', 'created_at', 'updated_at'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_show_returns_a_single_department(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $department = $this->createDepartment();

        $this->api('GET', "/api/v1/departments/{$department->id}", token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $department->id)
            ->assertJsonPath('data.name', 'Fakultas Teknik')
            ->assertJsonPath('data.code', 'FT')
            ->assertJsonPath('data.description', 'Unit pengelola aset.');
    }

    public function test_petugas_can_create_department_with_201_status(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());

        $this->api('POST', '/api/v1/departments', [
            'name' => 'Fakultas Kedokteran',
            'code' => 'FK',
            'description' => 'Unit pengelola aset Fakultas Kedokteran.',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Fakultas Kedokteran')
            ->assertJsonPath('data.code', 'FK')
            ->assertJsonPath('data.description', 'Unit pengelola aset Fakultas Kedokteran.');

        $this->assertDatabaseHas('departments', [
            'name' => 'Fakultas Kedokteran',
            'code' => 'FK',
            'description' => 'Unit pengelola aset Fakultas Kedokteran.',
        ]);
    }

    public function test_store_validation_rejects_missing_or_duplicate_name_and_code(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $this->createDepartment();

        $this->api('POST', '/api/v1/departments', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);

        $this->api('POST', '/api/v1/departments', [
            'name' => 'Fakultas Teknik',
            'code' => 'XX',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->api('POST', '/api/v1/departments', [
            'name' => 'Fakultas Baru',
            'code' => 'FT',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->api('POST', '/api/v1/departments', [
            'name' => 'Fakultas Baru',
            'code' => 'FB',
            'description' => null,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.description', null);
    }

    public function test_put_requires_complete_payload_and_replaces_department(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $department = $this->createDepartment();

        $this->api('PUT', "/api/v1/departments/{$department->id}", [
            'name' => 'Fakultas Teknik Elektro',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'description']);

        $this->api('PUT', "/api/v1/departments/{$department->id}", [
            'name' => 'Fakultas Teknik Elektro',
            'code' => 'FT',
            'description' => 'Deskripsi baru.',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Fakultas Teknik Elektro')
            ->assertJsonPath('data.code', 'FT')
            ->assertJsonPath('data.description', 'Deskripsi baru.');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Fakultas Teknik Elektro',
            'code' => 'FT',
            'description' => 'Deskripsi baru.',
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $department = $this->createDepartment();

        $this->api('PATCH', "/api/v1/departments/{$department->id}", [
            'description' => 'Deskripsi baru.',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Fakultas Teknik')
            ->assertJsonPath('data.code', 'FT')
            ->assertJsonPath('data.description', 'Deskripsi baru.');

        $this->api('PATCH', "/api/v1/departments/{$department->id}", [
            'code' => 'FTI',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Fakultas Teknik')
            ->assertJsonPath('data.code', 'FTI')
            ->assertJsonPath('data.description', 'Deskripsi baru.');

        $this->api('PATCH', "/api/v1/departments/{$department->id}", [
            'description' => null,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.code', 'FTI');
    }

    public function test_update_rejects_duplicate_name_and_code_from_another_department(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $department = $this->createDepartment();
        $this->createDepartment('Fakultas Ekonomi dan Bisnis', 'FEB', 'Deskripsi lain.');

        $this->api('PATCH', "/api/v1/departments/{$department->id}", [
            'name' => 'Fakultas Ekonomi dan Bisnis',
            'code' => 'FEB',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_destroy_soft_deletes_department_and_hides_it_from_reads(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $department = $this->createDepartment();

        $this->api('DELETE', "/api/v1/departments/{$department->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('departments', ['id' => $department->id]);

        $this->api('GET', "/api/v1/departments/{$department->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/departments', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_mahasiswa_is_forbidden_and_guest_is_unauthenticated(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());
        $department = $this->createDepartment();

        $this->api('GET', '/api/v1/departments', token: $token)->assertForbidden();
        $this->api('GET', "/api/v1/departments/{$department->id}", token: $token)->assertForbidden();
        $this->api('POST', '/api/v1/departments', [
            'name' => 'Fakultas Baru',
            'code' => 'FB',
        ], $token)->assertForbidden();
        $this->api('PUT', "/api/v1/departments/{$department->id}", [
            'name' => 'Fakultas Baru',
            'code' => 'FB',
            'description' => 'Deskripsi',
        ], $token)->assertForbidden();
        $this->api('PATCH', "/api/v1/departments/{$department->id}", [
            'name' => 'Fakultas Baru',
        ], $token)->assertForbidden();
        $this->api('DELETE', "/api/v1/departments/{$department->id}", token: $token)->assertForbidden();

        $this->api('GET', '/api/v1/departments')->assertUnauthorized();
    }

    public function test_department_seeder_is_idempotent_and_restores_soft_deleted_departments(): void
    {
        $this->seed(DepartmentSeeder::class);
        $this->seed(DepartmentSeeder::class);

        $this->assertDatabaseCount('departments', 6);

        $department = Department::where('code', 'FT')->firstOrFail();
        $department->delete();

        $this->seed(DepartmentSeeder::class);

        $this->assertNotSoftDeleted('departments', ['id' => $department->id]);
        $this->assertDatabaseCount('departments', 6);
    }
}
