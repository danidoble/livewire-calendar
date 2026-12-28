<div class="lwc-panel" wire:key="lwc-month-{{ $startsAt->format('Y-m') }}">
    <div class="lwc-row">
        @foreach($monthGrid->first() as $day)
            @unless($hideWeekends && $day->isWeekend())
                @include($dayOfWeekView, ['day' => $day])
            @endunless
        @endforeach
    </div>

    @foreach($monthGrid as $week)
        <div class="lwc-row">
            @foreach($week as $day)
                @unless($hideWeekends && $day->isWeekend())
                    @include($dayView, [
                        'componentId' => $componentId,
                        'day' => $day,
                        'dayInMonth' => $day->isSameMonth($startsAt),
                        'isToday' => $day->isToday(),
                        'events' => $getEventsForDay($day, $events),
                    ])
                @endunless
            @endforeach
        </div>
    @endforeach
</div>
