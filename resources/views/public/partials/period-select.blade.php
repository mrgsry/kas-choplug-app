@php
    $selectId = $id ?? 'period';
    $years = $periods->map(fn ($month) => $month->format('Y'))
        ->push((string) $period['start']->year)
        ->unique()
        ->values();
    $selectedQuarter = $period['is_quarter'] ? (int) substr($period['raw'], -1) : null;
@endphp
<select id="{{ $selectId }}" name="period" class="field-input {{ $class ?? '' }}" onchange="this.form.submit()">
    <optgroup label="Bulanan">
        @foreach ($periods as $month)
            <option value="{{ $month->format('Y-m') }}" @selected(! $period['is_year'] && $period['raw'] === $month->format('Y-m'))>
                {{ $month->translatedFormat('F Y') }}
            </option>
        @endforeach
    </optgroup>
    <optgroup label="Per 3 bulan">
        @foreach ($years as $year)
            @foreach (range(1, 4) as $quarter)
                <option value="{{ $year }}-Q{{ $quarter }}" @selected($period['is_quarter'] && $period['start']->year === (int) $year && $selectedQuarter === $quarter)>
                    Triwulan {{ $quarter }} {{ $year }}
                </option>
            @endforeach
        @endforeach
    </optgroup>
    <optgroup label="Tahunan">
        @foreach ($years as $year)
            <option value="{{ $year }}" @selected($period['is_year'] && $period['raw'] === (string) $year)>
                Tahun {{ $year }}
            </option>
        @endforeach
    </optgroup>
</select>
