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
            secret: (string) config('services.turnstile.secret_key'),
            timeout: 8,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every view gets the AI availability state so the assistant panel can
        // show an accurate reason when the feature is not usable.
        View::composer('*', AiChatComposer::class);

        // Content produced by the AI is markdown-ish; render it through the
        // sanitiser so model output can never inject HTML.
        Blade::directive('aiHtml', function ($expression) {
            return "<?php echo app(\\App\\Services\\MarkdownSanitizer::class)->toHtml($expression); ?>";
        });

        \Illuminate\Pagination\Paginator::defaultView('partials.pagination');
    }
}
