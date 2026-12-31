<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\AnnouncementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AnnouncementTest extends TestCase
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

    private function createAnnouncement(
        User $creator,
        string $title = 'Pengumuman Kampus',
        string $content = 'Isi pengumuman kampus.',
        ?string $publishedAt = '2026-12-31 10:00:00',
    ): Announcement {
        return Announcement::create([
            'title' => $title,
            'content' => $content,
            'published_at' => $publishedAt,
            'created_by' => $creator->id,
        ]);
    }

    public function test_index_returns_paginated_announcements_with_creator_relation(): void
    {
        $creator = User::factory()->admin()->create();
        $token = $this->tokenFor($creator);

        foreach (range(1, 16) as $index) {
            $this->createAnnouncement($creator, 'Pengumuman '.$index, 'Isi pengumuman '.$index, null);
        }

        $this->api('GET', '/api/v1/announcements', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('data.0.created_by', $creator->id)
            ->assertJsonPath('data.0.creator.id', $creator->id)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'title',
                        'content',
                        'published_at',
                        'created_by',
                        'creator' => ['id', 'name', 'email', 'role', 'created_at'],
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_all_roles_can_view_announcements_with_creator_relation(): void
    {
        $creator = User::factory()->admin()->create();
        $announcement = $this->createAnnouncement($creator);

        $users = [
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        $expectedPublishedAt = Carbon::parse('2026-12-31 10:00:00')->toISOString();

        foreach ($users as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/announcements', token: $token)
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', $announcement->id)
                ->assertJsonPath('data.0.creator.id', $creator->id)
                ->assertJsonPath('data.0.creator.name', $creator->name);

            $this->api('GET', "/api/v1/announcements/{$announcement->id}", token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $announcement->id)
                ->assertJsonPath('data.title', 'Pengumuman Kampus')
                ->assertJsonPath('data.content', 'Isi pengumuman kampus.')
                ->assertJsonPath('data.published_at', $expectedPublishedAt)
                ->assertJsonPath('data.created_by', $creator->id)
                ->assertJsonPath('data.creator.id', $creator->id)
                ->assertJsonPath('data.creator.role', 'admin');
        }
    }

    public function test_petugas_can_create_announcement_and_created_by_follows_authenticated_user(): void
    {
        $petugas = User::factory()->petugas()->create();
        $otherUser = User::factory()->admin()->create();
        $token = $this->tokenFor($petugas);

        $this->api('POST', '/api/v1/announcements', [
            'title' => 'Pengumuman Baru',
            'content' => 'Isi pengumuman baru.',
            'published_at' => '2027-01-05 08:30:00',
            'created_by' => $otherUser->id,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.title', 'Pengumuman Baru')
            ->assertJsonPath('data.content', 'Isi pengumuman baru.')
            ->assertJsonPath('data.published_at', Carbon::parse('2027-01-05 08:30:00')->toISOString())
            ->assertJsonPath('data.created_by', $petugas->id)
            ->assertJsonPath('data.creator.id', $petugas->id)
            ->assertJsonPath('data.creator.role', 'petugas');

        $this->assertDatabaseHas('announcements', [
            'title' => 'Pengumuman Baru',
            'content' => 'Isi pengumuman baru.',
            'created_by' => $petugas->id,
        ]);
    }

    public function test_store_allows_null_published_at_and_validates_input(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/announcements', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);

        $this->api('POST', '/api/v1/announcements', [
            'title' => 'Pengumuman',
            'content' => 'Isi pengumuman.',
            'published_at' => 'bukan-tanggal',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['published_at']);

        $this->api('POST', '/api/v1/announcements', [
            'title' => 'Pengumuman Draf',
            'content' => 'Isi pengumuman draf.',
            'published_at' => null,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.published_at', null);
    }

    public function test_put_requires_complete_payload_and_updates_without_changing_creator(): void
    {
        $creator = User::factory()->admin()->create();
        $editor = User::factory()->petugas()->create();
        $token = $this->tokenFor($editor);
        $announcement = $this->createAnnouncement($creator);

        $this->api('PUT', "/api/v1/announcements/{$announcement->id}", [
            'title' => 'Judul Baru',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content', 'published_at']);

        $this->api('PUT', "/api/v1/announcements/{$announcement->id}", [
            'title' => 'Judul Baru',
            'content' => 'Isi baru.',
            'published_at' => '2027-01-10 09:00:00',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.title', 'Judul Baru')
            ->assertJsonPath('data.content', 'Isi baru.')
            ->assertJsonPath('data.published_at', Carbon::parse('2027-01-10 09:00:00')->toISOString())
            ->assertJsonPath('data.created_by', $creator->id)
            ->assertJsonPath('data.creator.id', $creator->id);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Judul Baru',
            'content' => 'Isi baru.',
            'created_by' => $creator->id,
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $creator = User::factory()->admin()->create();
        $otherUser = User::factory()->petugas()->create();
        $token = $this->tokenFor(User::factory()->admin()->create());
        $announcement = $this->createAnnouncement($creator);

        $this->api('PATCH', "/api/v1/announcements/{$announcement->id}", [
            'content' => 'Isi pengumuman terbaru.',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.title', 'Pengumuman Kampus')
            ->assertJsonPath('data.content', 'Isi pengumuman terbaru.')
            ->assertJsonPath('data.published_at', Carbon::parse('2026-12-31 10:00:00')->toISOString())
            ->assertJsonPath('data.created_by', $creator->id);

        $this->api('PATCH', "/api/v1/announcements/{$announcement->id}", [
            'title' => 'Judul Terbaru',
            'published_at' => null,
            'created_by' => $otherUser->id,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.title', 'Judul Terbaru')
            ->assertJsonPath('data.content', 'Isi pengumuman terbaru.')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.created_by', $creator->id)
            ->assertJsonPath('data.creator.id', $creator->id);
    }

    public function test_admin_can_soft_delete_announcement_and_it_is_hidden_from_reads(): void
    {
        $creator = User::factory()->admin()->create();
        $token = $this->tokenFor($creator);
        $announcement = $this->createAnnouncement($creator);

        $this->api('DELETE', "/api/v1/announcements/{$announcement->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);

        $this->api('GET', "/api/v1/announcements/{$announcement->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/announcements', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_mahasiswa_is_forbidden_from_managing_announcements_and_guest_is_unauthenticated(): void
    {
        $creator = User::factory()->admin()->create();
        $announcement = $this->createAnnouncement($creator);
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());

        $payload = [
            'title' => 'Judul',
            'content' => 'Isi',
            'published_at' => null,
        ];

        $this->api('GET', '/api/v1/announcements', token: $token)->assertOk();
        $this->api('GET', "/api/v1/announcements/{$announcement->id}", token: $token)->assertOk();
        $this->api('POST', '/api/v1/announcements', $payload, $token)->assertForbidden();
        $this->api('PUT', "/api/v1/announcements/{$announcement->id}", $payload, $token)->assertForbidden();
        $this->api('PATCH', "/api/v1/announcements/{$announcement->id}", ['title' => 'Judul'], $token)->assertForbidden();
        $this->api('DELETE', "/api/v1/announcements/{$announcement->id}", token: $token)->assertForbidden();

        $this->api('GET', '/api/v1/announcements')->assertUnauthorized();
        $this->api('POST', '/api/v1/announcements', $payload)->assertUnauthorized();
    }

    public function test_announcement_seeder_is_idempotent_and_restores_soft_deleted_announcements(): void
    {
        $this->seed(AnnouncementSeeder::class);
        $this->seed(AnnouncementSeeder::class);

        $this->assertDatabaseCount('announcements', 4);
        $this->assertDatabaseHas('users', ['email' => 'admin@kampus.ac.id']);

        $announcement = Announcement::where('title', 'Jadwal Peminjaman Aset Semester Ganjil')->firstOrFail();
        $announcement->delete();

        $this->seed(AnnouncementSeeder::class);

        $this->assertNotSoftDeleted('announcements', ['id' => $announcement->id]);
        $this->assertDatabaseCount('announcements', 4);
    }
}
