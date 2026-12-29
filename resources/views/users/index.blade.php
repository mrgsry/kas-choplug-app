@extends('layouts.app', ['pageTitle' => 'Manajemen pengguna', 'pageDescription' => 'Kelola akun pengguna dan level hak aksesnya.'])

@section('content')
<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h5 class="card-title fw-semibold mb-0">Daftar pengguna</h5>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary btn-sm" href="{{ route('users.levels.index') }}"><i class="bi bi-shield-lock me-1"></i>Kelola level</a>
            @canWrite('users')
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#userModal"><i class="bi bi-person-plus me-1"></i>Tambah pengguna</button>
            @endcanWrite
        </div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('users.index') }}" class="row g-2">
            <div class="col-12 col-md-5"><label class="visually-hidden" for="userSearch">Cari pengguna</label><input class="form-control form-control-sm" id="userSearch" name="q" value="{{ $search }}" placeholder="Cari nama atau email..."></div>
            <div class="col-6 col-md-2 d-grid"><button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Cari</button></div>
            @if($search)<div class="col-6 col-md-2 d-grid"><a class="btn btn-outline-secondary btn-sm" href="{{ route('users.index') }}">Reset</a></div>@endif
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Nama</th><th>Email</th><th>Level</th><th>Akses modul</th>@canWrite('users')<th class="text-end">Aksi</th>@endcanWrite</tr></thead>
        <tbody>
            @forelse($users as $user)
                @php($summary = $user->level ? $user->level->moduleSummary() : ['write' => count(config('modules')), 'read' => 0, 'none' => 0])
                <tr>
                    <td class="fw-semibold">{{ $user->name }}@if($user->is(auth()->user())) <span class="badge text-bg-info">Anda</span>@endif</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @if($user->hasFullAccess())
                            <span class="badge text-bg-dark">Akses penuh</span>
                            <div class="small text-secondary">Tanpa level</div>
                        @else
                            <span class="badge text-bg-primary">{{ $user->level?->name ?? 'Level terhapus' }}</span>
                        @endif
                    </td>
                    <td><span class="badge text-bg-success">{{ $summary['write'] }} tulis</span> <span class="badge text-bg-secondary">{{ $summary['read'] }} baca</span> <span class="badge text-bg-light text-secondary">{{ $summary['none'] }} tanpa akses</span></td>
                    @canWrite('users')
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary" type="button" title="Edit pengguna" aria-label="Edit {{ $user->name }}" data-bs-toggle="modal" data-bs-target="#editUserModal" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" data-user-email="{{ $user->email }}" data-user-level="{{ $user->user_level_id }}"><i class="bi bi-pencil"></i></button>
                            @if($user->is(auth()->user()))
                                <span class="btn btn-sm btn-outline-secondary disabled" title="Akun sendiri tidak dapat dihapus" aria-label="Akun sendiri tidak dapat dihapus"><i class="bi bi-trash"></i></span>
                            @else
                                <form class="d-inline" method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna {{ addslashes($user->name) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Hapus pengguna" aria-label="Hapus {{ $user->name }}"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    @endcanWrite
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada pengguna yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if($users->hasPages())<div class="card-footer bg-white">{{ $users->links() }}</div>@endif
</section>
@endsection

@push('modals')
@canWrite('users')
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('users.store') }}">@csrf<div class="modal-header"><h5 class="modal-title">Tambah pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="new_user_name">Nama lengkap</label><input class="form-control" id="new_user_name" name="name" maxlength="120" value="{{ old('name') }}" required></div><div class="mb-3"><label class="form-label" for="new_user_email">Email</label><input class="form-control" id="new_user_email" name="email" type="email" maxlength="190" value="{{ old('email') }}" required></div><div class="mb-3"><label class="form-label" for="new_user_level">Level</label><select class="form-select" id="new_user_level" name="user_level_id" required><option value="">Pilih level</option>@foreach($levels as $level)<option value="{{ $level->id }}" @selected((string) old('user_level_id') === (string) $level->id)>{{ $level->name }}</option>@endforeach</select></div><div><label class="form-label" for="new_user_password">Kata sandi <span class="text-secondary">(minimal 8 karakter)</span></label><input class="form-control" id="new_user_password" name="password" type="password" minlength="8" autocomplete="new-password" required></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan pengguna</button></div></form></div></div>
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="editUserForm" method="POST">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Edit pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="edit_user_name">Nama lengkap</label><input class="form-control" id="edit_user_name" name="name" maxlength="120" required></div><div class="mb-3"><label class="form-label" for="edit_user_email">Email</label><input class="form-control" id="edit_user_email" name="email" type="email" maxlength="190" required></div><div class="mb-3"><label class="form-label" for="edit_user_level">Level</label><select class="form-select" id="edit_user_level" name="user_level_id" required>@foreach($levels as $level)<option value="{{ $level->id }}">{{ $level->name }}</option>@endforeach</select><div class="form-text">Level akun sendiri tidak dapat diubah.</div></div><div><label class="form-label" for="edit_user_password">Kata sandi baru <span class="text-secondary">(opsional, minimal 8 karakter)</span></label><input class="form-control" id="edit_user_password" name="password" type="password" minlength="8" autocomplete="new-password"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan perubahan</button></div></form></div></div>

<script>
document.getElementById('editUserModal')?.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('editUserForm').action = `{{ url('/users') }}/${button.dataset.userId}`;
    document.getElementById('edit_user_name').value = button.dataset.userName;
    document.getElementById('edit_user_email').value = button.dataset.userEmail;
    document.getElementById('edit_user_level').value = button.dataset.userLevel ?? '';
    document.getElementById('edit_user_password').value = '';
});
document.querySelectorAll('.modal').forEach(modal => {
    let opener;
    modal.addEventListener('show.bs.modal', event => { opener = event.relatedTarget; });
    modal.addEventListener('hide.bs.modal', () => { if (modal.contains(document.activeElement)) document.activeElement.blur(); });
    modal.addEventListener('hidden.bs.modal', () => { if (opener?.isConnected) opener.focus(); });
});
</script>
@endcanWrite
@endpush

