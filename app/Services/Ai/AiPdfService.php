<?php

namespace App\Services\Ai;

use App\Models\AiMessage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\HttpFoundation\Response;

class AiPdfService
{
    private const MAX_CONTENT_CHARS = 50000;

    /**
     * Ubah Markdown jawaban asisten menjadi HTML aman (HTML mentah di-escape, link tidak aman dimatikan).
     */
    public function html(string $markdown): string
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new StrikethroughExtension());

        $converter = new MarkdownConverter($environment);

        return (string) $converter->convert(Str::substr($markdown, 0, self::MAX_CONTENT_CHARS));
    }

    public function filename(AiMessage $message): string
    {
        $slug = Str::slug((string) ($message->conversation?->title ?: 'jawaban-asisten-ai')) ?: 'jawaban-asisten-ai';
        $suffix = $message->getKey() ? '-'.$message->getKey() : '';

        return $slug.$suffix.'.pdf';
    }

    public function download(AiMessage $message): Response
    {
        $message->loadMissing('conversation');
        $title = $message->conversation?->title ?: 'Jawaban Asisten AI';

        $pdf = Pdf::loadView('ai.pdf.message', [
            'title' => $title,
            'bodyHtml' => $this->html((string) $message->content),
            'answeredAt' => $message->created_at,
            'generatedAt' => now(),
            'logoDataUri' => $this->logoDataUri(),
        ]);

        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isPhpEnabled', false);
        $pdf->setOption('enable_javascript', false);
        $pdf->setOption('defaultFont', 'DejaVu Sans');
        $pdf->setOption('chroot', base_path());
        $pdf->setPaper('a4', 'portrait');
        $pdf->addInfo([
            'Title' => $title,
            'Creator' => 'Choplug Portal - Asisten AI',
            'Subject' => 'Jawaban Asisten AI',
        ]);

        return $pdf->download($this->filename($message));
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('images/choplug.jpeg');
        if (! is_file($path)) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($path));
    }
}
