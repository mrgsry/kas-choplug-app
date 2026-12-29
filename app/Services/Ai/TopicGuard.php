<?php

namespace App\Services\Ai;

/**
 * Penyaring topik chat AI: permintaan di luar aplikasi Kas Choplug (kode, resep, tutorial umum,
 * tugas sekolah, konten umum) ditolak sebelum provider AI dipanggil agar hemat kuota dan konsisten.
 * Pesan yang menyebut istilah inti data kas selalu diloloskan (fail-open) supaya tidak salah tolak.
 */
class TopicGuard
{
    public const TOPIC_CODE = 'pembuatan kode';
    public const TOPIC_RECIPE = 'resep makanan';
    public const TOPIC_TUTORIAL = 'tutorial umum';
    public const TOPIC_SCHOOL = 'tugas sekolah';
    public const TOPIC_CONTENT = 'konten umum';

    /** Istilah inti data kas; selalu meloloskan pesan walaupun ada kata teknis di dalamnya. */
    private const DOMAIN_CONTEXT = [
        'kas', 'choplug', 'iuran', 'anggota', 'member', 'tunggakan', 'saldo', 'pembayaran', 'bayar',
        'transaksi', 'pemasukan', 'pengeluaran', 'laporan', 'rekap', 'tagihan', 'lunas', 'qris',
        'galeri', 'pengumuman', 'impor', 'import', 'csv',
    ];

    /** Istilah umum aplikasi; meloloskan pesan selama tidak ada kata teknis yang jelas (mis. nama bahasa pemrograman). */
    private const APP_CONTEXT = [
        'dashboard', 'menu', 'fitur', 'modul', 'login', 'password', 'sandi', 'akun', 'user', 'level',
        'hak akses', 'foto', 'pengaturan', 'tarif', 'publik', 'iuran bulanan', 'api key', 'asisten ai',
        'model ai',
    ];

    /** Kata teknis yang tidak wajar muncul di pertanyaan kas; ditolak walau pesan menyebut istilah aplikasi umum. */
    private const OFF_TOPIC_STRONG = [
        self::TOPIC_CODE => [
            'php', 'laravel', 'javascript', 'typescript', 'python', 'java', 'golang', 'kotlin', 'html',
            'css', 'sql', 'mysql', 'regex', 'composer', 'npm', 'git', 'bash', 'powershell', 'tailwind',
            'bootstrap', 'react', 'vue', 'node', 'c++', 'c#', 'coding', 'koding', 'source code', 'script',
            'framework',
        ],
    ];

    /** @var array<string, array<int, string>> kategori penolakan => kata pemicu */
    private const OFF_TOPIC_KEYWORDS = [
        self::TOPIC_CODE => [
            'kode', 'program', 'fungsi', 'function', 'class', 'query', 'api', 'debug', 'bug', 'compile',
            'deploy', 'database',
        ],
        self::TOPIC_RECIPE => [
            'resep', 'masakan', 'memasak', 'bumbu', 'takaran', 'kue', 'roti', 'nasi goreng', 'soto',
            'rendang', 'opor', 'sambal', 'minuman', 'es teh', 'jus', 'kopi', 'camilan',
        ],
        self::TOPIC_TUTORIAL => [
            'tutorial', 'panduan', 'langkah-langkah', 'step by step', 'cara membuat', 'gimana cara',
            'bagaimana cara',
        ],
        self::TOPIC_SCHOOL => [
            'pr', 'tugas sekolah', 'soal', 'ujian', 'ulangan', 'skripsi', 'makalah', 'esai', 'tugas kuliah',
        ],
        self::TOPIC_CONTENT => [
            'puisi', 'pantun', 'cerpen', 'lirik', 'terjemah', 'terjemahkan', 'translate', 'politik',
            'zodiak', 'ramalan', 'caption', 'pidato', 'artikel', 'novel',
        ],
    ];

    /** @var array<string, string> kategori penolakan => pola kalimat permintaan */
    private const OFF_TOPIC_PHRASES = [
        self::TOPIC_CODE => '/(buat|buatkan|bikin|bikinkan|tulis|tuliskan|contoh|ajarkan|perbaiki)\b.{0,40}\b(kode|koding|coding|script|program|source code|fungsi|function|class|query|regex|api|aplikasi|website|web|database)\b/u',
        self::TOPIC_TUTORIAL => '/\b(cara|gimana|bagaimana|tutorial|panduan|langkah)\b.{0,30}\b(membuat|bikin|buat|memasak|mendaftar|install|instal|belajar|menjadi|menulis|mengganti)\b/u',
    ];

    /** Label kategori yang ditolak, atau null bila pesan masih pantas dijawab asisten kas. */
    public function offendingTopic(string $message): ?string
    {
        $text = preg_replace('/\s+/u', ' ', mb_strtolower($message)) ?? '';
        $text = trim($text);
        if ($text === '' || $this->containsAny($text, self::DOMAIN_CONTEXT)) {
            return null;
        }

        $topic = $this->matchKeywords($text, self::OFF_TOPIC_STRONG);
        if ($topic !== null || $this->containsAny($text, self::APP_CONTEXT)) {
            return $topic;
        }

        $topic = $this->matchKeywords($text, self::OFF_TOPIC_KEYWORDS);
        if ($topic !== null) {
            return $topic;
        }

        foreach (self::OFF_TOPIC_PHRASES as $topic => $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return $topic;
            }
        }

        return null;
    }

    /** @param array<string, array<int, string>> $map */
    private function matchKeywords(string $text, array $map): ?string
    {
        foreach ($map as $topic => $keywords) {
            if ($this->containsAny($text, $keywords)) {
                return $topic;
            }
        }

        return null;
    }

    public function refusalReply(?string $topic = null): string
    {
        $subject = $topic === null ? '' : " tentang {$topic}";

        return 'Maaf, saya hanya bisa membantu hal-hal yang berhubungan dengan aplikasi Kas Choplug: '
            .'data anggota, iuran, tunggakan, pembayaran, transaksi, saldo, laporan, dan cara memakai menu di aplikasi ini. '
            ."Permintaan{$subject} di luar topik itu tidak bisa saya bantu. "
            .'Contoh pertanyaan yang bisa saya jawab: "Siapa yang belum bayar bulan ini?"';
    }

    /** @param array<int, string> $phrases */
    private function containsAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            $pattern = '/(?<![a-z0-9])'.preg_quote($phrase, '/').'(?![a-z0-9])/u';
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
