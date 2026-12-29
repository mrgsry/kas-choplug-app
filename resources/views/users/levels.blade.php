@extends('layouts.app', ['pageTitle' => 'Level pengguna', 'pageDescription' => 'Atur hak akses tiap level untuk setiap modul aplikasi.'])

@section('content')
<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h5 class="card-title fw-semibold mb-0">Daftar level</h5>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('users.index') }}"><i class="bi bi-arrow-left me-1"></i>Daftar pengguna</a>
            @canWrite('users')
                <a class="btn btn-primary btn-sm" href="{{ route('users.levels.create') }}"><i class="bi bi-plus-lg me-1"></i>Tambah level</a>
            @endcanWrite
        </div>
    </div>
    <div class="alert alert-info mx-3 mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Level menentukan modul yang boleh dibuka (baca) dan diubah (tulis). Minimal satu level harus punya akses tulis ke modul Manajemen pengguna.</div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Level</th><th class="text-center">Pengguna</th><th>Akses modul</th>@canWrite('users')<th class="text-end">Aksi</th>@endcanWrite</tr></thead>
        <tbody>
            @forelse($levels as $level)
                @php($summary = $level->moduleSummary())
                <tr>
                    <td><div class="fw-semibold">{{ $level->name }}</div><small class="text-secondary">{{ $level->description ?: 'Tanpa deskripsi' }}</small></td>
                    <td class="text-center"><span class="badge text-bg-light text-secondary">{{ $level->users_count }} pengguna</span></td>
                    <td><span class="badge text-bg-success">{{ $summary['write'] }} tulis</span> <span class="badge text-bg-secondary">{{ $summary['read'] }} baca</span> <span class="badge text-bg-light text-secondary">{{ $summary['none'] }} tanpa akses</span></td>
                    @canWrite('users')
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('users.levels.edit', $level) }}" aria-label="Edit level {{ $level->name }}"><i class="bi bi-pencil"></i></a>
                            @if($level->users_count > 0)
                                <span class="btn btn-sm btn-outline-secondary disabled" title="Level masih dipakai pengguna" aria-label="Level masih dipakai pengguna"><i class="bi bi-trash"></i></span>
                            @else
                                <form class="d-inline" method="POST" action="{{ route('users.levels.destroy', $level) }}" onsubmit="return confirm('Hapus level {{ addslashes($level->name) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Hapus level" aria-label="Hapus level {{ $level->name }}"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    @endcanWrite
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada level pengguna.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if($levels->hasPages())<div class="card-footer bg-white">{{ $levels->links() }}</div>@endif
</section>
@endsection
