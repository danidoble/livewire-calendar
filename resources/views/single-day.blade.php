@php
    $day = \Carbon\Carbon::createFromFormat('!Y-m-d', $cursor);
    $groups = $getEventsForDate($day)->groupBy(
        fn ($event) => ($event['multiDay'] ?? false) === true ? '' : \Illuminate\Support\Str::before((string) $this->eventTime($event), ' ')
    );
@endphp
<div
        @if($dayClickEnabled)
            wire:click="onDayClick({{ $day->year }}, {{ $day->month }}, {{ $day->day }})"
        @endif
        class="lwc-panel lwc-day" wire:key="lwc-day-{{ $cursor }}">
    @forelse($groups->sortKeys() as $hour => $dayEvents)
        <div class="lwc-slot">
            <div class="lwc-hour">{{ $hour === '' ? trans('livewire-calendar::messages.all_day') : $hour }}</div>
            <div class="lwc-cards">
                @foreach($dayEvents as $event)
                    @include($eventView, ['event' => $event, 'eventMonth' => $day->format('Y-m'), 'compact' => false])
                @endforeach
            </div>
        </div>
    @empty
        <p class="lwc-empty">{{ trans('livewire-calendar::messages.no_events') }}</p>
    @endforelse
</div>
