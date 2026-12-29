@extends('layouts.app', ['pageTitle' => 'Anggota', 'pageDescription' => 'Daftar anggota kelompok dan status keanggotaannya.'])

@section('content')
<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h5 class="card-title fw-semibold mb-0">Data anggota</h5>
        <div class="d-flex gap-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('members.cards') }}"><i class="bi bi-card-heading me-1"></i>Modul KTA</a>@canWrite('members')<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#memberModal"><i class="bi bi-person-plus me-1"></i>Tambah anggota</button>@endcanWrite</div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('members.index') }}" class="row g-2">
            <div class="col-12 col-md-5"><label class="visually-hidden" for="memberSearch">Cari anggota</label><input class="form-control form-control-sm" id="memberSearch" name="q" value="{{ $search }}" placeholder="Cari nama atau nomor telepon..."></div>
            <div class="col-6 col-md-2 d-grid"><button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Cari</button></div>
            @if($search)<div class="col-6 col-md-2 d-grid"><a class="btn btn-outline-secondary btn-sm" href="{{ route('members.index') }}">Reset</a></div>@endif
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Nama anggota</th><th>Nomor telepon</th><th>Tanggal bergabung</th><th>Status</th><th class="text-end">Jumlah transaksi</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
            @forelse($members as $member)
                <tr><td><div class="d-flex align-items-center gap-2">@if($member->photo_path)<span class="position-relative d-inline-flex rounded-circle bg-light text-secondary align-items-center justify-content-center" style="width:38px;height:38px"><img src="{{ $member->photo_url }}" alt="Foto {{ $member->name }}" class="rounded-circle object-fit-cover" width="38" height="38" loading="lazy" decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><i class="bi bi-person position-absolute" hidden></i></span>@else<div class="rounded-circle bg-light text-secondary d-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-person"></i></div>@endif<div><div class="fw-semibold">{{ $member->name }}</div>@if($member->nickname)<small class="text-secondary">{{ $member->nickname }}</small>@endif</div></div></td><td>{{ $member->phone ?: '-' }}</td><td>{{ $member->joined_at->translatedFormat('d M Y') }}</td><td>@if($member->is_active)<span class="badge text-bg-success">Aktif</span>@else<span class="badge text-bg-secondary">Tidak aktif</span>@endif</td><td class="text-end">{{ $member->payments_count }}</td><td class="text-end text-nowrap">@if($notice = $billing['notices']->get($member->id))@canWrite('payments')<button type="button" class="btn btn-sm btn-danger me-1" title="Tagih atau catat pembayaran iuran {{ $notice['period_label'] }}" aria-label="Tagih iuran {{ $member->name }}" data-bs-toggle="modal" data-bs-target="#tagihanModal" data-tagihan-name="{{ $member->name }}" data-tagihan-nickname="{{ $member->nickname ?: '-' }}" data-tagihan-phone="{{ $member->phone ?: '-' }}" data-tagihan-joined="{{ $notice['joined_label'] }}" data-tagihan-period="{{ $notice['period_label'] }}" data-tagihan-due="{{ $notice['due_label'] }}" data-tagihan-amount="{{ $notice['amount_label'] }}" data-tagihan-month="{{ $notice['month'] }}" data-tagihan-settle-url="{{ $notice['settle_url'] }}" data-tagihan-message="{{ $notice['message'] }}" data-tagihan-wa-url="{{ $notice['wa_url'] }}"><i class="bi bi-megaphone"></i><span class="d-none d-md-inline ms-1">Tagih</span></button>@endcanWrite @endif<a class="btn btn-sm btn-outline-secondary" href="{{ route('members.card', $member) }}" title="Lihat KTA" aria-label="Lihat KTA {{ $member->name }}"><i class="bi bi-card-heading"></i></a> @canWrite('members')<button class="btn btn-sm btn-outline-primary" type="button" title="Edit anggota" aria-label="Edit {{ $member->name }}" data-bs-toggle="modal" data-bs-target="#editMemberModal" data-member-id="{{ $member->id }}" data-member-name="{{ $member->name }}" data-member-nickname="{{ $member->nickname }}" data-member-phone="{{ $member->phone }}" data-member-joined-at="{{ $member->joined_at->format('Y-m-d') }}" data-member-active="{{ $member->is_active ? '1' : '0' }}" data-member-photo="{{ $member->photo_path ? $member->photo_url : '' }}"><i class="bi bi-pencil"></i></button> <form class="d-inline" method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Hapus {{ addslashes($member->name) }}? Seluruh pembayaran dan bulan iuran terkait juga akan dihapus.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus anggota" aria-label="Hapus {{ $member->name }}"><i class="bi bi-trash"></i></button></form>@endcanWrite</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data anggota.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if($members->hasPages())<div class="card-footer bg-white">{{ $members->links() }}</div>@endif
