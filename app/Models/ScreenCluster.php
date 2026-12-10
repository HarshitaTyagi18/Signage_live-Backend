<?php

namespace App\Models;

use Database\Factories\ScreenClusterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreenCluster extends Model
{
    /** @use HasFactory<ScreenClusterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'location', 'description', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'content_updated_at' => 'datetime'];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function contentPublications(): HasMany
    {
        return $this->hasMany(ClusterContentPublication::class)->latest('published_at');
    }
}
