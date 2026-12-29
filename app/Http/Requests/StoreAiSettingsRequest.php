<?php

namespace App\Http\Requests;

use App\Models\AiSetting;
use Illuminate\Foundation\Http\FormRequest;

class StoreAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'base_url' => ['required', 'url:http,https', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'model' => ['nullable', 'string', 'max:160'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'is_enabled' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if (! filled($this->input('api_key')) && blank(AiSetting::query()->value('api_key'))) {
                    $validator->errors()->add('api_key', 'API key wajib diisi untuk penyimpanan pertama.');
                }
            },
        ];
    }
}
