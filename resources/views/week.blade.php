@php($days = $this->weekDays())
<div class="lwc-panel lwc-week" style="--lwc-cols: {{ $days->count() }}" wire:key="lwc-week-{{ $days->first()->format('Y-m-d') }}">
    @foreach($days as $day)
        @php($dayEvents = $getEventsForDate($day))
        <section
                @if($dragAndDropEnabled)
                    ondragover="LivewireCalendar.over(event, '{{ $dragAndDropClasses }}')"
                    ondragleave="LivewireCalendar.leave(event, '{{ $dragAndDropClasses }}')"
                    ondrop="LivewireCalendar.drop(event, '{{ $componentId }}', {{ $day->year }}, {{ $day->month }}, {{ $day->day }}, '{{ $dragAndDropClasses }}')"
                @endif
                @if($dayClickEnabled)
                    wire:click="onDayClick({{ $day->year }}, {{ $day->month }}, {{ $day->day }})"
                @endif
                class="lwc-column {{ $day->isToday() ? 'lwc-today' : '' }} {{ $day->isWeekend() ? 'lwc-weekend' : '' }}">
            <header class="lwc-column-head">
                <span>{{ \Illuminate\Support\Str::ucfirst($day->shortDayName) }}</span>
                @if(in_array('day', $viewModes, true))
                    <button type="button" class="lwc-number" title="{{ $day->isoFormat('LL') }}"
                            wire:click.stop="showDate('{{ $day->format('Y-m-d') }}')">{{ $day->day }}</button>
                @else
                    <span class="lwc-number">{{ $day->day }}</span>
                @endif
            </header>
            <div class="lwc-stack lwc-scroll">
                @foreach($dayEvents as $event)
                    @include('livewire-calendar::event-wrapper', ['eventMonth' => $day->format('Y-m'), 'compact' => false])
                @endforeach
            </div>
        </section>
    @endforeach
</div>
