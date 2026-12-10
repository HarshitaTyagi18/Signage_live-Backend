<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Services\InstagramVideoDownloader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_can_register_activate_and_fetch_content(): void
    {
        config(['signage.admin_password' => 'test-password']);

        $registration = $this->postJson('/api/device/register', ['device_id' => 'SCREEN-01']);
        $registration->assertOk()->assertJsonPath('activated', false)->assertJsonPath('device_id', 'SCREEN-01');

        $token = $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/activate', ['code' => $registration->json('code')]);
        $token->assertOk()->assertJsonPath('success', true);

        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/content', [
            'device_id' => 'SCREEN-01',
            'content_url' => 'https://www.youtube.com/watch?v=abc123',
        ])->assertOk()->assertJsonPath('content_type', 'youtube');

        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$token->json('token')])
            ->assertOk()
            ->assertJsonPath('device_id', 'SCREEN-01')
            ->assertJsonPath('content_type', 'youtube');
    }

    public function test_device_content_rejects_missing_or_invalid_token(): void
    {
        $this->getJson('/api/device/content')->assertUnauthorized()->assertJsonPath('error', 'Bearer token is required');
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
    }

    public function test_content_can_be_published_to_multiple_activated_screens(): void
    {
        config(['signage.admin_password' => 'test-password']);
        Device::factory()->create(['device_id' => 'SCREEN-ONE', 'activated' => true, 'token' => str_repeat('a', 48)]);
        Device::factory()->create(['device_id' => 'SCREEN-TWO', 'activated' => true, 'token' => str_repeat('b', 48)]);

        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/content', [
            'device_ids' => ['SCREEN-ONE', 'SCREEN-TWO'],
            'content_url' => 'https://example.com/media/announcement.mp4',
        ])->assertOk()
            ->assertJsonPath('device_ids', ['SCREEN-ONE', 'SCREEN-TWO'])
            ->assertJsonPath('content_type', 'video');

        $this->assertDatabaseHas('devices', ['device_id' => 'SCREEN-ONE', 'content_url' => 'https://example.com/media/announcement.mp4']);
        $this->assertDatabaseHas('devices', ['device_id' => 'SCREEN-TWO', 'content_url' => 'https://example.com/media/announcement.mp4']);
    }

    public function test_content_is_not_published_when_one_selected_screen_is_not_activated(): void
    {
        config(['signage.admin_password' => 'test-password']);
        Device::factory()->create(['device_id' => 'SCREEN-ACTIVE', 'activated' => true, 'token' => str_repeat('a', 48)]);
        Device::factory()->create(['device_id' => 'SCREEN-PENDING', 'activated' => false]);

        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/content', [
            'device_ids' => ['SCREEN-ACTIVE', 'SCREEN-PENDING'],
            'content_url' => 'https://example.com/media/announcement.mp4',
        ])->assertNotFound()
            ->assertJsonPath('error', 'One or more selected screens are not activated. Please activate them first.');

        $this->assertDatabaseHas('devices', ['device_id' => 'SCREEN-ACTIVE', 'content_url' => null]);
    }

    public function test_admin_routes_require_basic_authentication(): void
    {
        config(['signage.admin_password' => 'test-password']);

        $this->getJson('/admin/api/devices')->assertUnauthorized();
        $this->withBasicAuth('admin', 'wrong-password')->getJson('/admin/api/devices')->assertUnauthorized();
    }

    public function test_instagram_reel_is_downloaded_and_published_as_a_local_video(): void
    {
        config(['signage.admin_password' => 'test-password']);
        Device::factory()->create(['device_id' => 'SCREEN-IG', 'activated' => true, 'token' => str_repeat('a', 48)]);
        $this->mock(InstagramVideoDownloader::class, function (MockInterface $mock): void {
            $mock->shouldReceive('download')
                ->once()
                ->with('https://www.instagram.com/reel/example/')
                ->andReturn('/storage/media/instagram-example.mp4');
        });

        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/content', [
            'device_id' => 'SCREEN-IG',
            'content_url' => 'https://www.instagram.com/reel/example/',
        ])->assertOk()->assertJsonPath('content_type', 'video')->assertJsonPath('content_source', 'instagram')->assertJsonPath('content_url', '/storage/media/instagram-example.mp4');
    }
}
