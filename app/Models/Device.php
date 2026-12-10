<?php

namespace App\Models;

use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    protected $fillable = ['device_id', 'code', 'code_expires_at', 'activated', 'token', 'content_url', 'content_type', 'content_source', 'content_updated_at', 'last_seen_at', 'screen_cluster_id', 'cluster_assigned_at'];

    protected function casts(): array
    {
        return ['activated' => 'boolean', 'code_expires_at' => 'datetime', 'content_updated_at' => 'datetime', 'last_seen_at' => 'datetime', 'cluster_assigned_at' => 'datetime'];
    }

    public function screenCluster(): BelongsTo
    {
        return $this->belongsTo(ScreenCluster::class);
    }

    public function scopePendingExpired(Builder $query): Builder
    {
        return $query->where('activated', false)->where('code_expires_at', '<', now());
    }
}
