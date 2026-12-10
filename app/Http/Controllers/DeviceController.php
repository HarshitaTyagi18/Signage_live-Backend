<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeviceStatusRequest;
use App\Http\Requests\RegisterDeviceRequest;
use App\Models\Device;
use App\Services\DeviceActivationService;
use App\Services\EffectiveDeviceContentResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private readonly EffectiveDeviceContentResolver $contentResolver) {}

    public function register(RegisterDeviceRequest $request, DeviceActivationService $activation): JsonResponse
    {
        $device = Device::firstOrCreate(['device_id' => trim($request->validated('device_id'))]);
        if ($device->activated) {
            return response()->json($this->activatedPayload($device, 'Device is activated'));
        }
        if ($device->code !== null && $device->code_expires_at?->isFuture()) {
            return response()->json(['success' => true, 'activated' => false, 'device_id' => $device->device_id, 'code' => $device->code, 'expires_in' => max(1, now()->diffInSeconds($device->code_expires_at, false)), 'message' => 'Waiting for admin activation']);
        }
        $new = $device->wasRecentlyCreated;
        $device = $activation->assignActivationCode($device);

        return response()->json(['success' => true, 'activated' => false, 'device_id' => $device->device_id, 'code' => $device->code, 'expires_in' => $activation->expirySeconds(), 'message' => $new ? 'Device registered' : 'New activation code generated']);
    }

    public function status(DeviceStatusRequest $request): JsonResponse
    {
        $device = Device::where('device_id', trim($request->validated('device_id')))->first();
        if ($device === null) {
            return response()->json(['activated' => false, 'registered' => false, 'message' => 'Device not found. Please register.']);
        }
        if ($device->activated) {
            return response()->json($this->activatedPayload($device, 'Device is activated') + ['registered' => true]);
        }
        if ($device->code_expires_at === null || $device->code_expires_at->isPast()) {
            return response()->json(['activated' => false, 'registered' => true, 'expired' => true, 'device_id' => $device->device_id, 'code' => null, 'message' => 'Activation code expired. Please register again.']);
        }

        return response()->json(['activated' => false, 'registered' => true, 'expired' => false, 'device_id' => $device->device_id, 'code' => $device->code, 'message' => 'Waiting for admin activation']);
    }

    public function content(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return response()->json(['error' => 'Bearer token is required'], 401);
        }
        $device = Device::where('token', $token)->where('activated', true)->first();
        if ($device === null) {
            return response()->json(['error' => 'Invalid or deactivated device token'], 401);
        }
        $device->forceFill(['last_seen_at' => now()])->save();

        return response()->json(['success' => true, 'device_id' => $device->device_id] + $this->contentResolver->for($device));
    }

    private function activatedPayload(Device $device, string $message): array
    {
        $content = $this->contentResolver->for($device);

        return ['success' => true, 'activated' => true, 'device_id' => $device->device_id, 'token' => $device->token, 'content_url' => $content['content_url'], 'content_type' => $content['content_type'] ?? 'youtube', 'content_source' => $content['content_source'], 'content_updated_at' => $content['updated_at'], 'message' => $message];
    }
}
