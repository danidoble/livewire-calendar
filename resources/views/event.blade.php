@php
    $themes = ['red', 'orange', 'yellow', 'green', 'blue', 'purple'];
    $theme = in_array($event['theme'] ?? null, $themes, true) ? $event['theme'] : 'default';
    $time = $this->eventTime($event);
    $description = $event['description'] ?? '';
@endphp
<div
        @if($eventClickEnabled)
            wire:click.stop="openEvent('{{ $event['id'] }}', '{{ $eventMonth ?? $startsAt->format('Y-m') }}')"
        @endif
        title="{{ collect([$time, $event['title'], $description])->filter()->implode(' · ') }}"
        class="lwc-event lwc-{{ $theme }} {{ ($compact ?? false) ? 'lwc-compact' : '' }}">
    @if($time)
        <span class="lwc-event-time">{{ $time }}</span>
    @endif
    <span class="lwc-event-title">{{ $event['title'] }}</span>
    @if($description !== '')
        <span class="lwc-event-text">{{ $description }}</span>
    @endif
</div>
