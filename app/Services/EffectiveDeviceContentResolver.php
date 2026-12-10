<?php

namespace App\Services;

use App\Models\Device;
use Carbon\CarbonInterface;

class EffectiveDeviceContentResolver
{
    /**
     * @return array{content_url: ?string, content_type: ?string, content_source: ?string, updated_at: ?string}
     */
    public function for(Device $device): array
    {
        $cluster = $device->relationLoaded('screenCluster')
            ? $device->screenCluster
            : $device->screenCluster()->first();

        if ($cluster !== null && $cluster->active && $this->isAtLeastAsRecent($cluster->content_updated_at, $device->content_updated_at)) {
            if ($cluster->content_state === 'published') {
                return $this->payload($cluster->content_url, $cluster->content_type, $cluster->content_source, $cluster->content_updated_at);
            }

            if ($cluster->content_state === 'cleared') {
                return $this->payload(null, null, null, $cluster->content_updated_at);
            }
        }

        return $this->payload(
            $device->content_url,
            $device->content_type ?? ($device->content_url !== null ? 'youtube' : null),
            $device->content_source,
            $device->content_updated_at,
        );
    }

    private function isAtLeastAsRecent(?CarbonInterface $candidate, ?CarbonInterface $current): bool
    {
        return $candidate !== null && ($current === null || $candidate->greaterThanOrEqualTo($current));
    }

    private function payload(?string $url, ?string $type, ?string $source, ?CarbonInterface $updatedAt): array
    {
        return [
            'content_url' => $url,
            'content_type' => $type,
            'content_source' => $source,
            'updated_at' => $updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}
