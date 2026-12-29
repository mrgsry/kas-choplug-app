@extends('layouts.app', ['pageTitle' => 'Ringkasan kas', 'pageDescription' => 'Status iuran, arus kas, dan tunggakan anggota pada periode terpilih.'])

@section('content')
@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
    $percentText = fn (float $value) => number_format($value, 1, ',', '.').'%';
    $lunas = $statusSummary['lunas'];
    $belum = $statusSummary['belum'];
    $menunggak = $statusSummary['menunggak'];
    $monthLabel = $month->translatedFormat('F Y');
    $canViewTransactions = (bool) auth()->user()?->canRead('transactions');
@endphp

<section class="card border-0 shadow-sm mb-3" aria-label="Periode ringkasan">
    <div class="card-body py-3 d-flex flex-wrap align-items-end justify-content-between gap-3">
        <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-end gap-2">
            <div>
                <label class="form-label small text-secondary mb-1" for="dashboardMonth">Periode ringkasan</label>
                <input class="form-control form-control-sm" id="dashboardMonth" type="month" name="month" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()">
            </div>
            <noscript><button class="btn btn-sm btn-primary" type="submit">Tampilkan</button></noscript>
        </form>
        <div class="d-flex flex-wrap align-items-center gap-3 small text-secondary">
            <span><i class="bi bi-people me-1"></i>{{ $totalMembers }} anggota aktif</span>
            <span><i class="bi bi-cash-coin me-1"></i>Tarif {{ $rupiah($monthlyFee) }} / bulan</span>
            @canRead('reports')
            <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.index', ['month' => $month->format('Y-m')]) }}"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan {{ $monthLabel }}</a>
            @endcanRead
        </div>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        @if ($canViewTransactions)
        <a class="metric-card metric-card--navy" href="{{ route('transactions.index') }}">
        @else
        <div class="metric-card metric-card--navy">
        @endif
            <span class="metric-card__head">Saldo kas<span class="metric-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span></span>
            <span class="metric-card__value">{{ $rupiah($balance) }}</span>
            <span class="metric-card__meta">
                <span>Masuk {{ $rupiah($incomeTotal) }}</span>
                <span>Keluar {{ $rupiah($expensesTotal) }}</span>
            </span>
        @if ($canViewTransactions)
        </a>
        @else
        </div>
        @endif
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <button type="button" class="metric-card metric-card--success" data-status-filter="lunas" aria-pressed="false">
            <span class="metric-card__head">Lunas {{ $monthLabel }}<span class="metric-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span></span>
            <span class="metric-card__value">{{ $lunas['count'] }}<span class="metric-card__of"> / {{ $totalMembers }}</span></span>
            <span class="metric-progress" aria-hidden="true"><span class="metric-progress__bar" style="width: {{ $lunas['percent'] }}%"></span></span>
            <span class="metric-card__meta">{{ $percentText($lunas['percent']) }} anggota · {{ $rupiah($collected) }} terkumpul</span>
        </button>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <button type="button" class="metric-card metric-card--warning" data-status-filter="belum" aria-pressed="false">
            <span class="metric-card__head">Tunggakan 1 bulan<span class="metric-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span></span>
            <span class="metric-card__value">{{ $belum['count'] }}</span>
            <span class="metric-card__meta">{{ $rupiah($belum['amount']) }} belum masuk</span>
        </button>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <button type="button" class="metric-card metric-card--danger" data-status-filter="menunggak" aria-pressed="false">
            <span class="metric-card__head">Tunggakan 2 bulan+<span class="metric-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span></span>
            <span class="metric-card__value">{{ $menunggak['count'] }}</span>
            <span class="metric-card__meta">{{ $rupiah($menunggak['amount']) }} belum masuk</span>
        </button>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-7">@include('dashboard.partials.cash-flow')</div>
    <div class="col-12 col-xl-5">@include('dashboard.partials.status-donut')</div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between gap-2">
                <h5 class="card-title fw-semibold mb-0">Pembayaran terbaru</h5>
                @canRead('payments')
                <a class="btn btn-sm btn-outline-primary" href="{{ route('payments.index') }}">Semua riwayat</a>
                @endcanRead
            </div>
            <div class="list-group list-group-flush">
                @forelse ($recentPayments as $payment)
                <div class="list-group-item d-flex align-items-center gap-3 py-3">
                    <span class="avatar-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($payment->member->name ?? '?', 0, 1)) }}</span>
                    <div class="flex-fill">
                        <div class="fw-semibold text-truncate">{{ $payment->member->name ?? 'Anggota dihapus' }}</div>
                        <div class="small text-secondary">
                            {{ $payment->paid_at->translatedFormat('d M Y') }} · {{ $payment->months->count() }} bulan
                            @if ($payment->months->isNotEmpty())
                            ({{ $payment->months->take(3)->map(fn ($paidMonth) => $paidMonth->month->translatedFormat('M Y'))->implode(', ') }}@if ($payment->months->count() > 3), …@endif)
                            @endif
                        </div>
                    </div>
                    <span class="fw-semibold text-nowrap">{{ $rupiah((int) $payment->amount) }}</span>
                </div>
                @empty
                <div class="list-group-item py-4 text-center small text-secondary">
                    Belum ada pembayaran iuran tercatat.
                    @canWrite('payments')
                    Klik tombol <strong>Catat pembayaran</strong> di kanan atas untuk mencatat yang pertama.
                    @endcanWrite
                </div>
                @endforelse
            </div>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <div class="row g-3">
            <div class="col-12">
                <section class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h5 class="card-title fw-semibold mb-0">Akses modul</h5></div>
                    <div class="list-group list-group-flush">
                        @canRead('members')
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('members.index') }}"><span><i class="bi bi-people me-2 text-primary"></i>Data anggota</span><i class="bi bi-chevron-right text-secondary"></i></a>
                        @endcanRead
                        @canRead('payments')
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('payments.index') }}"><span><i class="bi bi-receipt me-2 text-primary"></i>Riwayat pembayaran</span><i class="bi bi-chevron-right text-secondary"></i></a>
                        @endcanRead
                        @canRead('transactions')
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('transactions.index') }}"><span><i class="bi bi-arrow-left-right me-2 text-primary"></i>Transaksi kas</span><i class="bi bi-chevron-right text-secondary"></i></a>
                        @endcanRead
                        @canRead('reports')
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" href="{{ route('reports.index') }}"><span><i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>Laporan pembayaran</span><i class="bi bi-chevron-right text-secondary"></i></a>
                        @endcanRead
                    </div>
                </section>
            </div>
            <div class="col-12">
                <section class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h5 class="card-title fw-semibold mb-0">Tarif kas aktif</h5></div>
                    <div class="card-body">
                        <div class="fs-4 fw-semibold">{{ $rupiah($monthlyFee) }}</div>
                        <div class="text-secondary small">per anggota / bulan</div>
                        @canWrite('settings')
                        <a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('settings.fee') }}"><i class="bi bi-gear me-1"></i>Ubah tarif</a>
                        @endcanWrite
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>


