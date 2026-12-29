@php
    $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
    $percentText = fn (float $value) => number_format($value, 1, ',', '.').'%';
    $groups = [
        'lunas' => ['label' => 'Lunas', 'color' => '#17623f'],
        'belum' => ['label' => 'Tunggakan 1 bulan', 'color' => '#a05a00'],
        'menunggak' => ['label' => 'Tunggakan 2 bulan+', 'color' => '#a32b30'],
    ];
    $circumference = 2 * M_PI * 40;
    $drawnLength = 0;
@endphp
<section class="card border-0 shadow-sm h-100" data-status-panel aria-labelledby="statusTitle">
    <div class="card-header bg-white py-3">
        <h5 class="card-title fw-semibold mb-0" id="statusTitle">Status iuran {{ $month->translatedFormat('F Y') }}</h5>
    </div>
    <div class="card-body">
        <div class="status-donut-wrap">
            <div class="status-donut">
                <svg viewBox="0 0 100 100" role="img" aria-label="Donut status iuran: {{ $statusSummary['lunas']['count'] }} lunas, {{ $statusSummary['belum']['count'] }} tunggakan 1 bulan, {{ $statusSummary['menunggak']['count'] }} tunggakan 2 bulan atau lebih">
                    <circle class="donut-track" cx="50" cy="50" r="40"></circle>
                    @foreach ($groups as $key => $meta)
                        @php
                            $summary = $statusSummary[$key];
                            $segmentLength = $circumference * $summary['percent'] / 100;
                            $segmentOffset = $drawnLength;
                            $drawnLength += $segmentLength;
                        @endphp
                        @continue($summary['percent'] <= 0)
                        <circle class="donut-segment" data-status-segment="{{ $key }}" cx="50" cy="50" r="40"
                                stroke="{{ $meta['color'] }}"
                                stroke-dasharray="{{ round($segmentLength, 2) }} {{ round($circumference - $segmentLength, 2) }}"
                                stroke-dashoffset="{{ round(-$segmentOffset, 2) }}"></circle>
                    @endforeach
                </svg>
                <div class="status-donut__center" aria-hidden="true">
                    <span class="status-donut__value" data-status-value>{{ $percentText($statusSummary['lunas']['percent']) }}</span>
                    <span class="status-donut__label" data-status-label>lunas</span>
                </div>
            </div>
            <ul class="status-legend" aria-label="Kelompok status iuran">
                @foreach ($groups as $key => $meta)
                    @php $summary = $statusSummary[$key]; @endphp
                    <li>
                        <button type="button" class="status-legend__button" data-status-filter="{{ $key }}" aria-pressed="false"
                                data-percent="{{ $percentText($summary['percent']) }}" data-label="{{ $meta['label'] }}">
                            <span class="legend-dot" style="--dot-color: {{ $meta['color'] }}" aria-hidden="true"></span>
                            <span class="status-legend__text">
                                <span>{{ $meta['label'] }}</span>
                                <span class="small text-secondary">
                                    {{ $key === 'lunas' ? $rupiah($collected).' terkumpul' : $rupiah($summary['amount']).' belum masuk' }}
                                </span>
                            </span>
                            <span class="status-legend__count">{{ $summary['count'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="status-members mt-3">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h6 class="fw-semibold mb-0">Anggota {{ $month->translatedFormat('F Y') }}</h6>
                <span class="small text-secondary" data-status-count>{{ $totalMembers }} anggota</span>
            </div>
            <ul class="status-member-list" id="statusMemberList" aria-label="Daftar anggota dan status iurannya">
                @foreach ($rows as $row)
                    <li class="status-member" data-member-status="{{ $row['status'] }}">
                        <span class="status-member__name">{{ $row['member']->name }}</span>
                        @if ($row['status'] === 'lunas')
                            <span class="badge text-bg-success">Lunas</span>
                        @else
                            <span class="badge {{ $row['status'] === 'menunggak' ? 'text-bg-danger' : 'text-bg-warning' }}">Tunggak {{ $row['arrears'] }} bln</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="small text-secondary mb-0 mt-2" data-status-empty @if ($totalMembers > 0) hidden @endif>
                @if ($totalMembers > 0)
                    Tidak ada anggota pada kelompok ini.
                @else
                    Belum ada anggota aktif yang terdaftar sampai {{ $month->translatedFormat('F Y') }}.
                @endif
            </p>
            <p class="small text-secondary mb-0 mt-2">Tunggakan dihitung dari bulan bergabung sampai periode terpilih yang belum tercatat lunas.</p>
        </div>
    </div>
</section>
