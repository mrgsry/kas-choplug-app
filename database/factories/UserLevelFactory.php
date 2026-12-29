<?php

namespace Database\Factories;

use App\Enums\ModuleAccess;
use App\Models\UserLevel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserLevel>
 */
class UserLevelFactory extends Factory
{
    protected $model = UserLevel::class;

    public function definition(): array
    {
        $name = 'Level '.fake()->unique()->numberBetween(100, 99999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(6),
        ];
    }

    /**
     * Tetapkan matriks akses, contoh: ['members' => 'read', 'payments' => 'write'].
     * Modul yang tidak disebut otomatis tanpa akses.
     *
     * @param  array<string, string>  $permissions
     */
    public function withAccess(array $permissions): static
    {
        return $this->afterCreating(function (UserLevel $level) use ($permissions) {
            foreach (array_keys(config('modules', [])) as $module) {
                $access = ModuleAccess::tryFrom((string) ($permissions[$module] ?? '')) ?? ModuleAccess::None;

                $level->permissions()->updateOrCreate(
                    ['module' => $module],
                    ['access' => $access->value],
                );
            }
        });
    }
}
