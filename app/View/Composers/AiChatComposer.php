<?php

namespace App\View\Composers;

use App\Models\AiSetting;
use App\Support\AiStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Supplies every authenticated view with:
 *   - $aiState     : AI availability + plain-language reason when unusable
 *   - $aiReady     : bool, whether the assistant UI should be interactive
 *   - $aiMessages  : recent chat history for the sidebar
 *
 * Doing this in a composer keeps the "is the AI actually usable?" decision in
 * one place instead of scattered across Blade templates.
 */
class AiChatComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if ($user === null) {
            $view->with([
                'aiState'    => AiStatus::disabled(),
                'aiReady'    => false,
                'aiMessages' => collect(),
            ]);

            return;
        }

        $req = request();
        $cacheKey = '_ai_composer_'.$user->id;
        $payload = $req->attributes->get($cacheKey);

        if (! is_array($payload)) {
            /** @var AiSetting|null $setting */
            $setting = $user->aiSetting;

            $payload = [
                'aiState'    => AiStatus::evaluate($setting),
                'aiReady'    => AiStatus::isUsable($setting),
                'aiMessages' => $user->aiChats()
                    ->latest('created_at')
                    ->limit(config('security.ai_max_context_messages'))
                    ->get()
                    ->reverse()
                    ->values(),
            ];

            $req->attributes->set($cacheKey, $payload);
        }

        $view->with($payload);
    }
}