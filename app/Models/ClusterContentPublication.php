<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClusterContentPublication extends Model
{
    protected $fillable = ['screen_cluster_id', 'action', 'content_url', 'content_type', 'content_source', 'content_version', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function screenCluster(): BelongsTo
    {
        return $this->belongsTo(ScreenCluster::class);
    }
}
