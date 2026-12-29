<?php

namespace App\Http\Controllers;

use App\Enums\ModuleAccess;
use App\Http\Requests\UserLevelRequest;
use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserLevelController extends Controller
{
    public function index(): View
    {
        $levels = UserLevel::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->paginate(15);

        return view('users.levels', ['levels' => $levels]);
    }

    public function create(): View
    {
        return view('users.level-form', [
            'level' => new UserLevel,
            'access' => [],
        ]);
    }

    public function edit(UserLevel $level): View
    {
        $level->load('permissions');

        $access = $level->permissions
            ->mapWithKeys(fn ($permission) => [$permission->module => $permission->access->value])
            ->all();

        return view('users.level-form', [
            'level' => $level,
            'access' => $access,
        ]);
    }

    public function store(UserLevelRequest $request): RedirectResponse
    {
        $this->save($request, new UserLevel);

        return redirect()->route('users.levels.index')->with('success', 'Level pengguna berhasil ditambahkan.');
    }

    public function update(UserLevelRequest $request, UserLevel $level): RedirectResponse
    {
        $permissions = (array) ($request->validated()['permissions'] ?? []);

        if ($this->dropsLastUserManager($level, $permissions)) {
            return back()->withInput()->withErrors(['permissions' => 'Minimal satu level harus memiliki akses tulis ke modul Manajemen pengguna.']);
        }

        $this->save($request, $level);

        return redirect()->route('users.levels.index')->with('success', 'Level pengguna berhasil diperbarui.');
    }

    public function destroy(UserLevel $level): RedirectResponse
    {
        if ($level->users()->exists()) {
            return back()->withErrors(['level' => 'Level masih dipakai pengguna. Pindahkan pengguna ke level lain sebelum menghapus.']);
        }

        $level->delete();

        return redirect()->route('users.levels.index')->with('success', 'Level pengguna berhasil dihapus.');
    }

    /**
     * Cegah matriks terakhir yang memberi akses tulis ke modul pengguna dicabut.
     *
     * @param  array<string, string>  $permissions
     */
    private function dropsLastUserManager(UserLevel $level, array $permissions): bool
    {
        $keepsWrite = ($permissions['users'] ?? ModuleAccess::None->value) === ModuleAccess::Write->value;

        if ($keepsWrite || ! $level->grantsWrite('users')) {
            return false;
        }

        $legacyUserExists = User::query()->whereNull('user_level_id')->exists();

        $otherLevelGrantsWrite = UserLevel::query()
            ->whereKeyNot($level->getKey())
            ->whereHas('permissions', fn ($query) => $query
                ->where('module', 'users')
                ->where('access', ModuleAccess::Write->value))
            ->exists();

        return ! $legacyUserExists && ! $otherLevelGrantsWrite;
    }

    /**
     * @param  array<string, string>  $permissions
     */
    private function save(UserLevelRequest $request, UserLevel $level): void
    {
        $data = $request->validated();
        $permissions = (array) ($data['permissions'] ?? []);
        $modules = array_keys(config('modules', []));

        $level->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
        $level->slug = $this->uniqueSlug($data['name'], $level->getKey());

        DB::transaction(function () use ($level, $permissions, $modules) {
            $level->save();

            foreach ($modules as $module) {
                $access = ModuleAccess::tryFrom((string) ($permissions[$module] ?? '')) ?? ModuleAccess::None;

                $level->permissions()->updateOrCreate(
                    ['module' => $module],
                    ['access' => $access->value],
                );
            }
        });

        $level->unsetRelation('permissions');
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'level';
        $slug = $base;
        $suffix = 2;

        while (UserLevel::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
