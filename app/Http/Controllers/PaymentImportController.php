<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use SplFileObject;

class PaymentImportController extends Controller
{
    private const HEADER = ['nama_anggota', 'bulan', 'tanggal_bayar', 'catatan'];

    public function template()
    {
        return response("\xEF\xBB\xBF".implode(',', self::HEADER)."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-iuran.csv"',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:2048']]);
        $csv = new SplFileObject($request->file('file')->getRealPath());
        $header = preg_replace('/^\xEF\xBB\xBF/', '', trim($csv->fgets()));
        $separator = str_contains($header, ';') ? ';' : ',';
        if (str_getcsv($header, $separator, '"', '') !== self::HEADER) {
            $this->invalid('Kolom CSV tidak sesuai. Gunakan template iuran.');
        }

        $count = 0;
        $row = 1;
        try {
            DB::transaction(function () use ($csv, $separator, &$count, &$row) {
                $fee = Setting::monthlyFee();
                while (! $csv->eof()) {
                    $fields = $csv->fgetcsv($separator, '"', '');
                    $row++;
                    if ($fields === [null] || $fields === false) continue;
                    if (++$count > 1000) $this->invalid('Maksimal 1.000 pembayaran per file.');
                    if (count($fields) !== count(self::HEADER)) $this->invalid("Baris $row: jumlah kolom salah.");
                    $data = array_combine(self::HEADER, array_map('trim', $fields));
                    $check = Validator::make($data, [
                        'nama_anggota' => 'required|string|max:120', 'bulan' => 'required|date_format:Y-m',
                        'tanggal_bayar' => 'required|date_format:Y-m-d', 'catatan' => 'nullable|string|max:500',
                    ]);
                    if ($check->fails()) $this->invalid("Baris $row: ".$check->errors()->first());
                    $ids = Member::where('name', $data['nama_anggota'])->where('is_active', true)->limit(2)->pluck('id');
                    if ($ids->count() !== 1) $this->invalid("Baris $row: nama anggota aktif tidak ditemukan atau tidak unik.");
                    $period = ['member_id' => $ids->first(), 'month' => $data['bulan'].'-01'];
                    if (PaymentMonth::where($period)->exists()) $this->invalid("Baris $row: bulan tersebut sudah lunas.");
                    $payment = Payment::create(['member_id' => $ids->first(), 'amount' => $fee, 'paid_at' => $data['tanggal_bayar'], 'note' => $data['catatan'] ?: null]);
                    $payment->months()->create($period);
                }
                if (! $count) $this->invalid('File belum berisi pembayaran.');
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->invalid("Baris $row: bulan tersebut sudah lunas.");
        }
        return back()->with('success', "$count pembayaran berhasil diimpor.");
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message.' Tidak ada pembayaran yang diimpor.']);
    }
}
