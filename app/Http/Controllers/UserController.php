<?php

namespace App\Http\Controllers;

use App\Enums\ModuleAccess;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->with('level.permissions')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'levels' => UserLevel::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'user_level_id' => $data['user_level_id'],
        ]);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($user->is($request->user()) && (int) $data['user_level_id'] !== (int) $user->user_level_id) {
            return back()->withInput()->withErrors(['user_level_id' => 'Anda tidak dapat mengubah level akun sendiri.']);
        }

        if ($this->losesLastUserManager($user, (int) $data['user_level_id'])) {
            return back()->withInput()->withErrors(['user_level_id' => 'Minimal harus ada satu pengguna dengan akses tulis ke modul Manajemen pengguna.']);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'user_level_id' => $data['user_level_id'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($user->canWrite('users') && $this->otherUserManagers($user) === 0) {
            return back()->withErrors(['user' => 'Minimal harus ada satu pengguna dengan akses tulis ke modul Manajemen pengguna.']);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Cegah perubahan terakhir yang mencabut akses tulis modul pengguna.
     */
    private function losesLastUserManager(User $user, int $newLevelId): bool
    {
        if (! $user->canWrite('users')) {
            return false;
        }

        $newLevel = UserLevel::query()->with('permissions')->find($newLevelId);
        if ($newLevel?->grantsWrite('users')) {
            return false;
        }

        return $this->otherUserManagers($user) === 0;
    }

    /**
     * Jumlah pengguna lain yang masih boleh menulis modul pengguna,
     * termasuk data lama tanpa level (akses penuh).
     */
    private function otherUserManagers(User $ignored): int
    {
        return User::query()
            ->whereKeyNot($ignored->getKey())
            ->where(function ($query) {
                $query->whereNull('user_level_id')
                    ->orWhereHas('level.permissions', fn ($permission) => $permission
                        ->where('module', 'users')
                        ->where('access', ModuleAccess::Write->value));
            })
            ->count();
    }
}
