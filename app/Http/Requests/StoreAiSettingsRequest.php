<?php

namespace App\Http\Requests;

use App\Models\AiSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('ai_settings', 'name')->ignore($this->targetProfile()?->getKey()),
            ],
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
                $profile = $this->targetProfile();
                if ($profile === null && ! filled($this->input('api_key'))) {
                    $validator->errors()->add('api_key', 'API key wajib diisi untuk penyimpanan pertama.');

                    return;
                }

                if ($profile !== null && ! $profile->hasKey() && ! filled($this->input('api_key'))) {
                    $validator->errors()->add('api_key', 'API key wajib diisi untuk profil ini.');
                }
            },
        ];
    }

    /** Profil yang sedang diedit, atau null saat membuat profil baru. */
    public function targetProfile(): ?AiSetting
    {
        $profile = $this->route('profile');

        return $profile instanceof AiSetting ? $profile : null;
    }
}

