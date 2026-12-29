<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\Media\ImageOptimizer;
use App\Services\Media\MediaResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $loginAt = session('login_at');

        return view('profile.edit', [
            'user' => $request->user(),
            'loginAt' => $loginAt ? Carbon::parse((string) $loginAt) : null,
        ]);
    }

    public function update(UpdateProfileRequest $request, ImageOptimizer $optimizer): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->photo_path;

        if ($request->hasFile('photo')) {
            $user->photo_path = $optimizer->store($request->file('photo'), 'avatars', ImageOptimizer::MAX_WIDTH_AVATAR);
        } elseif ($request->boolean('remove_photo')) {
            $user->photo_path = null;
        }

        if (! $user->isDirty('photo_path')) {
            return redirect()->route('profile.edit')->with('success', 'Tidak ada perubahan foto.');
        }

        $user->save();

        if ($oldPath && $oldPath !== $user->photo_path) {
            $this->removeAvatar($oldPath);
        }

        return redirect()->route('profile.edit')->with('success', $user->photo_path
            ? 'Foto profil berhasil diperbarui.'
            : 'Foto profil berhasil dihapus.');
    }

    public function photo(string $filename, MediaResponse $media)
    {
        abort_unless($filename === basename($filename), 404);

        $path = 'avatars/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return $media->cached($path, MediaResponse::MAX_AGE_DAY);
    }

    private function removeAvatar(string $path): void
    {
        if (str_starts_with($path, 'avatars/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
