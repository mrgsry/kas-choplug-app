<?php

namespace App\Http\Controllers;

use App\Models\AiMessage;
use App\Services\Ai\AiPdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AiPdfController extends Controller
{
    public function download(Request $request, AiMessage $message, AiPdfService $pdf): Response
    {
        $message->loadMissing('conversation');

        abort_unless($message->conversation && $message->conversation->user_id === $request->user()->id, 403);
        abort_unless($message->role === 'assistant', 404);

        return $pdf->download($message);
    }
}
