<?php

namespace App\Providers;

use App\Services\TurnstileService;
use App\View\Composers\AiChatComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Turnstile needs the secret injected rather than read from config()
        // at construction, so config caching stays correct.
        $this->app->singleton(TurnstileService::class, fn () => new TurnstileService(
            timeout: 8,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Global HTTPS enforcement: applies to every route(), url(), asset(),
        // and form action whenever APP_URL uses https:// or the request arrives
        // via an HTTPS reverse proxy (e.g. Caddy, Nginx, Cloudflare), while
        // keeping plain HTTP working on local/self-hosted IP setups.
        if (
            str_starts_with((string) config('app.url'), 'https://')
            || (! $this->app->runningInConsole() && (
                request()->isSecure()
                || str_contains((string) request()->header('X-Forwarded-Proto', ''), 'https')
                || str_contains((string) request()->header('CF-Visitor', ''), 'https')
            ))
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Every view gets the AI availability state so the assistant panel can
        // show an accurate reason when the feature is not usable.
        View::composer('*', AiChatComposer::class);

        // Content produced by the AI is markdown-ish; render it through the
        // sanitiser so model output can never inject HTML.
        Blade::directive('aiHtml', function ($expression) {
            return "<?php echo app(\\App\\Services\\MarkdownSanitizer::class)->toHtml($expression); ?>";
        });

        \Illuminate\Pagination\Paginator::defaultView('partials.pagination');

        app('url')->formatPathUsing(function (string $path) {
            $sess = null;
            try {
                if (request()->hasSession() && request()->session()->has('mrsess')) {
                    $sess = request()->session()->get('mrsess');
                } elseif (session()->isStarted() && session()->has('mrsess')) {
                    $sess = session('mrsess');
                }
            } catch (\Throwable) {}

            if ($sess) {
                if (! str_starts_with($path, '/mrsess_')
                    && ! str_starts_with($path, '/admin')
                    && ! str_starts_with($path, '/adm_001')
                    && ! str_starts_with($path, '/api')
                    && ! str_starts_with($path, '/impersonate')
                    && ! str_starts_with($path, '/css')
                    && ! str_starts_with($path, '/js')
                    && ! str_starts_with($path, '/images')
                    && ! str_starts_with($path, '/storage')
                    && ! str_starts_with($path, '/up')
                    && ! str_starts_with($path, '/login')
                    && ! str_starts_with($path, '/register')
                    && ! str_starts_with($path, '/logout')
                    && ! str_starts_with($path, '/lupa-password')
                    && ! str_starts_with($path, '/help')
                    && ! str_starts_with($path, '/hubungi-kontak')
                    && ! str_starts_with($path, '/syarat-ketentuan')
                    && ! str_starts_with($path, '/kebijakan-privasi')
                    && $path !== '/'
                ) {
                    return '/' . $sess . $path;
                }
            }
            return $path;
        });
    }
}
