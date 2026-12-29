<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\Billing\QrisLink;
use App\Services\Billing\TagihanMessage;
use App\Services\Media\ImageOptimizer;
use App\Services\Media\MediaResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function report(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'months' => ['nullable', 'integer', 'between:1,6'],
        ]);
        $month = Carbon::parse($request->query('month', now()->format('Y-m')).'-01')->startOfMonth();
        $monthCount = (int) $request->query('months', 1);
        $start = $month->copy()->subMonths($monthCount - 1)->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $monthlyFee = Setting::monthlyFee();
        $members = Member::query()->where('is_active', true)
            ->with(['paymentMonths' => fn ($query) => $query->whereBetween('month', [$start->toDateString(), $end->toDateString()])->orderBy('month')])
            ->orderBy('name')->get();
        $payments = Payment::query()->with(['member', 'months'])
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('paid_at')->get();
        $periods = collect(range(0, $monthCount - 1))->map(fn ($offset) => $start->copy()->addMonths($offset));
        $rows = $members->map(function (Member $member) use ($periods, $monthlyFee) {
            $paidMonths = $member->paymentMonths->keyBy(fn ($paid) => $paid->month->format('Y-m'));
            $monthly = $periods->map(fn ($period) => [
                'month' => $period,
                'paid' => $paidMonths->has($period->format('Y-m')),
                'amount' => $paidMonths->has($period->format('Y-m')) ? $monthlyFee : 0,
            ]);
            $through = null;
            foreach ($member->paymentMonths as $paid) {
                $through = $paid->month->copy()->startOfMonth();
            }

            return ['member' => $member, 'monthly' => $monthly, 'through' => $through];
        });
        $monthlyTotals = $periods->map(fn ($period) => [
            'month' => $period,
            'collected' => $payments->sum(fn ($payment) => $payment->months->where('month', $period->toDateString())->isNotEmpty() ? $monthlyFee : 0),
            'payments' => $members->sum(fn ($member) => $member->paymentMonths->where('month', $period->toDateString())->count()),
        ]);

        return view('reports.index', [
            'month' => $month,
            'months' => $monthCount,
            'start' => $start,
            'periods' => $periods,
            'payments' => $payments,
            'monthlyTotals' => $monthlyTotals,
            'rows' => $rows,
            'totalMembers' => $members->count(),
            'paidCount' => $rows->sum(fn ($row) => $row['monthly']->where('paid', true)->count()),
            'unpaidCount' => $rows->sum(fn ($row) => $row['monthly']->where('paid', false)->count()),
            'collected' => $payments->sum('amount'),
            'monthlyFee' => $monthlyFee,
        ]);
    }

    public function transactions()
    {
        $transactions = Transaction::query()->orderByDesc('occurred_at')->orderByDesc('id')->paginate(20);
        // Transaksi ber-payment_id adalah cermin iuran anggota; nominalnya sudah dihitung dari tabel payments.
        $income = Payment::sum('amount') + Transaction::where('type', 'income')->whereNull('payment_id')->sum('amount');
        $expenses = Transaction::where('type', 'expense')->sum('amount');

        return view('transactions.index', compact('transactions', 'income', 'expenses') + ['balance' => $income - $expenses]);
    }

    public function storeTransaction(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'description' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        Transaction::create($data);

        return back()->with('success', 'Transaksi berhasil dicatat.');
    }

    public function updateTransaction(Request $request, Transaction $transaction)
    {
        $this->ensureManualTransaction($transaction);
        $transaction->update($request->validate([
            'type' => ['required', 'in:income,expense'],
            'description' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1'],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]));

        return back()->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroyTransaction(Transaction $transaction)
    {
        $this->ensureManualTransaction($transaction);
        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }

    private function ensureManualTransaction(Transaction $transaction): void
    {
        if ($transaction->payment_id !== null) {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi iuran anggota dikelola dari menu Riwayat pembayaran.',
            ]);
        }
    }

    public function index(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        // Tanda "!" mereset tanggal ke 1 agar bulan pendek (Februari) tidak meluber ke bulan berikutnya.
        $month = Carbon::createFromFormat('!Y-m', $request->query('month', now()->format('Y-m')))->startOfMonth();
        $monthlyFee = Setting::monthlyFee();
        $monthEnd = $month->copy()->endOfMonth();

        // Hanya anggota yang terdaftar sampai akhir periode terpilih, dan hanya bulan iuran sampai periode itu.
        $members = Member::query()
            ->where('is_active', true)
            ->whereDate('joined_at', '<=', $monthEnd->toDateString())
            ->with(['paymentMonths' => fn ($query) => $query->where('month', '<=', $monthEnd->toDateString())->orderBy('month')])
            ->orderBy('name')
            ->get();
        $monthKey = $month->toDateString();

        $rows = $members->map(function (Member $member) use ($monthKey, $month, $monthlyFee) {
            $paidThisMonth = $member->paymentMonths->contains(fn ($paid) => $paid->month->toDateString() === $monthKey);
            $joinedMonth = $member->joined_at->copy()->startOfMonth();
            $billedMonths = $joinedMonth->lessThanOrEqualTo($month) ? (int) $joinedMonth->diffInMonths($month) + 1 : 0;
            $paidMonths = $member->paymentMonths
                ->filter(fn ($paid) => $paid->month->copy()->startOfMonth()->greaterThanOrEqualTo($joinedMonth))
                ->count();
            $arrears = $paidThisMonth ? 0 : max(1, $billedMonths - $paidMonths);

            return [
                'member' => $member,
                'arrears' => $arrears,
                'status' => $paidThisMonth ? 'lunas' : ($arrears >= 2 ? 'menunggak' : 'belum'),
                'unpaid_amount' => $arrears * $monthlyFee,
            ];
        });

        $totalMembers = $members->count();
        $statusSummary = collect(['lunas', 'belum', 'menunggak'])->mapWithKeys(function (string $status) use ($rows, $totalMembers) {
            $group = $rows->where('status', $status);

            return [$status => [
                'count' => $group->count(),
                'percent' => $totalMembers > 0 ? round($group->count() / $totalMembers * 100, 1) : 0.0,
                'amount' => (int) $group->sum('unpaid_amount'),
            ]];
        })->all();
        $totals = $this->cashTotals();

        return view('dashboard', [
            'month' => $month,
            'monthlyFee' => $monthlyFee,
            'rows' => $rows,
            'totalMembers' => $totalMembers,
            'statusSummary' => $statusSummary,
            'collected' => $statusSummary['lunas']['count'] * $monthlyFee,
            'cashFlow' => $this->cashFlowChart($month),
            'incomeTotal' => $totals['income'],
            'expensesTotal' => $totals['expenses'],
            'balance' => $totals['balance'],
            'recentPayments' => Payment::with('member', 'months')->latest('paid_at')->latest()->limit(6)->get(),
        ]);
    }

    /**
     * @return array{income: int, expenses: int, balance: int}
     */
    private function cashTotals(): array
    {
        // Transaksi ber-payment_id adalah cermin iuran anggota; nominalnya sudah dihitung dari tabel payments.
        $income = (int) Payment::query()->sum('amount')
            + (int) Transaction::query()->where('type', 'income')->whereNull('payment_id')->sum('amount');
        $expenses = (int) Transaction::query()->where('type', 'expense')->sum('amount');

        return ['income' => $income, 'expenses' => $expenses, 'balance' => $income - $expenses];
    }

    /**
     * Arus kas per bulan untuk 12 bulan yang berakhir pada bulan terpilih. Dikelompokkan di PHP
     * agar tidak bergantung pada fungsi SQL khusus MySQL (test memakai sqlite).
     *
     * @return array{keys: array<int, string>, income: array<int, int>, expense: array<int, int>, max: int, has_data: bool}
     */
    private function cashFlowChart(Carbon $month): array
    {
        $months = collect(range(11, 0))->map(fn (int $offset) => $month->copy()->subMonths($offset)->startOfMonth());
        $range = [$months->first()->toDateString(), $month->copy()->endOfMonth()->toDateString()];
        $income = $months->mapWithKeys(fn (Carbon $item) => [$item->format('Y-m') => 0])->all();
        $expense = $income;

        Payment::query()
            ->whereBetween('paid_at', $range)
            ->get(['amount', 'paid_at'])
            ->each(function (Payment $payment) use (&$income) {
                $key = $payment->paid_at->format('Y-m');
                if (array_key_exists($key, $income)) {
                    $income[$key] += (int) $payment->amount;
                }
            });

        Transaction::query()
            ->whereNull('payment_id')
            ->whereBetween('occurred_at', $range)
            ->get(['amount', 'occurred_at', 'type'])
            ->each(function (Transaction $transaction) use (&$income, &$expense) {
                $key = $transaction->occurred_at->format('Y-m');
                if (! array_key_exists($key, $income)) {
                    return;
                }
                if ($transaction->type === 'expense') {
                    $expense[$key] += (int) $transaction->amount;
                } else {
                    $income[$key] += (int) $transaction->amount;
                }
            });

        $incomeValues = array_values($income);
        $expenseValues = array_values($expense);

        return [
            'keys' => $months->map(fn (Carbon $item) => $item->format('Y-m'))->all(),
            'income' => $incomeValues,
            'expense' => $expenseValues,
            'max' => max(1, ...$incomeValues, ...$expenseValues),
            'has_data' => array_sum($incomeValues) + array_sum($expenseValues) > 0,
        ];
    }

    public function members(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $billingMonth = now()->startOfMonth();
        $monthlyFee = Setting::monthlyFee();
        $billingDay = max(1, min(28, (int) config('kas.billing_day', 24)));
        // Jatuh tempo tidak mendahului tanggal mulai tagih dan mengikuti akhir bulan bila bulannya lebih pendek.
        $dueDay = max($billingDay, min(31, (int) config('kas.due_day', 29)));
        $dueDate = $billingMonth->copy()->day(min($dueDay, $billingMonth->daysInMonth));

        $members = Member::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->withCount('payments')
            ->withExists(['paymentMonths as paid_this_month' => fn ($query) => $query->whereDate('month', $billingMonth->toDateString())])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $billing = [
            'active' => now()->day >= $billingDay,
            'day' => $billingDay,
            'month' => $billingMonth,
            'period_label' => $billingMonth->translatedFormat('F Y'),
            'due_label' => $dueDate->translatedFormat('d F Y'),
            'amount' => $monthlyFee,
            'qris_url' => QrisLink::url(),
            'notices' => collect(),
        ];

        if ($billing['active']) {
            $billing['notices'] = $members->getCollection()
                ->filter(fn (Member $member) => $member->is_active
                    && ! $member->paid_this_month
                    && (! $member->joined_at || $member->joined_at->copy()->startOfMonth()->lessThanOrEqualTo($billingMonth)))
                ->mapWithKeys(function (Member $member) use ($billing, $monthlyFee, $billingMonth, $dueDate) {
                    $message = TagihanMessage::text($member, $billingMonth, $monthlyFee, $dueDate, QrisLink::url($member->id));

                    return [$member->id => [
                        'member' => $member,
                        'month' => $billingMonth->format('Y-m'),
                        'period_label' => $billing['period_label'],
                        'due_label' => $billing['due_label'],
                        'amount_label' => 'Rp '.number_format($monthlyFee, 0, ',', '.'),
                        'joined_label' => $member->joined_at?->translatedFormat('d F Y') ?? '-',
                        'message' => $message,
                        'wa_url' => TagihanMessage::whatsappUrl($member->phone, $message),
                        'settle_url' => route('members.settle', $member),
                    ]];
                });
        }

        return view('members.index', compact('members', 'search', 'billing'));
    }


    public function memberPhoto(string $filename, MediaResponse $media)
    {
        abort_unless($filename === basename($filename), 404);

        $path = 'members/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return $media->cached($path);
    }
    public function memberCards(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $members = Member::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('members.cards', compact('members', 'search'));
    }

    public function memberCard(Member $member)
    {
        return view('members.card', compact('member'));
    }

    public function payments(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $payments = Payment::query()
            ->with(['member', 'months'])
            ->when($search !== '', fn ($query) => $query->whereHas('member', fn ($memberQuery) => $memberQuery->where('name', 'like', "%{$search}%")))
            ->latest('paid_at')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments', 'search'));
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'month' => ['required', 'date_format:Y-m'],
            'months_count' => ['required', 'integer', 'min:1', 'max:24'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $start = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $dueMonths = collect(range(0, (int) $data['months_count'] - 1))->map(fn ($offset) => $start->copy()->addMonths($offset));

        try {
            DB::transaction(function () use ($data, $dueMonths) {
                $duplicates = PaymentMonth::where('member_id', $data['member_id'])->whereIn('month', $dueMonths->map->toDateString())->exists();
                if ($duplicates) {
                    throw ValidationException::withMessages(['month' => 'Ada bulan dalam rentang ini yang sudah tercatat lunas.']);
                }

                $payment = Payment::create([
                    'member_id' => $data['member_id'],
                    'amount' => Setting::monthlyFee() * count($dueMonths),
                    'paid_at' => $data['paid_at'],
                    'note' => $data['note'] ?? null,
                ]);

                foreach ($dueMonths as $dueMonth) {
                    $payment->months()->create(['member_id' => $data['member_id'], 'month' => $dueMonth->toDateString()]);
                }
            });
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'payment_months.member_id, payment_months.month')) throw $exception;
            throw ValidationException::withMessages(['month' => 'Ada bulan dalam rentang ini yang sudah tercatat lunas.']);
        }

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'joined_at' => ['required', 'date'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = app(ImageOptimizer::class)->store($request->file('photo'), 'members', ImageOptimizer::MAX_WIDTH_MEMBER);
        }
        Member::create($data);

        return back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function updateMember(Request $request, Member $member)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'joined_at' => ['required', 'date'],
            'is_active' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('photo')) {
            if ($member->photo_path) {
                Storage::disk('public')->delete($member->photo_path);
            }
            $data['photo_path'] = app(ImageOptimizer::class)->store($request->file('photo'), 'members', ImageOptimizer::MAX_WIDTH_MEMBER);
        }
        $member->update($data);

        return back()->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroyMember(Member $member)
    {
        if ($member->photo_path) {
            Storage::disk('public')->delete($member->photo_path);
        }
        $member->delete();

        return back()->with('success', 'Anggota dan seluruh riwayat pembayarannya berhasil dihapus.');
    }

    public function destroyPayment(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            // Transaksi kas yang dibuat dari tombol Lunas ikut dihapus agar saldo tetap sinkron.
            Transaction::where('payment_id', $payment->id)->delete();
            $payment->delete();
        });

        return back()->with('success', 'Transaksi berhasil dihapus dan status iuran diperbarui.');
    }
}