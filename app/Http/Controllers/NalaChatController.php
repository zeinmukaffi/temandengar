<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NalaChatController extends Controller
{
    private const SESSION_KEY = 'nala_chat_history';
    private const MAX_HISTORY = 8;

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:600'],
        ]);

        $userMessage = trim($validated['message']);
        $history = session(self::SESSION_KEY, []);

        // Pagar keamanan dini jika terdeteksi indikasi krisis berat
        if ($this->containsCrisisKeywords($userMessage)) {
            $crisisReply = "Aku mendengarmu, dan kondisi yang sedang kamu alami terasa sangat berat. Karena aku adalah asisten AI, aku belum bisa memberikan pendampingan darurat yang kamu butuhkan saat ini.\n\n"
                . "Tolong segera hubungi layanan profesional atau orang terdekat yang kamu percaya:\n"
                . "• Layanan SEJIWA / Kemenkes: 119 (ekstensi 8)\n"
                . "• Halo Kemenkes: 1500-567\n"
                . "• Unit layanan konseling kampus atau IGD rumah sakit terdekat.\n\n"
                . "Kamu tidak harus melewati ini sendirian.";

            $history[] = ['role' => 'user', 'text' => $userMessage];
            $history[] = ['role' => 'model', 'text' => $crisisReply];
            session([self::SESSION_KEY => array_slice($history, -self::MAX_HISTORY)]);

            return response()->json([
                'reply' => $crisisReply,
                'is_crisis' => true,
                'turn_count' => intdiv(count(session(self::SESSION_KEY, [])), 2),
            ]);
        }

        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $model = config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-2.5-flash');

        if (blank($apiKey)) {
            return response()->json([
                'reply' => 'Maaf, koneksi Nala AI sedang belum dikonfigurasi. Kamu tetap bisa menulis catatan di Jurnal atau menghubungi Konselor Sebaya.',
                'is_crisis' => false,
                'turn_count' => intdiv(count($history), 2),
            ], 503);
        }

        // Susun format percakapan untuk Gemini API
        $contents = [];
        foreach ($history as $item) {
            $contents[] = [
                'role' => $item['role'],
                'parts' => [['text' => $item['text']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        $userName = $request->user()?->name ?? 'Teman';

        $systemPrompt = "Kamu adalah Nala AI, asisten pendamping awal yang hangat, empatik, tenang, dan tidak menghakimi di platform kesehatan mental mahasiswa bernama TemanDengar. "
            . "Nama pengguna saat ini adalah {$userName}. "
            . "Aturan wajib:\n"
            . "1. Jawab singkat dan natural dalam bahasa Indonesia (maksimal 2–4 kalimat) agar nyaman dibaca di jendela chat kecil.\n"
            . "2. Validasi perasaan pengguna terlebih dahulu sebelum memberi pertanyaan pemantik ringan.\n"
            . "3. DILARANG memberikan diagnosis medis, klinis, atau psikologis.\n"
            . "4. Jika pengguna tampak sudah cukup lega atau butuh ruang lebih dalam, sarankan dengan lembut untuk mencatatnya di fitur Jurnal atau menjadwalkan sesi dengan Konselor Sebaya di TemanDengar.";

        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            $response = Http::timeout(20)
                ->acceptJson()
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 300,
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('NalaChat Gemini API failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'reply' => 'Maaf, Nala sedang butuh waktu sebentar untuk merespons. Coba kirim ulang pesanmu beberapa saat lagi ya.',
                    'is_crisis' => false,
                    'turn_count' => intdiv(count($history), 2),
                ], 502);
            }

            $replyText = data_get($response->json(), 'candidates.0.content.parts.0.text');
            $replyText = trim((string) $replyText) ?: 'Aku di sini mendengarkanmu. Ceritakan saja pelan-pelan apa yang sedang kamu rasakan.';

            $history[] = ['role' => 'user', 'text' => $userMessage];
            $history[] = ['role' => 'model', 'text' => $replyText];
            $trimmedHistory = array_slice($history, -self::MAX_HISTORY);

            session([self::SESSION_KEY => $trimmedHistory]);

            return response()->json([
                'reply' => $replyText,
                'is_crisis' => false,
                'turn_count' => intdiv(count($trimmedHistory), 2),
            ]);
        } catch (\Throwable $e) {
            Log::error('NalaChat exception', ['message' => $e->getMessage()]);

            return response()->json([
                'reply' => 'Koneksi sedang terganggu. Jika butuh ruang cerita segera, kamu juga bisa membuka halaman Jurnal atau Konselor Sebaya.',
                'is_crisis' => false,
                'turn_count' => intdiv(count($history), 2),
            ], 500);
        }
    }

    public function reset(): JsonResponse
    {
        session()->forget(self::SESSION_KEY);

        return response()->json(['status' => 'ok']);
    }

    private function containsCrisisKeywords(string $text): bool
    {
        $normalized = Str::lower($text);
        $keywords = [
            'bunuh diri',
            'mengakhiri hidup',
            'ingin mati',
            'pengen mati',
            'mau mati',
            'lukai diri',
            'melukai diri',
            'sayat tangan',
            'self harm',
            'self-harm',
            'suicide',
        ];

        foreach ($keywords as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public function draftJournal(Request $request): JsonResponse
    {
        $history = session(self::SESSION_KEY, []);

        if (empty($history)) {
            return response()->json([
                'title' => '',
                'content' => '',
            ]);
        }

        // Fallback default: gabungkan pesan-pesan dari pengguna menjadi paragraf cerita
        $userMessages = collect($history)
            ->where('role', 'user')
            ->pluck('text')
            ->map(fn($t) => trim((string) $t))
            ->filter()
            ->values();

        $fallbackContent = $userMessages->implode("\n\n");
        $title = '';
        $content = $fallbackContent;

        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $model = config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-2.5-flash');

        if (filled($apiKey)) {
            $transcript = collect($history)
                ->map(fn($m) => ($m['role'] === 'user' ? 'Pengguna' : 'Nala AI') . ': ' . $m['text'])
                ->implode("\n");

            $prompt = "Berdasarkan riwayat obrolan singkat berikut antara Pengguna dan Nala AI, buatkan draf catatan jurnal harian dalam bahasa Indonesia.\n"
                . "Aturan wajib:\n"
                . "1. Tulis dari sudut pandang orang pertama ('Aku') seolah pengguna sendiri yang menuliskannya dengan jujur dan natural.\n"
                . "2. Jangan menambah fakta baru yang tidak diceritakan pengguna.\n"
                . "3. Buat judul singkat (maksimal 6 kata) dan isi cerita 1–2 paragraf yang rapi.\n"
                . "4. Balas HANYA dalam format JSON valid: {\"title\": \"...\", \"content\": \"...\"}\n\n"
                . "Riwayat obrolan:\n{$transcript}";

            try {
                $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                $response = Http::timeout(15)
                    ->acceptJson()
                    ->post($endpoint, [
                        'contents' => [
                            ['parts' => [['text' => $prompt]]],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.5,
                            'maxOutputTokens' => 400,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                if ($response->successful()) {
                    $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    $parsed = json_decode($rawText, true);

                    if (is_array($parsed) && filled($parsed['content'] ?? null)) {
                        $title = trim((string) ($parsed['title'] ?? ''));
                        $content = trim((string) $parsed['content']);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('NalaChat draftJournal fallback used', ['message' => $e->getMessage()]);
            }
        }

        // Simpan ke flash session untuk dipakai jika halaman redirect ke /journals/create
        session()->flash('nala_journal_draft', [
            'title' => $title,
            'content' => $content,
        ]);

        return response()->json([
            'title' => $title,
            'content' => $content,
        ]);
    }
}