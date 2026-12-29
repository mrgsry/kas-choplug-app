@php
    $chipClass = match ($status ?? 'hidden') {
        'lengkap' => 'chip chip-paid',
        'sebagian' => 'chip chip-partial',
        'belum' => 'chip chip-unpaid',
        default => 'chip chip-muted',
    };
@endphp
@if (($status ?? 'hidden') !== 'hidden' && filled($label ?? null))
    <span class="{{ $chipClass }}">
        @switch($status)
            @case('lengkap')
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                @break
            @case('sebagian')
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                @break
            @case('belum')
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                </svg>
                @break
            @default
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path d="M5 12h14" stroke-linecap="round" />
                </svg>
        @endswitch
        <span>{{ $label }}</span>
    </span>
@endif
