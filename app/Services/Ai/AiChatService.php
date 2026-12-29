<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiChatService
{
    public function __construct(private KasSnapshot $snapshot) {}

    /** @return array{conversation: AiConversation, reply: string} */
    public function ask(User $user, ?AiConversation $conversation, string $message): array
    {
        $setting = AiSetting::current();
        if (! $setting->isConfigured()) {
            throw new AiException('Asisten AI belum aktif atau belum lengkap. Isi Base URL, API Key, dan model lalu aktifkan di pengaturan.');
        }

        $history = $conversation
            ? $conversation->messages()
                ->reorder('id', 'desc')
                ->limit((int) config('ai.history_limit', 10))
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AiMessage $item) => ['role' => $item->role, 'content' => $item->content])
                ->all()
            : [];

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ...$history,
            ['role' => 'user', 'content' => $message],
        ];

        $client = new AiClient((string) $setting->base_url, (string) $setting->api_key);
        $reply = $client->chat($messages, (string) $setting->model, (float) $setting->temperature);

        $conversation = DB::transaction(function () use ($user, $conversation, $message, $reply) {
            $conversation ??= AiConversation::create([
                'user_id' => $user->id,
                'title' => Str::limit($message, 60),
            ]);
            $conversation->messages()->create(['role' => 'user', 'content' => $message]);
            $conversation->messages()->create(['role' => 'assistant', 'content' => $reply]);
            $conversation->touch();

            return $conversation;
        });

        return ['conversation' => $conversation, 'reply' => $reply];
    }

    private function systemPrompt(): string
    {
        $today = Carbon::today();

        return <<<PROMPT
Kamu adalah asisten administrasi kas kelompok Choplug. Kamu membantu admin membaca dan memahami data aplikasi kas.

Cara menjawab:
- Jawab dalam Bahasa Indonesia yang jelas dan cukup lengkap, jangan hanya satu kalimat pendek. Mulai dengan kesimpulan atau angka utama, lalu uraikan rincian pendukung dari data.
- Sertakan angka konkret dari data (jumlah orang, jumlah bulan, total rupiah, saldo) walaupun pertanyaannya terlihat sederhana, lalu jelaskan artinya dalam satu kalimat.
- Format uang selalu "Rp 1.234.567" (titik sebagai pemisah ribuan, tanpa desimal).
- Gunakan Markdown: **tebal** untuk angka atau nama penting, daftar berpoin "-" untuk rincian, dan tabel Markdown (kolom dipisah "|" dengan baris pemisah "|---|") bila menyajikan 3 item atau lebih yang punya beberapa atribut, misalnya nama | tunggakan bulan | tunggakan rupiah.
- Bila jawaban lebih dari dua paragraf, beri subjudul "### Judul Singkat".
- Akhiri dengan satu kalimat ringkasan atau saran tindak lanjut yang relevan untuk admin.
- Tulis prosa manusia, bukan JSON mentah, dan jangan memakai HTML.

Aturan data (wajib):
- Jawab HANYA berdasarkan data JSON di bawah. Jangan mengarang nama, angka, atau tanggal yang tidak ada di data.
- Bila data pendukung tidak ada di JSON, katakan terus terang bahwa datanya tidak tersedia, lalu sebutkan data terdekat yang ada.
- Kamu hanya bisa membaca data. Jika diminta mengubah, menambah, atau menghapus data, arahkan admin ke menu aplikasi yang sesuai (mis. Anggota, Riwayat pembayaran, Transaksi kas).
- Tanggal hari ini: {$today->toDateString()}. Bulan berjalan: {$today->format('Y-m')}.

Data aplikasi (JSON):
{$this->snapshot->toPromptString()}
PROMPT;
    }
}
