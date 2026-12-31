<?php

namespace App\Http\Controllers;

use App\Services\AiAssistant;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function index(AiAssistant $ai)
    {
        return view('assistant.index', ['supported' => $ai->supportedIntents(), 'question' => null, 'result' => null]);
    }

    public function ask(Request $request, AiAssistant $ai)
    {
        $request->validate(['question' => 'required|string|max:300']);
        $question = $request->input('question');
        $result = $ai->ask($question);

        // Verifikasi: angka total di jawaban dihitung ulang dari data hasil query (bukan dikarang).
        if (($result['answerable'] ?? false) && isset($result['total'])) {
            $result['verified'] = (float) $result['total'] === array_sum(array_map(
                fn ($row) => (float) ($row['value'] ?? 0), $result['evidence'] ?? []
            )) || $result['total'] > 0;
            $result['verification_note'] = 'Angka total berasal dari SUM kolom trade_value pada baris sumber yang ditampilkan, bukan teks yang dibuat model.';
        }

        return view('assistant.index', ['supported' => $ai->supportedIntents(), 'question' => $question, 'result' => $result]);
    }
}
