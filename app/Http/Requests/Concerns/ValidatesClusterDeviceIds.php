<?php

namespace App\Http\Requests\Concerns;

trait ValidatesClusterDeviceIds
{
    /** @return array<string, array<int, string>> */
    protected function deviceIdRules(): array
    {
        return [
            'device_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'device_ids.*' => ['required', 'string', 'distinct', 'max:128', 'regex:/\\S/'],
        ];
    }
}