@endsection

@push('scripts')
@vite('resources/js/dashboard.js')
@endpush

@push('modals')
@canWrite('payments')
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('payments.store') }}">@csrf<div class="modal-header"><h5 class="modal-title">Catat pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label" for="member_id">Anggota</label><select class="form-select" id="member_id" name="member_id" required><option value="">Pilih anggota</option>@foreach(\App\Models\Member::where('is_active', true)->orderBy('name')->get() as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></div><div class="row"><div class="col-7 mb-3"><label class="form-label" for="payment_month">Mulai bulan</label><input class="form-control" id="payment_month" type="month" name="month" value="{{ now()->format('Y-m') }}" required></div><div class="col-5 mb-3"><label class="form-label" for="months_count">Bayar berapa bulan</label><select class="form-select" id="months_count" name="months_count" required>@foreach(range(1, 24) as $count)<option value="{{ $count }}" @selected($count === 1)>{{ $count }} bulan</option>@endforeach</select></div></div><div class="mb-3"><label class="form-label" for="paid_at">Tanggal bayar</label><input class="form-control" id="paid_at" type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" required></div><div><label class="form-label" for="note">Catatan <span class="text-secondary">(opsional)</span></label><input class="form-control" id="note" name="note" maxlength="500"></div><div class="form-text mt-2">Total: <strong id="paymentTotal">Rp {{ number_format($monthlyFee, 0, ',', '.') }}</strong></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan pembayaran</button></div></form></div></div>
<script>document.addEventListener('DOMContentLoaded',()=>{const count=document.getElementById('months_count');const total=document.getElementById('paymentTotal');const fee={{ $monthlyFee }};count?.addEventListener('change',()=>{if(total)total.textContent='Rp '+new Intl.NumberFormat('id-ID').format((Number(count.value)||0)*fee)});});</script>
@endcanWrite

@endpush
