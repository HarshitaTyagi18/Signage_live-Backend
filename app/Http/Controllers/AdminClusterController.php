<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignClusterDevicesRequest;
use App\Http\Requests\ClearClusterContentRequest;
use App\Http\Requests\PublishClusterContentRequest;
use App\Http\Requests\StoreScreenClusterRequest;
use App\Http\Requests\UpdateScreenClusterRequest;
use App\Models\Device;
use App\Models\ScreenCluster;
use App\Services\ClusterContentPublisher;
use App\Services\ContentUrlPreparer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminClusterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clusters = ScreenCluster::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.trim((string) $request->input('search')).'%'))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->withCount(['devices', 'devices as activated_devices_count' => fn ($query) => $query->where('activated', true)])
            ->orderBy('name')
            ->paginate(min(100, max(1, $request->integer('per_page', 25))));

        return response()->json($clusters);
    }

    public function store(StoreScreenClusterRequest $request): JsonResponse
    {
        $cluster = ScreenCluster::create($request->safe()->only(['name', 'location', 'description', 'active']));

        return response()->json($this->clusterPayload($cluster), 201);
    }

    public function show(ScreenCluster $cluster, Request $request): JsonResponse
    {
        $devices = $cluster->devices()
            ->when($request->filled('search'), fn ($query) => $query->where('device_id', 'like', '%'.trim((string) $request->input('search')).'%'))
            ->orderBy('device_id')
            ->paginate(min(100, max(1, $request->integer('per_page', 25))), ['id', 'device_id', 'activated', 'last_seen_at', 'screen_cluster_id']);

        return response()->json([
            'cluster' => $this->clusterPayload($cluster->loadCount(['devices', 'devices as activated_devices_count' => fn ($query) => $query->where('activated', true)])),
            'devices' => $devices,
            'publications' => $cluster->contentPublications()->paginate(20),
        ]);
    }

    public function update(UpdateScreenClusterRequest $request, ScreenCluster $cluster): JsonResponse
    {
        $cluster->update($request->safe()->only(['name', 'location', 'description', 'active']));

        return response()->json($this->clusterPayload($cluster->fresh()));
    }

    public function destroy(ScreenCluster $cluster): JsonResponse
    {
        if ($cluster->devices()->exists()) {
            return response()->json(['error' => 'A cluster with assigned screens cannot be deleted.'], 409);
        }

        $cluster->delete();

        return response()->json(['success' => true, 'message' => 'Cluster deleted.']);
    }

    public function assign(AssignClusterDevicesRequest $request, ScreenCluster $cluster): JsonResponse
    {
        $deviceIds = collect($request->validated('device_ids'))->map(fn (string $deviceId): string => trim($deviceId))->values()->all();
        $move = $request->boolean('move');

        $result = DB::transaction(function () use ($cluster, $deviceIds, $move): array {
            $lockedCluster = ScreenCluster::query()->lockForUpdate()->findOrFail($cluster->id);
            $devices = Device::query()->whereIn('device_id', $deviceIds)->lockForUpdate()->get()->keyBy('device_id');
            if ($devices->count() !== count($deviceIds) || $devices->contains(fn (Device $device): bool => ! $device->activated)) {
                abort(422, 'Every selected screen must exist and be activated.');
            }

            $conflicts = $devices->filter(fn (Device $device): bool => $device->screen_cluster_id !== null && $device->screen_cluster_id !== $lockedCluster->id);
            if ($conflicts->isNotEmpty() && ! $move) {
                return ['conflicts' => $conflicts->map(fn (Device $device): string => $device->device_id)->values()];
            }

            Device::query()->whereIn('id', $devices->pluck('id'))->update(['screen_cluster_id' => $lockedCluster->id, 'cluster_assigned_at' => now(), 'updated_at' => now()]);

            return ['assigned' => $devices->count()];
        });

        if (isset($result['conflicts'])) {
            return response()->json(['error' => 'Some selected screens belong to another cluster. Submit again with move=true to relocate them.', 'device_ids' => $result['conflicts']], 409);
        }

        return response()->json(['success' => true, 'assigned' => $result['assigned'], 'message' => 'Screens assigned to cluster.']);
    }

    public function remove(AssignClusterDevicesRequest $request, ScreenCluster $cluster): JsonResponse
    {
        $deviceIds = collect($request->validated('device_ids'))->map(fn (string $deviceId): string => trim($deviceId))->values()->all();
        $removed = Device::query()->where('screen_cluster_id', $cluster->id)->whereIn('device_id', $deviceIds)->update(['screen_cluster_id' => null, 'cluster_assigned_at' => null, 'updated_at' => now()]);

        if ($removed !== count($deviceIds)) {
            return response()->json(['error' => 'One or more selected screens are not assigned to this cluster.'], 422);
        }

        return response()->json(['success' => true, 'removed' => $removed, 'message' => 'Screens removed from cluster.']);
    }

    public function publish(PublishClusterContentRequest $request, ContentUrlPreparer $contentUrlPreparer, ClusterContentPublisher $publisher): JsonResponse
    {
        $content = $contentUrlPreparer->prepare($request->validated('content_url'));
        if ($content === null) {
            return response()->json(['error' => 'Only YouTube, Facebook, Instagram and Video links are supported'], 400);
        }

        $clusters = $publisher->publish($request->validated('cluster_ids'), $content);

        return response()->json(['success' => true, 'cluster_ids' => $clusters->pluck('id')->values(), 'content_url' => $content['url'], 'content_type' => $content['type'], 'content_source' => $content['source'], 'message' => 'Content published to '.$clusters->count().' cluster(s).']);
    }

    public function clear(ClearClusterContentRequest $request, ClusterContentPublisher $publisher): JsonResponse
    {
        $clusters = $publisher->clear($request->validated('cluster_ids'));

        return response()->json(['success' => true, 'cluster_ids' => $clusters->pluck('id')->values(), 'message' => 'Cluster content cleared.']);
    }

    private function clusterPayload(ScreenCluster $cluster): array
    {
        return ['id' => $cluster->id, 'name' => $cluster->name, 'location' => $cluster->location, 'description' => $cluster->description, 'active' => $cluster->active, 'content_url' => $cluster->content_url, 'content_type' => $cluster->content_type, 'content_source' => $cluster->content_source, 'content_state' => $cluster->content_state, 'content_version' => $cluster->content_version, 'content_updated_at' => $cluster->content_updated_at?->format('Y-m-d H:i:s'), 'devices_count' => $cluster->devices_count, 'activated_devices_count' => $cluster->activated_devices_count, 'created_at' => $cluster->created_at?->format('Y-m-d H:i:s'), 'updated_at' => $cluster->updated_at?->format('Y-m-d H:i:s')];
    }
}
