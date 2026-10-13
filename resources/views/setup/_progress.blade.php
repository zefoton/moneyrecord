@php
    $steps = App\Support\SetupProgress::STEPS;
    $current = $progress['current'];
@endphp

{{-- Progress is derived from real account data (SetupProgress), not a session
     counter, so it always agrees with what RequireOnboarding would enforce. --}}
<ol class="setup-steps" aria-label="Progres setup">
    @foreach ($steps as $number => $step)
        @php
            $state = $number < $current ? 'done' : ($number === $current ? 'current' : 'todo');
        @endphp
        <li class="setup-step is-{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="setup-step-dot">
                @if ($state === 'done')
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    <span class="sr-only">Selesai</span>
                @else
                    {{ $number }}
                @endif
            </span>
            <span class="setup-step-label">{{ $step['label'] }}</span>
        </li>
    @endforeach
</ol>

{{-- Width comes from a class, not an inline style attribute: this repo bans
     inline styles, and the wizard only ever has four discrete values. --}}
<div class="setup-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
     aria-valuenow="{{ $progress['percent'] }}" aria-label="Progres setup">
    <span class="setup-progress-bar w-setup-{{ $progress['percent'] }}"></span>
</div>