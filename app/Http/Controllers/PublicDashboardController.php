<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\Media\MediaResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Dashboard kas publik (baca-saja).
 *
 * Hanya membaca data yang aman untuk publik: tidak pernah memuat nomor
 * telepon, catatan internal (kecuali diizinkan lewat config), atau data
 * pribadi lain. Tidak ada operasi tulis pada controller ini.
 */
class PublicDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureEnabled();

        $filters = $this->validateFilters($request);
        $period = $this->resolvePeriod($filters['period']);
        $windowMonths = $this->windowMonths($period['end']);

        if ($filters['partial'] === 'members') {
            return view('public.partials.member-list', $this->memberListData($request, $period, $windowMonths, $filters));
        }

        return view('public.index', array_merge($this->memberListData($request, $period, $windowMonths, $filters), [
            'summary' => $this->summary($period),
            'cashFlowChart' => $this->cashFlowChart($period),
            'period' => $period,
            'filters' => $filters,
            'ledger' => $this->ledgerData($request, $period),
            'activities' => $this->activities(),
            'gallery' => $this->gallery(),
            'heroGallery' => $this->heroGallery(),
            'announcements' => Announcement::published()->latest('published_at')->latest('id')->limit(12)->get(),
        ]));
    }

    public function member(Request $request, Member $member): View
    {
        $this->ensureEnabled();
        abort_unless(config('public.show_member_list') && $member->is_active, 404);

        $filters = $this->validateFilters($request);
        $period = $this->resolvePeriod($filters['period']);
        $windowMonths = $this->windowMonths($period['end']);

        $data = [
            'member' => $this->memberDetail($member, $period, $windowMonths),
            'period' => $period,
            'periods' => $windowMonths,
            'filters' => $filters,
        ];

        if ($filters['partial'] === 'panel') {
            return view('public.partials.member-panel', $data);
        }

        return view('public.member', $data);
    }

    public function photo(string $filename, MediaResponse $media)
    {
        $this->ensureEnabled();
        abort_unless(config('public.show_member_photos'), 404);
        abort_unless($filename === basename($filename), 404);

        $path = 'members/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return $media->cached($path);
    }

    public function media(string $path, MediaResponse $media)
    {
        $this->ensureEnabled();
        abort_unless(preg_match('#^(gallery|activities)/(?!.*\.\.)[A-Za-z0-9][A-Za-z0-9._/-]*$#', $path) === 1, 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return $media->cached($path);
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('public.enabled'), 404);
    }

    /**
     * @return array{period: ?string, q: string, status: string, m_page: int, t_page: int, partial: ?string}
     */
    private function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if ($this->parsePeriod((string) $value) === null) {
                    $fail('Periode harus berformat YYYY-MM, YYYY-Qn, atau YYYY.');
                }
            }],
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:all,paid,unpaid'],
            'm_page' => ['nullable', 'integer', 'min:1'],
            't_page' => ['nullable', 'integer', 'min:1'],
            'partial' => ['nullable', 'in:members,panel'],
        ]);

        return [
            'period' => isset($validated['period']) ? (string) $validated['period'] : null,
            'q' => trim((string) ($validated['q'] ?? '')),
            'status' => (string) ($validated['status'] ?? 'all'),
            'm_page' => max(1, (int) ($validated['m_page'] ?? 1)),
            't_page' => max(1, (int) ($validated['t_page'] ?? 1)),
            'partial' => $validated['partial'] ?? null,
        ];
    }

    /**
     * @return array{raw: string, is_year: bool, is_quarter: bool, start: Carbon, end: Carbon, label: string, short_label: string}
     */
    private function resolvePeriod(?string $value): array
    {
        return $this->parsePeriod($value ?: now()->format('Y-m'))
            ?? $this->parsePeriod(now()->format('Y-m'));
    }

    /**
     * @return array{raw: string, is_year: bool, is_quarter: bool, start: Carbon, end: Carbon, label: string, short_label: string}|null
     */
    private function parsePeriod(string $value): ?array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
                return null;
            }
            $start = Carbon::create($year, $month, 1)->startOfMonth();

            return [
                'raw' => $value,
                'is_year' => false,
                'is_quarter' => false,
                'start' => $start,
                'end' => $start->copy()->endOfMonth(),
                'label' => $start->translatedFormat('F Y'),
                'short_label' => $start->translatedFormat('M Y'),
            ];
        }

        if (preg_match('/^(\d{4})-Q([1-4])$/i', $value, $matches) === 1) {
            $year = (int) $matches[1];
            $quarter = (int) $matches[2];
            if ($year < 2000 || $year > 2100) {
                return null;
            }
            $start = Carbon::create($year, (($quarter - 1) * 3) + 1, 1)->startOfMonth();
            $end = $start->copy()->addMonths(2)->endOfMonth();

            return [
                'raw' => strtoupper($value),
                'is_year' => false,
                'is_quarter' => true,
                'start' => $start,
                'end' => $end,
                'label' => 'Triwulan '.$quarter.' '.$year,
                'short_label' => 'T'.$quarter.' '.$year,
            ];
        }

        if (preg_match('/^(\d{4})$/', $value, $matches) === 1) {
            $year = (int) $matches[1];
            if ($year < 2000 || $year > 2100) {
                return null;
            }
            $start = Carbon::create($year, 1, 1)->startOfMonth();

            return [
                'raw' => $value,
                'is_year' => true,
                'is_quarter' => false,
                'start' => $start,
                'end' => $start->copy()->endOfYear(),
                'label' => 'Tahun '.$year,
                'short_label' => (string) $year,
            ];
        }

        return null;
    }

    /**
     * Deretan bulan (menaik) sepanjang `public.period_months` yang berakhir di bulan periode.
     *
     * @return Collection<int, Carbon>
     */
    private function windowMonths(Carbon $periodEnd): Collection
    {
        $count = max(1, (int) config('public.period_months', 12));
        $last = $periodEnd->copy()->startOfMonth();

        return collect(range($count - 1, 0))
            ->map(fn (int $offset) => $last->copy()->subMonths($offset)->startOfMonth())
            ->values();
    }

    /**
     * @return array{income: int, expenses: int, balance: int, payment_total: int, active_members: int, period_income: int, period_expense: int, updated_at: ?Carbon}
     */
    private function summary(array $period): array
    {
        $paymentTotal = (int) Payment::query()->sum('amount');
        // Transaksi ber-payment_id mencerminkan pembayaran iuran yang sudah masuk lewat tabel payments.
        $otherIncome = (int) Transaction::query()->where('type', 'income')->whereNull('payment_id')->sum('amount');
        $expenses = (int) Transaction::query()->where('type', 'expense')->sum('amount');
        $income = $paymentTotal + $otherIncome;
        $range = [$period['start']->toDateString(), $period['end']->toDateString()];

        $periodPayments = (int) Payment::query()->whereBetween('paid_at', $range)->sum('amount');
        $periodOtherIncome = (int) Transaction::query()
            ->where('type', 'income')->whereNull('payment_id')->whereBetween('occurred_at', $range)->sum('amount');
        $periodExpense = (int) Transaction::query()
            ->where('type', 'expense')->whereBetween('occurred_at', $range)->sum('amount');

        $updatedAt = collect([
            Payment::query()->max('updated_at'),
            Transaction::query()->max('updated_at'),
        ])->filter()->max();

        return [
            'income' => $income,
            'expenses' => $expenses,
            'balance' => $income - $expenses,
            'payment_total' => $paymentTotal,
            'active_members' => Member::query()->where('is_active', true)->count(),
            'period_income' => $periodPayments + $periodOtherIncome,
            'period_expense' => $periodExpense,
            'updated_at' => $updatedAt ? Carbon::parse($updatedAt) : null,
        ];
    }

    /**
     * Data arus kas per hari untuk periode bulanan atau per bulan untuk triwulan/tahunan.
     * Iuran memakai tanggal pembayaran, sama seperti ringkasan dan buku kas.
     *
     * @return array{labels: array<int, string>, income: array<int, int>, expense: array<int, int>, max: int}
     */
    private function cashFlowChart(array $period): array
    {
        $count = $period['is_year'] ? 12 : ($period['is_quarter'] ? 3 : $period['start']->daysInMonth);
        $labels = [];
        $income = array_fill(0, $count, 0);
        $expense = array_fill(0, $count, 0);

        for ($index = 0; $index < $count; $index++) {
            $date = ($period['is_year'] || $period['is_quarter'])
                ? $period['start']->copy()->addMonths($index)
                : $period['start']->copy()->addDays($index);
            $labels[] = ($period['is_year'] || $period['is_quarter']) ? $date->translatedFormat('M') : (string) $date->day;
        }

        Payment::query()
            ->whereBetween('paid_at', [$period['start']->toDateString(), $period['end']->toDateString()])
            ->get(['amount', 'paid_at'])
            ->each(function (Payment $payment) use (&$income, $period) {
                $date = $payment->paid_at;
                $index = ($period['is_year'] || $period['is_quarter']) ? $date->month - $period['start']->month : $date->day - 1;
                $income[$index] += (int) $payment->amount;
            });

        Transaction::query()
            ->whereNull('payment_id')
            ->whereBetween('occurred_at', [$period['start']->toDateString(), $period['end']->toDateString()])
            ->get(['amount', 'occurred_at', 'type'])
            ->each(function (Transaction $transaction) use (&$income, &$expense, $period) {
                $date = $transaction->occurred_at;
                $index = ($period['is_year'] || $period['is_quarter']) ? $date->month - $period['start']->month : $date->day - 1;
                if ($transaction->type === 'expense') {
                    $expense[$index] += (int) $transaction->amount;
                } else {
                    $income[$index] += (int) $transaction->amount;
                }
            });

        return [
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
            'max' => max(1, ...$income, ...$expense),
        ];
    }

    /**
     * @param Collection<int, Carbon> $windowMonths
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function memberListData(Request $request, array $period, Collection $windowMonths, array $filters): array
    {
        $loadStart = $windowMonths->first()->copy()->startOfMonth()->min($period['start']->copy()->startOfMonth());
        $loadEnd = $windowMonths->last()->copy()->endOfMonth()->max($period['end']->copy()->endOfMonth());

        $members = Member::query()
            ->where('is_active', true)
            ->with(['paymentMonths' => fn ($query) => $query
                ->whereBetween('month', [$loadStart->toDateString(), $loadEnd->toDateString()])
                ->orderBy('month')])
            ->orderBy('name')
            ->get();

        $search = mb_strtolower($filters['q']);
        $rows = $members
            ->map(fn (Member $member) => $this->memberRow($member, $period))
            ->filter(function (array $row) use ($search, $filters) {
                if ($search !== ''
                    && ! str_contains(mb_strtolower($row['name']), $search)
                    && ! str_contains(mb_strtolower((string) $row['nickname']), $search)) {
                    return false;
                }

                return match ($filters['status']) {
                    'paid' => $row['status'] === 'lengkap',
                    'unpaid' => in_array($row['status'], ['sebagian', 'belum'], true),
                    default => true,
                };
            })
            ->values();

        $perPage = max(1, (int) config('public.members_per_page', 12));
        $page = $filters['m_page'];
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->except('m_page')],
        );

        return [
            'members' => $paginator,
            'filters' => $filters,
            'period' => $period,
            'periods' => $windowMonths,
            'totalActiveMembers' => $members->count(),
        ];
    }

    /**
     * Status ringkas satu anggota untuk periode terpilih (tanpa data pribadi).
     *
     * @return array{id: int, name: string, nickname: ?string, photo_url: ?string, initial: string, url: string, status: string, status_label: string, paid_count: int, expected_count: int}
     */
    private function memberRow(Member $member, array $period): array
    {
        $statusEnabled = (bool) config('public.show_payment_status');
        $paidMonths = $member->paymentMonths->keyBy(fn ($paid) => $paid->month->format('Y-m'));

        $joined = $member->joined_at->copy()->startOfMonth();
        $today = now()->startOfMonth();
        $cutoff = $period['end']->copy()->startOfMonth()->min($today);

        $expected = [];
        if ($period['start']->lte($cutoff)) {
            $cursor = $period['start']->copy()->startOfMonth();
            while ($cursor->lte($cutoff)) {
                if ($cursor->gte($joined)) {
                    $expected[] = $cursor->format('Y-m');
                }
                $cursor->addMonth();
            }
        }

        $expectedCount = count($expected);
        $paidCount = collect($expected)->filter(fn (string $key) => $paidMonths->has($key))->count();

        if (! $statusEnabled) {
            $status = 'hidden';
            $label = '';
        } elseif ($period['start']->gt($today)) {
            $status = 'upcoming';
            $label = 'Belum berjalan';
        } elseif ($expectedCount === 0) {
            $status = 'na';
            $label = 'Belum bergabung';
        } elseif ($paidCount >= $expectedCount) {
            $status = 'lengkap';
            $label = $period['is_year'] ? 'Lengkap' : 'Sudah bayar';
        } elseif ($paidCount === 0) {
            $status = 'belum';
            $label = 'Belum bayar';
        } else {
            $status = 'sebagian';
            $label = 'Belum lengkap';
        }

        return [
            'id' => $member->id,
            'name' => $member->name,
            'nickname' => $member->nickname,
            'photo_url' => config('public.show_member_photos') && $member->photo_path
                ? route('public.members.photo', ['filename' => basename($member->photo_path)], false)
                : null,
            'initial' => mb_strtoupper(mb_substr($member->name, 0, 1)),
            'url' => route('public.members.show', ['member' => $member->id]),
            'status' => $status,
            'status_label' => $label,
            'paid_count' => $paidCount,
            'expected_count' => $expectedCount,
        ];
    }

    /**
     * Detail bulanan seorang anggota pada jendela periode (hanya data publik).
     *
     * @param Collection<int, Carbon> $windowMonths
     * @return array<string, mixed>
     */
    private function memberDetail(Member $member, array $period, Collection $windowMonths): array
    {
        $showDetails = (bool) config('public.show_payment_details');
        $range = [$windowMonths->first()->toDateString(), $windowMonths->last()->copy()->endOfMonth()->toDateString()];

        $member->load(['paymentMonths' => fn ($query) => $query
            ->whereBetween('month', $range)
            ->when($showDetails, fn ($query) => $query->with('payment'))
            ->orderBy('month')]);

        $paidMonths = $member->paymentMonths->keyBy(fn ($paid) => $paid->month->format('Y-m'));
        $row = $this->memberRow($member, $period);
        $today = now()->startOfMonth();

        $months = $windowMonths->map(function (Carbon $month) use ($paidMonths, $showDetails, $today) {
            $key = $month->format('Y-m');
            $paid = $paidMonths->get($key);

            return [
                'key' => $key,
                'label' => $month->translatedFormat('F Y'),
                'short_label' => $month->translatedFormat('M Y'),
                'is_future' => $month->gt($today),
                'paid' => $paid !== null,
                'paid_at' => $showDetails && $paid?->payment?->paid_at
                    ? $paid->payment->paid_at->translatedFormat('d M Y')
                    : null,
                'amount' => $showDetails && $paid?->payment ? (int) $paid->payment->amount : null,
            ];
        });

        return array_merge($row, [
            'joined_at' => $member->joined_at->translatedFormat('F Y'),
            'months' => $months,
            'paid_in_window' => $months->where('paid', true)->count(),
            'expected_in_window' => $months->filter(fn (array $item) => ! $item['is_future'] && $item['key'] >= $member->joined_at->format('Y-m'))->count(),
            'window_label' => $windowMonths->first()->translatedFormat('M Y').' – '.$windowMonths->last()->translatedFormat('M Y'),
            'show_details' => $showDetails,
        ]);
    }

    /**
     * Gabungan iuran (satu entri per pembayaran, tanpa duplikasi) dan transaksi kas pada periode terpilih.
     *
     * @return array{entries: LengthAwarePaginator, income: int, expense: int, payment_total: int, show_notes: bool}
     */
    private function ledgerData(Request $request, array $period): array
    {
        $showNotes = (bool) config('public.show_notes');
        $entries = collect();
        $range = [$period['start']->toDateString(), $period['end']->toDateString()];

        Payment::query()
            ->with(['months' => fn ($query) => $query->orderBy('month')])
            ->whereBetween('paid_at', $range)
            ->get()
            ->each(function (Payment $payment) use ($entries, $showNotes) {
                $entries->push([
                    'kind' => 'payment',
                    'type' => 'income',
                    'description' => $this->paymentDescription($payment),
                    'date' => $payment->paid_at->copy(),
                    'amount' => (int) $payment->amount,
                    'note' => $showNotes && filled($payment->note) ? $payment->note : null,
                    'sort_key' => $payment->paid_at->format('Y-m-d').'-p'.str_pad((string) $payment->id, 10, '0', STR_PAD_LEFT),
                ]);
            });

        Transaction::query()
            ->whereNull('payment_id')
            ->whereBetween('occurred_at', $range)
            ->get()
            ->each(function (Transaction $transaction) use ($entries, $showNotes) {
                $entries->push([
                    'kind' => 'transaction',
                    'type' => $transaction->type === 'expense' ? 'expense' : 'income',
                    'description' => $transaction->description,
                    'date' => $transaction->occurred_at->copy(),
                    'amount' => (int) $transaction->amount,
                    'note' => $showNotes && filled($transaction->note) ? $transaction->note : null,
                    'sort_key' => $transaction->occurred_at->format('Y-m-d').'-t'.str_pad((string) $transaction->id, 10, '0', STR_PAD_LEFT),
                ]);
            });

        $sorted = $entries->sortByDesc('sort_key')->values();
        $perPage = max(1, (int) config('public.transactions_per_page', 15));
        $page = max(1, $request->integer('t_page', 1));
        $paginator = new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->except('t_page')],
        );

        return [
            'entries' => $paginator,
            'income' => (int) $sorted->where('type', 'income')->sum('amount'),
            'expense' => (int) $sorted->where('type', 'expense')->sum('amount'),
            'payment_total' => (int) $sorted->where('kind', 'payment')->sum('amount'),
            'show_notes' => $showNotes,
        ];
    }

    private function paymentDescription(Payment $payment): string
    {
        $months = $payment->months;

        if ($months->isEmpty()) {
            return 'Iuran anggota';
        }

        if ($months->count() === 1) {
            return 'Iuran anggota · '.$months->first()->month->translatedFormat('F Y');
        }

        return 'Iuran anggota · '.$months->count().' bulan ('
            .$months->first()->month->translatedFormat('M Y').' – '
            .$months->last()->month->translatedFormat('M Y').')';
    }

    /**
     * @return Collection<int, Activity>
     */
    private function activities(): Collection
    {
        return Activity::query()
            ->published()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(max(1, (int) config('public.activities_limit', 8)))
            ->get();
    }

    /**
     * @return Collection<int, GalleryItem>
     */
    private function gallery(): Collection
    {
        return GalleryItem::query()
            ->published()
            ->orderBy('sort_order')
            ->orderByDesc('taken_at')
            ->orderBy('id')
            ->limit(max(1, (int) config('public.gallery_limit', 12)))
            ->get();
    }

    /** @return Collection<int, GalleryItem> */
    private function heroGallery(): Collection
    {
        return GalleryItem::query()
            ->published()
            ->where('show_on_hero', true)
            ->orderBy('sort_order')
            ->orderByDesc('taken_at')
            ->orderBy('id')
            ->limit(3)
            ->get();
    }
}

