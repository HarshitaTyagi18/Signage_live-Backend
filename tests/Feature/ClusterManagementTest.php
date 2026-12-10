<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\ScreenCluster;
use App\Services\InstagramVideoDownloader;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class ClusterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['signage.admin_password' => 'test-password']);
    }

    public function test_latest_cluster_or_individual_publication_is_shown_without_source_priority(): void
    {
        $cluster = ScreenCluster::factory()->create();
        $device = Device::factory()->create(['device_id' => 'SCREEN-CLUSTERED', 'activated' => true, 'token' => str_repeat('a', 48), 'content_url' => 'https://example.com/media/individual.mp4', 'content_type' => 'video', 'content_source' => 'video']);

        $this->withBasicAuth('admin', 'test-password')->postJson("/admin/api/clusters/{$cluster->id}/devices", ['device_ids' => [$device->device_id]])->assertOk();
        Carbon::setTestNow('2026-12-10 10:00:00');
        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/clusters/content', ['cluster_ids' => [$cluster->id], 'content_url' => 'https://example.com/media/cluster.mp4'])->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$device->token])->assertOk()->assertJsonPath('content_url', 'https://example.com/media/cluster.mp4');

        Carbon::setTestNow('2026-12-10 10:01:00');
        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/content', ['device_ids' => [$device->device_id], 'content_url' => 'https://example.com/media/individual-latest.mp4'])->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$device->token])->assertOk()->assertJsonPath('content_url', 'https://example.com/media/individual-latest.mp4');

        Carbon::setTestNow('2026-12-10 10:02:00');
        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/clusters/content', ['cluster_ids' => [$cluster->id], 'content_url' => 'https://example.com/media/cluster-latest.mp4'])->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$device->token])->assertOk()->assertJsonPath('content_url', 'https://example.com/media/cluster-latest.mp4');

        Carbon::setTestNow();
    }

    public function test_assignment_requires_explicit_move_when_a_screen_belongs_to_another_cluster(): void
    {
        $first = ScreenCluster::factory()->create();
        $second = ScreenCluster::factory()->create();
        $device = Device::factory()->create(['activated' => true, 'screen_cluster_id' => $first->id]);

        $this->withBasicAuth('admin', 'test-password')->postJson("/admin/api/clusters/{$second->id}/devices", ['device_ids' => [$device->device_id]])->assertConflict();
        $this->withBasicAuth('admin', 'test-password')->postJson("/admin/api/clusters/{$second->id}/devices", ['device_ids' => [$device->device_id], 'move' => true])->assertOk();
        $this->assertDatabaseHas('devices', ['device_id' => $device->device_id, 'screen_cluster_id' => $second->id]);
    }

    public function test_activation_can_optionally_assign_a_cluster_and_inherit_its_published_content(): void
    {
        $cluster = ScreenCluster::factory()->create();
        $this->mock(InstagramVideoDownloader::class, fn (MockInterface $mock) => $mock->shouldReceive('download')->once()->andReturn('/storage/media/cluster.mp4'));
        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/clusters/content', ['cluster_ids' => [$cluster->id], 'content_url' => 'https://www.youtube.com/watch?v=cluster'])->assertOk();

        $registration = $this->postJson('/api/device/register', ['device_id' => 'SCREEN-NEW']);
        $activation = $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/activate', ['code' => $registration->json('code'), 'cluster_id' => $cluster->id]);
        $activation->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$activation->json('token')])->assertOk()->assertJsonPath('content_url', '/storage/media/cluster.mp4');
    }

    public function test_clear_and_inactive_cluster_content_behave_as_distinct_states(): void
    {
        $cluster = ScreenCluster::factory()->create();
        $device = Device::factory()->create(['activated' => true, 'token' => str_repeat('c', 48), 'screen_cluster_id' => $cluster->id, 'content_url' => 'https://example.com/media/individual.mp4', 'content_type' => 'video']);

        $this->withBasicAuth('admin', 'test-password')->postJson('/admin/api/clusters/content/clear', ['cluster_ids' => [$cluster->id]])->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$device->token])->assertOk()->assertJsonPath('content_url', null);
        $this->withBasicAuth('admin', 'test-password')->putJson("/admin/api/clusters/{$cluster->id}", ['name' => $cluster->name, 'active' => false])->assertOk();
        $this->getJson('/api/device/content', ['Authorization' => 'Bearer '.$device->token])->assertOk()->assertJsonPath('content_url', 'https://example.com/media/individual.mp4');
    }

    public function test_populated_cluster_cannot_be_deleted(): void
    {
        $cluster = ScreenCluster::factory()->create();
        Device::factory()->create(['screen_cluster_id' => $cluster->id]);

        $this->withBasicAuth('admin', 'test-password')->deleteJson("/admin/api/clusters/{$cluster->id}")->assertConflict();
    }
}
