<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PublishContentRequest extends FormRequest
{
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
        return [
            'device_id' => ['nullable', 'required_without:device_ids', 'string', 'max:128', 'regex:/\\S/'],
            'device_ids' => ['nullable', 'required_without:device_id', 'array', 'min:1'],
            'device_ids.*' => ['required', 'string', 'distinct', 'max:128', 'regex:/\\S/'],
            'content_url' => ['required', 'url:http,https', 'max:2048'],
        ];
    }
}
