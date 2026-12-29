<?php

namespace App\Http\Requests;

use App\Enums\ModuleAccess;
use App\Models\UserLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canWrite('users');
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('user_levels', 'name')->ignore($this->targetLevel()?->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::enum(ModuleAccess::class)],
        ];
    }

    /**
     * Tolak kunci modul yang tidak terdaftar di config/modules.php.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                $unknown = array_diff(
                    array_keys((array) $this->input('permissions', [])),
                    array_keys(config('modules', [])),
                );

                if ($unknown !== []) {
                    $validator->errors()->add('permissions', 'Modul tidak dikenali: '.implode(', ', $unknown).'.');
                }
            },
        ];
    }

    private function targetLevel(): ?UserLevel
    {
        $level = $this->route('level');

        return $level instanceof UserLevel ? $level : null;
    }
}
