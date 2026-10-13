@php
    $ann = \App\Models\Announcement::active();
    $renderer = app(\App\Services\MarkdownSanitizer::class);
@endphp

@if ($ann)
    <div class="alert alert-info announcement-banner mb-4" role="note">
        <div class="announcement-banner-head">
            <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
            <strong>{{ $ann->title }}</strong>
        </div>
        <div class="announcement-banner-body">{!! $renderer->toHtml($ann->body) !!}</div>
    </div>
@endif