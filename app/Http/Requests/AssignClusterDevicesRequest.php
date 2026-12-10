<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesClusterDeviceIds;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignClusterDevicesRequest extends FormRequest
{
    use ValidatesClusterDeviceIds;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->deviceIdRules() + ['move' => ['nullable', 'boolean']];
    }
}
