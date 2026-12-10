<?php

namespace App\Services;

use App\Models\ClusterContentPublication;
use App\Models\ScreenCluster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClusterContentPublisher
{
    /**
     * @param  array<int, int>  $clusterIds
     * @param  array{url: string, type: string, source: string}  $content
     * @return Collection<int, ScreenCluster>
     */
    public function publish(array $clusterIds, array $content): Collection
    {
        return $this->update($clusterIds, 'published', $content);
    }

    /**
     * @param  array<int, int>  $clusterIds
     * @return Collection<int, ScreenCluster>
     */
    public function clear(array $clusterIds): Collection
    {
        return $this->update($clusterIds, 'cleared', null);
    }

    /**
     * @param  array<int, int>  $clusterIds
     * @param  array{url: string, type: string, source: string}|null  $content
     * @return Collection<int, ScreenCluster>
     */
    private function update(array $clusterIds, string $state, ?array $content): Collection
    {
        return DB::transaction(function () use ($clusterIds, $state, $content): Collection {
            $clusters = ScreenCluster::query()->whereIn('id', $clusterIds)->lockForUpdate()->get()->keyBy('id');
            if ($clusters->count() !== count($clusterIds)) {
                abort(404, 'One or more clusters were not found.');
            }

            $publishedAt = now();
            foreach ($clusterIds as $clusterId) {
                $cluster = $clusters->get($clusterId);
                $version = $cluster->content_version + 1;
                $cluster->forceFill([
                    'content_url' => $content['url'] ?? null,
                    'content_type' => $content['type'] ?? null,
                    'content_source' => $content['source'] ?? null,
                    'content_state' => $state,
                    'content_version' => $version,
                    'content_updated_at' => $publishedAt,
                ])->save();

                ClusterContentPublication::create([
                    'screen_cluster_id' => $cluster->id,
                    'action' => $state === 'published' ? 'publish' : 'clear',
                    'content_url' => $content['url'] ?? null,
                    'content_type' => $content['type'] ?? null,
                    'content_source' => $content['source'] ?? null,
                    'content_version' => $version,
                    'published_at' => $publishedAt,
                ]);
            }

            return $clusters->values();
        });
    }
}