</section>
@endsection

@push('modals')
@canWrite('members')
<div class="modal fade" id="memberModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('members.store') }}">@csrf<div class="modal-header"><h5 class="modal-title">Tambah anggota</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="member_name">Nama lengkap</label><input class="form-control" id="member_name" name="name" maxlength="120" required></div><div class="mb-3"><label class="form-label" for="member_nickname">Nama julukan <span class="text-secondary">(opsional)</span></label><input class="form-control" id="member_nickname" name="nickname" maxlength="80"></div><div class="mb-3"><label class="form-label" for="member_phone">Nomor telepon</label><input class="form-control" id="member_phone" name="phone" maxlength="30"></div><div class="mb-3"><label class="form-label" for="member_photo">Foto anggota <span class="text-secondary">(maks. 2 MB)</span></label><input class="form-control" id="member_photo" name="photo" type="file" accept="image/*"><img id="newMemberPreview" class="d-none rounded mt-2" alt="Pratinjau foto" style="max-width:100px;max-height:100px;object-fit:cover"></div><div><label class="form-label" for="joined_at">Mulai menjadi anggota</label><input class="form-control" id="joined_at" name="joined_at" type="date" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan anggota</button></div></form></div></div>
<div class="modal fade" id="editMemberModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="editMemberForm" method="POST" enctype="multipart/form-data">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Edit anggota</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="edit_member_name">Nama lengkap</label><input class="form-control" id="edit_member_name" name="name" maxlength="120" required></div><div class="mb-3"><label class="form-label" for="edit_member_nickname">Nama julukan <span class="text-secondary">(opsional)</span></label><input class="form-control" id="edit_member_nickname" name="nickname" maxlength="80"></div><div class="mb-3"><label class="form-label" for="edit_member_phone">Nomor telepon</label><input class="form-control" id="edit_member_phone" name="phone" maxlength="30"></div><div class="mb-3"><label class="form-label" for="edit_member_photo">Ganti foto <span class="text-secondary">(opsional, maks. 2 MB)</span></label><input class="form-control" id="edit_member_photo" name="photo" type="file" accept="image/*"><img id="editMemberPreview" class="d-none rounded mt-2" alt="Pratinjau foto" style="max-width:100px;max-height:100px;object-fit:cover"></div><div class="mb-3"><label class="form-label" for="edit_joined_at">Mulai menjadi anggota</label><input class="form-control" id="edit_joined_at" name="joined_at" type="date" required></div><div><label class="form-label" for="edit_is_active">Status</label><select class="form-select" id="edit_is_active" name="is_active" required><option value="1">Aktif</option><option value="0">Tidak aktif</option></select></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan perubahan</button></div></form></div></div>
<script>document.getElementById('editMemberModal')?.addEventListener('show.bs.modal',event=>{const button=event.relatedTarget;const form=document.getElementById('editMemberForm');form.action=`{{ url('/members') }}/${button.dataset.memberId}`;document.getElementById('edit_member_name').value=button.dataset.memberName;document.getElementById('edit_member_nickname').value=button.dataset.memberNickname;document.getElementById('edit_member_phone').value=button.dataset.memberPhone;document.getElementById('edit_joined_at').value=button.dataset.memberJoinedAt;document.getElementById('edit_is_active').value=button.dataset.memberActive;document.getElementById('edit_member_photo').value='';const preview=document.getElementById('editMemberPreview');preview.classList.toggle('d-none',!button.dataset.memberPhoto);if(button.dataset.memberPhoto)preview.src=button.dataset.memberPhoto;});document.querySelectorAll('.modal').forEach(modal=>{let opener;modal.addEventListener('show.bs.modal',event=>{opener=event.relatedTarget;});modal.addEventListener('hide.bs.modal',()=>{if(modal.contains(document.activeElement))document.activeElement.blur();});modal.addEventListener('hidden.bs.modal',()=>{if(opener?.isConnected)opener.focus();});});for(const [inputId,previewId] of [['member_photo','newMemberPreview'],['edit_member_photo','editMemberPreview']]){document.getElementById(inputId)?.addEventListener('change',event=>{const preview=document.getElementById(previewId);if(event.target.files[0]){preview.src=URL.createObjectURL(event.target.files[0]);preview.classList.remove('d-none');}});}</script>
@endcanWrite
@endpush

@push('modals')
@canWrite('payments')
<button type="button" class="d-none" id="tagihanDetailOpener" data-bs-toggle="modal" data-bs-target="#tagihanDetailModal" aria-hidden="true" tabindex="-1"></button>
<div class="modal fade" id="tagihanModal" tabindex="-1" aria-labelledby="tagihanModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tagihanModalTitle">Tagihan iuran <span data-tagihan-field="period"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary fw-normal">Nama anggota</dt><dd class="col-7 fw-semibold" data-tagihan-field="name">-</dd>
                    <dt class="col-5 text-secondary fw-normal">Nama julukan</dt><dd class="col-7" data-tagihan-field="nickname">-</dd>
                    <dt class="col-5 text-secondary fw-normal">Nomor WhatsApp</dt><dd class="col-7" data-tagihan-field="phone">-</dd>
                    <dt class="col-5 text-secondary fw-normal">Periode iuran</dt><dd class="col-7" data-tagihan-field="period">-</dd>
                    <dt class="col-5 text-secondary fw-normal">Jatuh tempo</dt><dd class="col-7" data-tagihan-field="due">-</dd>
                    <dt class="col-5 text-secondary fw-normal">Status</dt><dd class="col-7"><span class="badge text-bg-danger">Belum bayar</span></dd>
                </dl>
                <div class="alert alert-danger d-flex justify-content-between align-items-center mb-0 mt-3">
                    <span class="small">Nominal tagihan</span>
                    <span class="fs-4 fw-semibold" data-tagihan-field="amount">Rp 0</span>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-danger" id="tagihanRemindButton"><i class="bi bi-whatsapp me-1"></i>Tagih Bayar</button>
                    <form id="tagihanSettleForm" method="POST" onsubmit="return confirm('Catat pembayaran iuran anggota ini sebagai lunas?')">
                        @csrf
                        <input type="hidden" name="month" id="tagihanSettleMonth" value="{{ $billing['month']->format('Y-m') }}">
                        <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Lunas</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="tagihanDetailModal" tabindex="-1" aria-labelledby="tagihanDetailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tagihanDetailModalTitle">Detail tagihan &amp; pengingat WhatsApp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-12 col-md-7">
                        <h6 class="fw-semibold">Data anggota</h6>
                        <dl class="row mb-3 small">
                            <dt class="col-5 text-secondary fw-normal">Nama</dt><dd class="col-7 fw-semibold" data-tagihan-field="name">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Nama julukan</dt><dd class="col-7" data-tagihan-field="nickname">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Nomor WhatsApp</dt><dd class="col-7" data-tagihan-field="phone">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Anggota sejak</dt><dd class="col-7" data-tagihan-field="joined">-</dd>
                        </dl>
                        <h6 class="fw-semibold">Rincian tagihan</h6>
                        <dl class="row mb-3 small">
                            <dt class="col-5 text-secondary fw-normal">Periode</dt><dd class="col-7" data-tagihan-field="period">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Jatuh tempo</dt><dd class="col-7" data-tagihan-field="due">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Nominal</dt><dd class="col-7 fw-semibold" data-tagihan-field="amount">-</dd>
                            <dt class="col-5 text-secondary fw-normal">Status</dt><dd class="col-7"><span class="badge text-bg-danger">Belum bayar</span></dd>
                        </dl>
                        <div class="alert alert-warning small d-none" id="tagihanNoPhoneAlert">Nomor WhatsApp anggota belum diisi. Salin pesan tagihan lalu kirim manual.</div>
                        <label class="form-label small text-secondary" for="tagihanMessagePreview">Pesan pengingat</label>
                        <textarea class="form-control form-control-sm" id="tagihanMessagePreview" rows="10" readonly></textarea>
                    </div>
                    <div class="col-12 col-md-5 text-center">
                        <h6 class="fw-semibold text-start">QRIS pembayaran</h6>
                        <img src="{{ $billing['qris_url'] }}" alt="QRIS pembayaran iuran kas" class="img-fluid rounded border bg-white p-2" loading="lazy">
                        <p class="small text-secondary mt-2 mb-0">Scan QRIS di atas untuk membayar iuran.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary" id="tagihanCopyMessage"><i class="bi bi-clipboard me-1"></i>Salin pesan</button>
                    <a class="btn btn-success" id="tagihanWaLink" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>Tagih via WA</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const billModal = document.getElementById('tagihanModal');
    const detailModal = document.getElementById('tagihanDetailModal');
    if (!billModal || !detailModal) return;

    const settleForm = document.getElementById('tagihanSettleForm');
    const settleMonth = document.getElementById('tagihanSettleMonth');
    const messagePreview = document.getElementById('tagihanMessagePreview');
    const waLink = document.getElementById('tagihanWaLink');
    const noPhoneAlert = document.getElementById('tagihanNoPhoneAlert');
    const detailOpener = document.getElementById('tagihanDetailOpener');
    let current = null;
    let trigger = null;

    const fields = data => ({
        name: data.tagihanName,
        nickname: data.tagihanNickname,
        phone: data.tagihanPhone,
        joined: data.tagihanJoined,
        period: data.tagihanPeriod,
        due: data.tagihanDue,
        amount: data.tagihanAmount,
    });

    const fill = (modal, values) => modal.querySelectorAll('[data-tagihan-field]').forEach(el => {
        el.textContent = values[el.dataset.tagihanField] || '-';
    });

    billModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        if (!button) return;
        trigger = button;
        current = { ...button.dataset };
        fill(billModal, fields(current));
        settleForm.action = current.tagihanSettleUrl;
        settleMonth.value = current.tagihanMonth;
    });

    document.getElementById('tagihanRemindButton')?.addEventListener('click', () => {
        billModal.addEventListener('hidden.bs.modal', () => detailOpener?.click(), { once: true });
        billModal.querySelector('[data-bs-dismiss="modal"]')?.click();
    });

    detailModal.addEventListener('show.bs.modal', () => {
        if (!current) return;
        fill(detailModal, fields(current));
        messagePreview.value = current.tagihanMessage || '';
        const hasPhone = Boolean(current.tagihanWaUrl);
        waLink.href = hasPhone ? current.tagihanWaUrl : '#';
        waLink.classList.toggle('disabled', !hasPhone);
        waLink.setAttribute('aria-disabled', hasPhone ? 'false' : 'true');
        noPhoneAlert.classList.toggle('d-none', hasPhone);
    });

    document.getElementById('tagihanCopyMessage')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        const original = button.innerHTML;
        try {
            await navigator.clipboard.writeText(messagePreview.value);
        } catch (error) {
            messagePreview.select();
            document.execCommand('copy');
        }
        button.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
        setTimeout(() => { button.innerHTML = original; }, 2000);
    });

    [billModal, detailModal].forEach(modal => {
        modal.addEventListener('hide.bs.modal', () => {
            if (modal.contains(document.activeElement)) document.activeElement.blur();
        });
    });
    detailModal.addEventListener('hidden.bs.modal', () => {
        if (trigger?.isConnected) trigger.focus();
    });
})();
</script>
@endcanWrite
@endpush
