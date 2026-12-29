@extends('layouts.app', ['pageTitle' => 'Profil saya', 'pageDescription' => 'Perbarui foto profil dan periksa informasi akun Anda.'])

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h5 class="card-title fw-semibold mb-0">Foto profil</h5></div>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <span class="profile-avatar-preview">
                            @if($user->photo_path)
                                <img src="{{ $user->photo_url }}" alt="Foto {{ $user->name }}" width="88" height="88" decoding="async">
                            @else
                                <span aria-hidden="true">{{ $user->initials() }}</span>
                            @endif
                        </span>
                        <div class="small text-secondary">
                            <div class="fw-semibold text-dark">{{ $user->name }}</div>
                            <div>{{ $user->email }}</div>
                            <div>{{ $user->roleLabel() }}</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="photo">Unggah foto baru</label>
                        <input class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WebP, maksimal 2 MB. Foto diperkecil otomatis agar ringan dimuat.</div>
                    </div>
                    @if($user->photo_path)
                    <div class="form-check">
                        <input class="form-check-input" id="remove_photo" name="remove_photo" type="checkbox" value="1" @checked(old('remove_photo'))>
                        <label class="form-check-label" for="remove_photo">Hapus foto profil saat ini</label>
                    </div>
                    @endif
                </div>
                <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-between">
                    <a class="btn btn-outline-secondary" href="{{ route(auth()->user()->landingRouteName()) }}"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan foto</button>
                </div>
            </form>
        </section>
    </div>
    <div class="col-12 col-lg-5">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3"><h5 class="card-title fw-semibold mb-0">Informasi akun</h5></div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-secondary">Nama</span><span class="fw-semibold text-end">{{ $user->name }}</span></li>
                <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-secondary">Username</span><span class="fw-semibold text-end">{{ $user->email }}</span></li>
                <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-secondary">Role</span><span class="fw-semibold text-end">{{ $user->roleLabel() }}</span></li>
                <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-secondary">Sesi login</span><span class="fw-semibold text-end">{{ $loginAt?->translatedFormat('d M Y, H:i') ?? 'Sesi aktif' }}</span></li>
            </ul>
        </section>
    </div>
</div>
@endsection
