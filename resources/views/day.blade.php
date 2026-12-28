@php
    $visible = $events->count() > $maxEventsPerDay ? $events->take($maxEventsPerDay - 1) : $events;
    $hidden = $events->count() - $visible->count();
    $canOpenDay = in_array('day', $viewModes, true);
@endphp
<div
        @if($dragAndDropEnabled)
            ondragover="LivewireCalendar.over(event, '{{ $dragAndDropClasses }}')"
            ondragleave="LivewireCalendar.leave(event, '{{ $dragAndDropClasses }}')"
            ondrop="LivewireCalendar.drop(event, '{{ $componentId }}', {{ $day->year }}, {{ $day->month }}, {{ $day->day }}, '{{ $dragAndDropClasses }}')"
        @endif
        @if($dayClickEnabled)
            wire:click="onDayClick({{ $day->year }}, {{ $day->month }}, {{ $day->day }})"
        @endif
        class="lwc-cell {{ $dayInMonth ? '' : 'lwc-out' }} {{ $isToday ? 'lwc-today' : '' }} {{ $day->isWeekend() ? 'lwc-weekend' : '' }}">

    @if($canOpenDay)
        <button type="button" class="lwc-number" title="{{ $day->isoFormat('LL') }}"
                wire:click.stop="showDate('{{ $day->format('Y-m-d') }}')">{{ $day->day }}</button>
    @else
        <span class="lwc-number">{{ $day->day }}</span>
    @endif

    <div class="lwc-stack">
        @foreach($visible as $event)
            @include('livewire-calendar::event-wrapper', [
                'eventMonth' => $startsAt->format('Y-m'),
                'compact' => true,
            ])
        @endforeach

        @if($hidden > 0)
            @if($canOpenDay)
                <button type="button" class="lwc-more"
                        wire:click.stop="showDate('{{ $day->format('Y-m-d') }}')">{{ trans('livewire-calendar::messages.more', ['count' => $hidden]) }}</button>
            @else
                <span class="lwc-more">{{ trans('livewire-calendar::messages.more', ['count' => $hidden]) }}</span>
            @endif
        @endif
    </div>
</div>
