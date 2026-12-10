<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Str;

class DeviceActivationService
{
    public function expirySeconds(): int
    {
        return (int) config('signage.code_expiry_minutes') * 60;
    }

    public function assignActivationCode(Device $device): Device
    {
        $device->forceFill([
            'code' => (string) random_int(100000, 999999),
            'code_expires_at' => now()->addSeconds($this->expirySeconds()),
        ])->save();

        return $device->refresh();
    }

    public function activate(Device $device): Device
    {
        $device->forceFill(['activated' => true, 'token' => Str::random(48)])->save();

        return $device->refresh();
    }
}
