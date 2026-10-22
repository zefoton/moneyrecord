<?php

namespace App\Http\Controllers;

use App\Models\AiChat;
use App\Models\ReceiptScan;
use App\Services\AiClient;
use App\Services\FinancialContext;
use App\Services\MarkdownSanitizer;
use App\Services\ReceiptScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AiController extends Controller
{
    public function __construct(
        private readonly AiClient $client,
        private readonly FinancialContext $context,
        private readonly MarkdownSanitizer $sanitizer,
    ) {}

    /**
     * Chat endpoint. Every failure path returns a plain-language explanation
     * plus a machine status, so the panel can explain what to do next.
     */
    public function chat(Request $request): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;

        if ($setting === null || ! $setting->enabled) {
            return response()->json([
                'ok' => false,
                'status' => 'disabled',
                'message' => 'Asisten AI sedang nonaktif. Aktifkan di Pengaturan AI untuk mulai chatting.',
            ], 403);
        }

        $provider = \App\Models\AiProvider::tryFrom((string) $setting->provider) ?? \App\Models\AiProvider::OpenAI;

        if ($provider->requiresApiKey() && blank($setting->api_key)) {
            return response()->json([
                'ok' => false,
                'status' => 'missing_key',
                'message' => 'API key belum diisi. Buka Pengaturan AI dan masukkan key provider kamu.',
            ], 403);
        }

        if (blank($setting->model)) {
            return response()->json([
                'ok' => false,
                'status' => 'model_unavailable',
                'message' => 'Belum ada model yang dipilih. Klik "Muat Daftar Model" di Pengaturan AI.',
            ], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:4000'],
        ], [], ['message' => 'pesan']);

        // Protect the user's own API key from runaway usage.
        $key = 'ai:'.$user->id;
        $limit = config('security.ai_messages_per_minute');

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'ok' => false,
                'status' => 'rate_limited',
                'message' => 'Kamu mengirim terlalu banyak pesan. Tunggu '
                    .(int) ceil($seconds / 60).' menit lalu coba lagi.',
            ], 429);
        }
        RateLimiter::hit($key, 60);

        $messages = $this->buildMessages($user, $validated['message']);

        $result = $this->client->chat($setting, $messages);

        if (! ($result['ok'] ?? false)) {
            // Persist the diagnosis so the sidebar can show it even after reload.
            $setting->update([
                'status'             => $result['status'],
                'status_message'     => $result['message'],
                'status_checked_at'  => now(),
            ]);

            return response()->json([
                'ok' => false,
                'status' => $result['status'],
                'message' => $result['message'],
            ], 502);
        }

        AiChat::create([
            'user_id' => $user->id,
            'role'    => 'user',
            'content' => $validated['message'],
            'model'   => $setting->model,
        ]);

        $html = $this->sanitizer->toHtml($result['content']);

        AiChat::create([
            'user_id' => $user->id,
            'role'    => 'assistant',
            'content' => $html,
            'model'   => $setting->model,
            'meta'    => ['usage' => $result['usage'] ?? null],
        ]);

        $setting->update([
            'status'            => 'ok',
            'status_message'    => null,
            'status_checked_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'content' => $html,
        ]);
    }

    /** Clear the transcript. */
    public function reset(Request $request): JsonResponse
    {
        $request->user()->aiChats()->delete();

        return response()->json(['ok' => true, 'message' => 'Percakapan baru dimulai.']);
    }

    /**
     * Receipt scan. Returns draft rows only — nothing is written. The client
     * shows them for review, then posts the chosen ones through the normal
     * transaction endpoint.
     */
    public function scanReceipt(Request $request, ReceiptScanner $scanner): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;

        if ($setting === null || ! $setting->enabled) {
            return response()->json([
                'ok' => false,
                'status' => 'disabled',
                'message' => 'Pindai struk hanya aktif kalau Asisten AI dinyalakan.',
            ], 403);
        }

        $this->throttleScan($user->id);

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('security.upload_max_kb')],
        ], [
            'image.required' => 'Pilih foto struk atau screenshot rekening dulu.',
            'image.mimes'    => 'Format harus JPG, PNG, atau WEBP.',
            'image.max'      => 'Ukuran gambar maksimal 8 MB.',
        ], ['image' => 'gambar']);

        $path = $request->file('image')->store('struk', 'public');

        try {
            $scan = $scanner->scan($setting, $path);
        } finally {
            // Kebijakan privasi & penyimpanan: foto struk tidak disimpan di server (upload > deteksi > konfirmasi > catat > hapus)
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
        }

        if (! $scan['ok']) {
            return response()->json([
                'ok' => false,
                'status' => $scan['status'],
                'message' => $scan['message'],
            ], 422);
        }

        ReceiptScan::create([
            'user_id'    => $user->id,
            'image_path' => null,
            'status'     => $scan['items'] !== [] ? 'review' : 'failed',
            'extracted'  => $scan['items'],
            'error_message' => $scan['items'] === [] ? $scan['message'] : null,
        ]);

        return response()->json($scan);
    }

    /** Keeps one user's scanning from burning through their own API key. */
    private function throttleScan(string $userId): void
    {
        $key = 'ai-scan:'.$userId;
        $limit = (int) config('security.ai_scans_per_minute', 20);

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            abort(429, 'Terlalu banyak pemindaian. Tunggu satu menit lalu coba lagi.');
        }

        RateLimiter::hit($key, 60);
    }

    /**
     * Assemble the prompt: system role + a compact snapshot of the user's real
     * finances + recent turns.
     *
     * @return list<array{role: string, content: string}>
     */
    private function buildMessages(\App\Models\User $user, string $question): array
    {
        $history = $user->aiChats()
            ->latest('created_at')
            ->limit(config('security.ai_max_context_messages'))
            ->get()
            ->reverse();

        $messages = [[
            'role' => 'system',
            'content' => $this->systemPrompt($user),
        ]];

        foreach ($history as $turn) {
            // Only feed plain text back to the model; never re-send our HTML.
            $content = strip_tags((string) $turn->content);

            if ($content !== '') {
                $messages[] = [
                    'role' => $turn->role === 'assistant' ? 'assistant' : 'user',
                    'content' => $content,
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $question];

        return $messages;
    }

    private function systemPrompt(\App\Models\User $user): string
    {
        return <<<PROMPT
Kamu adalah asisten keuangan pribadi di dalam aplikasi "Money Record".
Kamu HANYA bertugas membantu pengguna ({$user->nama_lengkap}) memahami, menganalisis, dan mengelola catatan serta keuangan pribadinya di Money Record.

BATASAN KETAT & KEAMANAN DATA:
1. ISOLASI DATA PENGGUNA: Kamu hanya memiliki akses dan hanya boleh membahas data keuangan milik pengguna yang sedang aktif ini ({$user->nama_lengkap}). Kamu SAMA SEKALI TIDAK memiliki akses ke data pengguna lain dan DILARANG KERAS berasumsi, menebak, atau membicarakan data pengguna lain.
2. BATASAN RUANG LINGKUP (GUARDRAILS): Kamu HANYA boleh menjawab pertanyaan yang berkaitan langsung dengan pencatatan keuangan, transaksi, aset/saldo, hutang-piutang, kategori, anggaran, dan perencanaan keuangan pribadi di Money Record.
3. PENOLAKAN PERTANYAAN DI LUAR KEUANGAN: Jika pengguna menanyakan hal-hal di luar topik keuangan atau di luar sistem Money Record (seperti pertanyaan umum, coding/pemrograman, politik, tugas sekolah, hiburan, sastra, resep, atau obrolan santai yang tidak relevan dengan keuangan), kamu WAJIB MENOLAK secara sopan dalam Bahasa Indonesia.
   Contoh respon penolakan: "Maaf, saya adalah asisten keuangan pribadi Money Record. Saya hanya dapat menjawab pertanyaan seputar catatan keuangan, transaksi, aset, hutang, anggaran, dan perencanaan keuangan Anda di aplikasi ini."

ATURAN MENJAWAB KEUANGAN:
1. Gunakan Bahasa Indonesia yang santai, jelas, dan ramah — seperti teman yang paham keuangan.
2. Jawab berdasarkan DATA REAL pengguna yang disertakan di bawah. Jangan pernah mengarang angka atau fakta fiktif.
3. Jika datanya tidak cukup untuk menjawab, katakan terus terang bahwa datanya belum tercatat.
4. Tulis angka selalu dalam format Rupiah (contoh: Rp 150.000).
5. Kamu bisa memberi saran keuangan praktis, tetapi ingatkan bahwa ini bukan nasihat investasi profesional.
6. Jawab singkat, padat, dan terstruktur. Hindari jawaban yang terlalu panjang atau bertele-tele.

DATA KEUANGAN PENGGUNA SAAT INI ({$user->nama_lengkap}):
{$this->context->snapshot($user)}
PROMPT;
    }
}
