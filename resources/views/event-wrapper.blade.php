<div
        @if($dragAndDropEnabled)
            draggable="true"
            ondragstart="LivewireCalendar.start(event, '{{ $event['id'] }}', '{{ $eventMonth }}')"
        @endif
>
    @include($eventView, ['event' => $event])
</div>
