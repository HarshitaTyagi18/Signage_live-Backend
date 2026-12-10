<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivateDeviceRequest;
use App\Http\Requests\DeactivateDeviceRequest;
use App\Http\Requests\PublishContentRequest;
use App\Models\Device;
use App\Services\ContentUrlPreparer;
use App\Services\DeviceActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDeviceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Device::query()->orderBy('activated')->orderByDesc('updated_at')->orderByDesc('id')->get()->map(fn (Device $device): array => $this->devicePayload($device)));
    }

    public function activate(ActivateDeviceRequest $request, DeviceActivationService $activation): JsonResponse
    {
        $data = $request->validated();
        $alreadyActivated = false;
        $device = DB::transaction(function () use ($data, $activation, &$alreadyActivated): ?Device {
            $query = Device::query()->lockForUpdate();
            $device = isset($data['code']) ? $query->where('code', trim($data['code']))->first() : $query->where('device_id', trim($data['device_id']))->first();
            if ($device === null) {
                return $device;
            }
            if ($device->activated) {
                $alreadyActivated = true;

                return $device;
            }
            if ($device->code_expires_at?->isPast()) {
                return $device;
            }

            if (isset($data['cluster_id'])) {
                $device->forceFill(['screen_cluster_id' => $data['cluster_id'], 'cluster_assigned_at' => now()]);
            }

            return $activation->activate($device);
        });
        if ($device === null) {
            return response()->json(['error' => 'Activation code or device was not found'], 404);
        }
        if ($alreadyActivated) {
            return response()->json(['success' => true, 'already_activated' => true, 'device_id' => $device->device_id, 'token' => $device->token, 'message' => 'This screen is already activated.']);
        }
        if ($device->code_expires_at?->isPast()) {
            return response()->json(['error' => "The code {$device->code} has expired. Please check screen for new code."], 400);
        }

        return response()->json(['success' => true, 'device_id' => $device->device_id, 'code' => $device->code, 'token' => $device->token, 'message' => 'Screen activated successfully! You can now publish content.']);
    }

    public function publish(PublishContentRequest $request, ContentUrlPreparer $contentUrlPreparer): JsonResponse
    {
        $data = $request->validated();
        $deviceIds = collect($data['device_ids'] ?? [$data['device_id']])->map(fn (string $deviceId): string => trim($deviceId));
        $devices = Device::query()
            ->whereIn('device_id', $deviceIds)
            ->where('activated', true)
            ->get()
            ->keyBy('device_id');

        if ($devices->count() !== $deviceIds->count()) {
            return response()->json(['error' => 'One or more selected screens are not activated. Please activate them first.'], 404);
        }
        $content = $contentUrlPreparer->prepare($data['content_url']);
        if ($content === null) {
            return response()->json(['error' => 'Only YouTube, Facebook, Instagram and Video links are supported'], 400);
        }
        $url = $content['url'];
        $type = $content['type'];
        $source = $content['source'];
        $contentUpdatedAt = now();
        $devices->each(fn (Device $device): bool => $device->forceFill([
            'content_url' => $url,
            'content_type' => $type,
            'content_source' => $source,
            'content_updated_at' => $contentUpdatedAt,
        ])->save());

        return response()->json([
            'success' => true,
            'device_id' => $deviceIds->first(),
            'device_ids' => $deviceIds->values(),
            'content_url' => $url,
            'content_type' => $type,
            'content_source' => $source,
            'message' => "Content published successfully to {$devices->count()} screen(s)",
        ]);
    }

    public function deactivate(DeactivateDeviceRequest $request): JsonResponse
    {
        $device = Device::where('device_id', trim($request->validated('device_id')))->first();
        if ($device === null) {
            return response()->json(['error' => 'Device not found'], 404);
        }
        $device->forceFill(['activated' => false, 'token' => null, 'code' => null, 'code_expires_at' => null])->save();

        return response()->json(['success' => true, 'message' => 'Device deactivated. Screen will return to code screen on next refresh.']);
    }

    private function devicePayload(Device $device): array
    {
        return ['id' => $device->id, 'device_id' => $device->device_id, 'code' => $device->code, 'code_expires_at' => $this->dateTime($device->code_expires_at), 'is_expired' => $device->code_expires_at?->isPast() ?? false, 'activated' => $device->activated, 'content_url' => $device->content_url, 'content_type' => $device->content_type, 'content_source' => $device->content_source, 'content_updated_at' => $this->dateTime($device->content_updated_at), 'last_seen_at' => $this->dateTime($device->last_seen_at), 'seconds_since_seen' => $device->last_seen_at?->diffInSeconds(now()), 'created_at' => $this->dateTime($device->created_at), 'updated_at' => $this->dateTime($device->updated_at)];
    }

    private function dateTime(?\DateTimeInterface $date): ?string
    {
        return $date?->format('Y-m-d H:i:s');
    }
}
