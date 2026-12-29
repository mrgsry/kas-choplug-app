@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
    $firstMonth = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $cashFlow['keys'][0] ?? $month->format('Y-m'));
    $incomeSum = array_sum($cashFlow['income']);
    $expenseSum = array_sum($cashFlow['expense']);
@endphp
<section class="card border-0 shadow-sm h-100" data-cash-flow aria-labelledby="cashFlowTitle">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="card-title fw-semibold mb-0" id="cashFlowTitle">Arus kas bulanan</h5>
            <p class="small text-secondary mb-0"><span data-cash-range-label>{{ $firstMonth->translatedFormat('M Y') }} – {{ $month->translatedFormat('M Y') }}</span> · iuran dan transaksi kas</p>
        </div>
        @if ($cashFlow['has_data'])
        <div class="btn-group btn-group-sm" role="group" aria-label="Rentang bulan grafik">
            <button type="button" class="btn btn-outline-primary" data-cash-range="6" aria-pressed="false">6 bulan</button>
            <button type="button" class="btn btn-outline-primary" data-cash-range="12" aria-pressed="true">12 bulan</button>
        </div>
        @endif
    </div>
    <div class="card-body">
        @if ($cashFlow['has_data'])
        <div class="d-flex flex-wrap align-items-center gap-3 small mb-2">
            <span class="legend-item"><span class="legend-dot legend-dot--income" aria-hidden="true"></span>Masuk</span>
            <span class="legend-item"><span class="legend-dot legend-dot--expense" aria-hidden="true"></span>Keluar</span>
            <span class="ms-auto fw-semibold" data-cash-total>Masuk {{ $rupiah($incomeSum) }} · Keluar {{ $rupiah($expenseSum) }}</span>
        </div>
        <div class="cash-chart" data-cash-chart data-range="12" role="group" aria-label="Grafik arus kas bulanan">
            @foreach ($cashFlow['keys'] as $index => $key)
                @php
                    $incomeValue = (int) $cashFlow['income'][$index];
                    $expenseValue = (int) $cashFlow['expense'][$index];
                    $incomeHeight = $incomeValue > 0 ? max(4, (int) round($incomeValue / $cashFlow['max'] * 100)) : 0;
                    $expenseHeight = $expenseValue > 0 ? max(4, (int) round($expenseValue / $cashFlow['max'] * 100)) : 0;
                    $columnMonth = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $key);
                    $isCurrent = $key === $month->format('Y-m');
                @endphp
                <a href="{{ route('dashboard', ['month' => $key]) }}"
                   class="cash-col{{ $isCurrent ? ' is-active' : '' }}"
                   data-cash-col
                   data-label="{{ $columnMonth->translatedFormat('M Y') }}"
                   data-income="{{ $incomeValue }}"
                   data-expense="{{ $expenseValue }}"
                   aria-label="{{ $columnMonth->translatedFormat('F Y') }}: masuk {{ $rupiah($incomeValue) }}, keluar {{ $rupiah($expenseValue) }}. Buka ringkasan bulan ini."
                   @if ($isCurrent) aria-current="true" @endif>
                    <span class="cash-bars" aria-hidden="true">
                        <span class="cash-bar cash-bar--income" style="height: {{ $incomeHeight }}%"></span>
                        <span class="cash-bar cash-bar--expense" style="height: {{ $expenseHeight }}%"></span>
                    </span>
                    <span class="cash-label" aria-hidden="true">{{ $columnMonth->translatedFormat('M') }}</span>
                </a>
            @endforeach
        </div>
        <p class="cash-detail small mb-2 mt-2" data-cash-detail></p>
        <p class="small text-secondary mb-0">Klik batang bulan untuk membuka ringkasan iuran bulan tersebut.</p>
        @else
        <div class="text-center py-4">
            <p class="small text-secondary mb-1">Belum ada pemasukan atau pengeluaran kas pada {{ $firstMonth->translatedFormat('M Y') }} – {{ $month->translatedFormat('M Y') }}.</p>
            <p class="small text-secondary mb-0">Isi dengan iuran anggota atau transaksi kas agar grafik tampil.</p>
        </div>
        @endif
    </div>
</section>
