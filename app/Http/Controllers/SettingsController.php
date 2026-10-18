<?php

namespace App\Http\Controllers;

use App\Models\AiProvider;
use App\Models\AiSetting;
use App\Models\BudgetSetting;
use App\Models\Setting;
use App\Models\TelegramSetting;
use App\Services\AiClient;
use App\Services\BaseUrlGuard;
use App\Services\TelegramClient;
use App\Support\AiStatus;
use App\Support\CurrencyCatalog;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('pages.settings.index', [
            'budget'     => $user->budgetSetting,
            'aiState'    => AiStatus::evaluate($user->aiSetting),
            'telegram'   => $user->telegramSetting,
            'currencies' => CurrencyCatalog::all(),
            'currency'   => CurrencyCatalog::active(),
        ]);
    }

    // ------------------------------------------------------------ currency

    public function saveCurrency(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency_code' => ['required', Rule::in(CurrencyCatalog::codes())],
            'symbol_before' => ['nullable', 'boolean'],
        ], [], [
            'currency_code' => 'mata uang',
        ]);

        Setting::set('currency.code', $data['currency_code'], 'currency');

        // Unticked (absent checkbox) means "use this currency's usual layout",
        // never "force the symbol behind everything".
        $defaultBefore = CurrencyCatalog::find($data['currency_code'])['before'] ?? true;
        Setting::set('currency.symbol_before', $request->boolean('symbol_before', $defaultBefore), 'currency');

        return redirect()->route('settings.index')->with('success', 'Mata uang disimpan.');
    }

    // -------------------------------------------------------------- budget

    public function updateBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_limit_enabled' => ['nullable', 'boolean'],
            'expense_limit'         => ['nullable', 'numeric', 'min:0'],
            'income_target_enabled' => ['nullable', 'boolean'],
            'income_target'         => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'expense_limit' => 'batasan pengeluaran',
            'income_target' => 'target pemasukan',
        ]);

        BudgetSetting::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'expense_limit_enabled' => $request->boolean('expense_limit_enabled'),
                'expense_limit'         => Money::parse($data['expense_limit'] ?? 0),
                'income_target_enabled' => $request->boolean('income_target_enabled'),
                'income_target'         => Money::parse($data['income_target'] ?? 0),
            ]
        );

        return back()->with('success', 'Pengaturan anggaran tersimpan.');
    }

    // ------------------------------------------------------------------ AI

    public function ai(Request $request): View
    {
        $setting = $request->user()->aiSetting;

        return view('pages.settings.ai', [
            'setting'   => $setting,
            'providers' => AiProvider::cases(),
            'status'    => AiStatus::evaluate($setting),
        ]);
    }

    public function saveAi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'     => ['nullable', 'boolean'],
            'provider'    => ['required', Rule::in(AiProvider::values())],
            'api_key'     => ['nullable', 'string', 'max:500'],
            'base_url'    => ['nullable', 'string', 'max:500'],
            'model'       => ['nullable', 'string', 'max:100'],
            'max_tokens'  => ['nullable', 'integer', 'min:64', 'max:8192'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
        ], [], [
            'provider'  => 'provider',
            'api_key'   => 'API key',
            'base_url'  => 'base URL',
            'model'     => 'model',
        ]);

        $provider = AiProvider::from($data['provider']);
        $user = $request->user();

        $existing = $user->aiSetting;

        // Keep the stored key when the field is left blank, so the form can be
        // saved without ever re-typing the secret.
        $apiKey = filled($data['api_key'] ?? null)
            ? $data['api_key']
            : ($existing?->api_key);

        // SSRF guard: never dial a user-chosen address without checking it.
        $baseUrl = $provider->needsBaseUrl()
            ? app(BaseUrlGuard::class)->validate($provider, filled($data['base_url'] ?? null) ? $data['base_url'] : $provider->defaultBaseUrl())
            : $provider->defaultBaseUrl();

        $model = filled($data['model'] ?? null)
            ? $data['model']
            : ($existing?->provider === $provider->value ? $existing?->model : $provider->defaultModel());

        $setting = AiSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'enabled'     => $request->boolean('enabled'),
                'provider'    => $provider->value,
                'api_key'     => $apiKey,
                'base_url'    => $baseUrl,
                'model'       => $model,
                'max_tokens'  => $data['max_tokens'] ?? 1024,
                'temperature' => $data['temperature'] ?? 0.7,
                // Changing provider invalidates the previous diagnosis.
                'status'      => 'unknown',
                'status_message' => null,
            ]
        );

        return back()->with('success', 'Pengaturan AI tersimpan. Klik "Muat Daftar Model" untuk memilih model.');
    }

    /**
     * Fetch the model list for the stored key. Called only when the user asks
     * for it, so an invalid key never blocks the settings page.
     */
    public function loadModels(Request $request, AiClient $client): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;

        $providerInput = $request->input('provider');
        $provider = $providerInput ? AiProvider::tryFrom($providerInput) : null;
        if (! $provider && $setting) {
            $provider = AiProvider::tryFrom($setting->provider);
        }
        $provider = $provider ?? AiProvider::OpenAI;

        $apiKey = filled($request->input('api_key'))
            ? $request->input('api_key')
            : ($setting?->api_key);

        if ($provider->requiresApiKey() && blank($apiKey)) {
            return response()->json([
                'ok' => false,
                'message' => 'Isi API key dulu, lalu muat daftar model.',
                'models' => [],
            ], 422);
        }

        try {
            $baseUrl = $provider->needsBaseUrl()
                ? app(BaseUrlGuard::class)->validate(
                    $provider,
                    filled($request->input('base_url'))
                        ? (string) $request->input('base_url')
                        : ($setting?->base_url ?: $provider->defaultBaseUrl())
                )
                : $provider->defaultBaseUrl();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Base URL tidak valid.',
                'models' => [],
            ], 422);
        }

        $querySetting = new AiSetting([
            'provider' => $provider->value,
            'api_key'  => $apiKey,
            'base_url' => $baseUrl,
        ]);

        $result = $client->models($querySetting);

        if ($result['ok']) {
            if ($setting) {
                $setting->update([
                    'available_models'  => $result['models'],
                    'models_fetched_at' => now(),
                    'status'            => 'unknown',
                    'status_message'    => null,
                ]);
            }
        } elseif ($setting) {
            $setting->update([
                'status'            => $result['status'],
                'status_message'    => $result['message'],
                'status_checked_at' => now(),
            ]);
        }

        return response()->json($result, $result['ok'] ? 200 : 502);
    }

    /**
     * Send a tiny probe request so the user can confirm the key really works.
     */
    public function testAi(Request $request, AiClient $client): JsonResponse
    {
        $user = $request->user();
        $setting = $user->aiSetting;

        $providerInput = $request->input('provider');
        $provider = $providerInput ? AiProvider::tryFrom($providerInput) : null;
        if (! $provider && $setting) {
            $provider = AiProvider::tryFrom($setting->provider);
        }
        $provider = $provider ?? AiProvider::OpenAI;

        $apiKey = filled($request->input('api_key'))
            ? $request->input('api_key')
            : ($setting?->api_key);

        $model = filled($request->input('model'))
            ? $request->input('model')
            : ($setting?->model ?: $provider->defaultModel());

        if ($provider->requiresApiKey() && blank($apiKey)) {
            return response()->json([
                'ok' => false,
                'message' => 'Lengkapi API key dan model dulu sebelum melakukan tes.',
            ], 422);
        }

        if (blank($model)) {
            return response()->json([
                'ok' => false,
                'message' => 'Lengkapi API key dan model dulu sebelum melakukan tes.',
            ], 422);
        }

        try {
            $baseUrl = $provider->needsBaseUrl()
                ? app(BaseUrlGuard::class)->validate(
                    $provider,
                    filled($request->input('base_url'))
                        ? (string) $request->input('base_url')
                        : ($setting?->base_url ?: $provider->defaultBaseUrl())
                )
                : $provider->defaultBaseUrl();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Base URL tidak valid.',
            ], 422);
        }

        $probeSetting = new AiSetting([
            'provider'    => $provider->value,
            'api_key'     => $apiKey,
            'base_url'    => $baseUrl,
            'model'       => $model,
            'max_tokens'  => 256,
            'temperature' => 0.7,
        ]);

        $result = $client->chat($probeSetting, [[
            'role' => 'user',
            'content' => 'Balas dengan satu kata: berhasil',
        ]]);

        if ($setting) {
            $setting->update([
                'status'            => $result['ok'] ? 'ok' : $result['status'],
                'status_message'    => $result['ok'] ? null : $result['message'],
                'status_checked_at' => now(),
            ]);
        }

        return response()->json([
            'ok' => $result['ok'],
            'message' => $result['ok']
                ? 'Berhasil! Model "'.$model.'" merespons dengan normal.'
                : $result['message'],
        ], $result['ok'] ? 200 : 502);
    }

    // -------------------------------------------------------------- Telegram

    public function telegram(Request $request): View
    {
        return view('pages.settings.telegram', [
            'setting' => $request->user()->telegramSetting,
        ]);
    }

    public function saveTelegram(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'               => ['nullable', 'boolean'],
            'bot_token'             => ['nullable', 'string', 'max:120'],
            'chat_id'               => ['nullable', 'string', 'max:64'],
            'alert_due_date'        => ['nullable', 'boolean'],
            'alert_overdue'         => ['nullable', 'boolean'],
            'alert_budget'          => ['nullable', 'boolean'],
            'reminder_days_before'  => ['nullable', 'integer', 'min:0', 'max:30'],
        ], [], ['bot_token' => 'bot token']);

        $user = $request->user();
        $existing = $user->telegramSetting;

        $token = filled($data['bot_token'] ?? null)
            ? $data['bot_token']
            : ($existing?->bot_token);

        TelegramSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'enabled'              => $request->boolean('enabled'),
                'bot_token'            => $token,
                'chat_id'              => $data['chat_id'] ?? null,
                'alert_due_date'       => $request->boolean('alert_due_date'),
                'alert_overdue'        => $request->boolean('alert_overdue'),
                'alert_budget'         => $request->boolean('alert_budget'),
                'reminder_days_before' => $data['reminder_days_before'] ?? 3,
                'status'               => 'unknown',
                'status_message'       => null,
            ]
        );

        return back()->with('success', 'Pengaturan Telegram tersimpan. Klik "Tes" untuk memastikan.');
    }

    public function testTelegram(Request $request, TelegramClient $client): JsonResponse
    {
        $setting = $request->user()->telegramSetting;

        if ($setting === null || blank($setting->bot_token)) {
            return response()->json([
                'ok' => false,
                'message' => 'Isi bot token dulu.',
            ], 422);
        }

        $result = $client->sendTest($setting);

        $setting->update([
            'bot_username'        => $result['username'] ?? $setting->bot_username,
            'status'              => $result['ok'] ? 'ok' : $result['status'],
            'status_message'      => $result['ok'] ? null : $result['message'],
            'status_checked_at'   => now(),
        ]);

        return response()->json($result, $result['ok'] ? 200 : 502);
    }
}
