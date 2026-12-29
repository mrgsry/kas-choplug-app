@extends('layouts.app', ['pageTitle' => $level->exists ? 'Edit level pengguna' : 'Tambah level pengguna', 'pageDescription' => 'Tentukan modul yang boleh dibaca dan diubah oleh level ini.'])

@section('content')
@canWrite('users')
<section class="card border-0 shadow-sm">
    <form method="POST" action="{{ $level->exists ? route('users.levels.update', $level) : route('users.levels.store') }}">
        @csrf
        @if($level->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold" for="level_name">Nama level</label>
                    <input class="form-control" id="level_name" name="name" maxlength="80" value="{{ old('name', $level->name) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold" for="level_description">Deskripsi <span class="text-secondary fw-normal">(opsional)</span></label>
                    <input class="form-control" id="level_description" name="description" maxlength="255" value="{{ old('description', $level->description) }}">
                </div>
            </div>
            <h6 class="fw-semibold mb-2">Hak akses modul</h6>
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i> "Hanya baca" dapat membuka halaman tanpa mengubah data. "Baca &amp; tulis" dapat menambah, mengubah, dan menghapus data.</div>
            <div class="table-responsive border rounded">
                <table class="table align-middle mb-0">
                    @foreach(collect(config('modules'))->groupBy('group') as $group => $modules)
                        <thead class="table-light"><tr><th>{{ $group }}</th><th style="width: 240px">Akses</th></tr></thead>
                        <tbody>
                            @foreach($modules as $module => $meta)
                                <tr>
                                    <td><i class="bi {{ $meta['icon'] }} me-2 text-primary"></i><span class="fw-semibold">{{ $meta['label'] }}</span></td>
                                    <td>
                                        <label class="visually-hidden" for="permission_{{ $module }}">Akses modul {{ $meta['label'] }}</label>
                                        <select class="form-select form-select-sm" id="permission_{{ $module }}" name="permissions[{{ $module }}]">
                                            @foreach(\App\Enums\ModuleAccess::cases() as $case)
                                                <option value="{{ $case->value }}" @selected(old('permissions.'.$module, $access[$module] ?? 'none') === $case->value)>{{ $case->label() }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan level</button>
            <a class="btn btn-light" href="{{ route('users.levels.index') }}">Batal</a>
        </div>
    </form>
</section>
@else
<div class="alert alert-warning"><i class="bi bi-lock me-1"></i> Anda hanya memiliki akses baca pada modul Manajemen pengguna. <a href="{{ route('users.levels.index') }}">Kembali ke daftar level</a>.</div>
@endcanWrite
@endsection
