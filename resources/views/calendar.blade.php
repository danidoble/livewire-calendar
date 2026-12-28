<div
        class="lwc"
        @if($pollMillis !== null && $pollAction !== null)
            wire:poll.{{ $pollMillis }}ms="{{ $pollAction }}"
        @elseif($pollMillis !== null)
            wire:poll.{{ $pollMillis }}ms
        @endif
>
    @include('livewire-calendar::assets')

    <div>
        @includeIf($beforeCalendarView)
    </div>

    <div class="lwc-body" wire:loading.class="lwc-busy"
         wire:target="setViewMode, showDate, goToPrevious, goToNext, goToToday, goToPreviousMonth, goToNextMonth">
        @if($viewMode === 'month')
            @include('livewire-calendar::month')
        @elseif($viewMode === 'year')
            @include('livewire-calendar::year')
        @elseif($viewMode === 'week')
            @include('livewire-calendar::week')
        @else
            @include('livewire-calendar::single-day')
        @endif
    </div>

    <div>
        @includeIf($afterCalendarView)
    </div>
</div>
