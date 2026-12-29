<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    @page { margin: 17mm 14mm 18mm 14mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10pt; color: #1f2937; line-height: 1.55; }

    table.head { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    table.head td { border-bottom: 2px solid #0d6efd; padding: 0 0 8px; vertical-align: top; }
    table.head td.logo-cell { width: 54px; padding-right: 10px; }
    table.head td.meta-cell { width: 130px; text-align: right; font-size: 8pt; color: #64748b; line-height: 1.5; }
    .brand { font-size: 8.5pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd; }
    .doc-title { font-size: 14pt; font-weight: bold; color: #0f172a; margin-top: 2px; line-height: 1.3; }
    .doc-sub { font-size: 8.5pt; color: #64748b; margin-top: 2px; }

    .content h1 { font-size: 14pt; margin: 16px 0 8px; }
    .content h2 { font-size: 13pt; margin: 16px 0 8px; }
    .content h3, .content h4, .content h5, .content h6 { font-size: 11.5pt; margin: 14px 0 6px; }
    .content h1, .content h2, .content h3, .content h4, .content h5, .content h6 { font-weight: bold; color: #0f172a; }
    .content p { margin: 0 0 8px; }
    .content ul, .content ol { margin: 0 0 8px; padding-left: 18px; }
    .content li { margin-bottom: 3px; }
    .content strong { font-weight: bold; color: #0f172a; }
    .content em { font-style: italic; }
    .content code { font-family: "DejaVu Sans Mono", monospace; font-size: 8.5pt; background: #eef2f7; color: #0f172a; padding: 1px 3px; }
    .content pre { background: #0f172a; color: #e2e8f0; padding: 8px 10px; font-size: 8.5pt; margin: 0 0 10px; }
    .content pre code { background: transparent; color: #e2e8f0; padding: 0; }
    .content table { width: 100%; border-collapse: collapse; margin: 0 0 10px; font-size: 9pt; }
    .content th, .content td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; vertical-align: top; }
    .content th { background: #eef2f7; font-weight: bold; color: #0f172a; }
    .content tr { page-break-inside: avoid; }
    .content blockquote { border-left: 3px solid #94a3b8; margin: 0 0 8px; padding: 2px 10px; color: #475569; font-style: italic; }
    .content a { color: #0d6efd; text-decoration: none; }
    .content hr { border: 0; border-top: 1px solid #cbd5e1; margin: 12px 0; }

    .doc-footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 8pt; color: #64748b; }
</style>
</head>
<body>
    <table class="head">
        <tr>
            @if ($logoDataUri)
                <td class="logo-cell"><img src="{{ $logoDataUri }}" width="46" height="46" alt="Logo Choplug"></td>
            @endif
            <td>
                <div class="brand">Choplug Portal</div>
                <div class="doc-title">{{ $title }}</div>
                <div class="doc-sub">
                    Jawaban Asisten AI{{ $answeredAt ? ' · '.$answeredAt->translatedFormat('d F Y H:i') : '' }}
                </div>
            </td>
            <td class="meta-cell">
                Dicetak<br>{{ $generatedAt->translatedFormat('d F Y H:i') }}
            </td>
        </tr>
    </table>

    <div class="content">{!! $bodyHtml !!}</div>

    <div class="doc-footer">
        Dokumen dihasilkan otomatis oleh Asisten AI Choplug Portal dari data kas aplikasi.
        Periksa kembali angka dan nama sebelum dokumen dipakai sebagai laporan resmi.
    </div>
</body>
</html>
