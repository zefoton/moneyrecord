@php
    $zfGithubUrl = (string) \App\Models\Setting::get('opensource.github_url', 'https://github.com/zefoton-technologies/moneyrecord');
    $zfShowGithub = (bool) \App\Models\Setting::get('opensource.show_navbar', true);
    $zfRepoLabel = (string) \App\Models\Setting::get('opensource.repo_label', 'GitHub');
@endphp
<div class="zf-nav-actions flex items-center gap-2 flex-shrink-0">
    <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer" class="zf-donate-btn zf-nav-btn-compact" aria-label="Donasi" title="Donasi">
        <i class="fa-solid fa-heart" aria-hidden="true"></i>
        <span class="zf-nav-label">Donasi</span>
    </a>
    @if ($zfShowGithub && $zfGithubUrl !== '')
        <a href="{{ $zfGithubUrl }}" target="_blank" rel="noopener noreferrer" class="zf-github-btn zf-nav-btn-compact" aria-label="Repositori {{ $zfRepoLabel }}" title="{{ $zfRepoLabel }}">
            <i class="fa-brands fa-github" aria-hidden="true"></i>
            <span class="zf-nav-label">{{ $zfRepoLabel }}</span>
        </a>
    @endif
</div>
