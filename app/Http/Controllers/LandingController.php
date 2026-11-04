<?php

namespace App\Http\Controllers;

use App\Models\Changelog;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('landing');
    }

    public function terms(): View
    {
        return view('legal.terms');
    }

    public function privacy(): View
    {
        return view('legal.privacy');
    }

    public function contact(): View
    {
        return view('legal.contact');
    }

    public function changelog(): View
    {
        $changelogs = Changelog::query()
            ->where('is_published', true)
            ->orderBy('display_order')
            ->orderByDesc('release_date')
            ->get();

        return view('pages.changelog', ['changelogs' => $changelogs]);
    }

    public function mobileChangelog(): View
    {
        $changelogs = \App\Models\MobileChangelog::query()
            ->where('is_published', true)
            ->orderBy('display_order')
            ->orderByDesc('release_date')
            ->get();

        return view('pages.mobile-changelog', ['changelogs' => $changelogs]);
    }
}
