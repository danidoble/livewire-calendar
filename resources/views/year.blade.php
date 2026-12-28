<div class="lwc-year" wire:key="lwc-year-{{ $startsAt->year }}">
    @foreach($this->yearGrid() as $item)
        <section class="lwc-panel lwc-mini">
            <button type="button" class="lwc-mini-title"
                    wire:click="showDate('{{ $item['month']->format('Y-m-d') }}', 'month')">{{ \Illuminate\Support\Str::ucfirst($item['month']->monthName) }}</button>
            <div class="lwc-mini-grid">
                @foreach($item['days']->take(7) as $day)
                    <span class="lwc-mini-weekday">{{ \Illuminate\Support\Str::upper(mb_substr($day->minDayName, 0, 1)) }}</span>
                @endforeach
                @foreach($item['days'] as $day)
                    @if($day->isSameMonth($item['month']))
                        @php
                            $dayEvents = $getEventsForDate($day);
                            $count = $dayEvents->count();
                            $colors = $dayEvents->pluck('theme')->map(fn ($theme) => in_array($theme, ['red', 'orange', 'yellow', 'green', 'blue', 'purple'], true) ? $theme : 'default')->unique()->take(3);
                        @endphp
                        <button type="button" class="lwc-mini-day {{ $day->isToday() ? 'lwc-today' : '' }}"
                                title="{{ $day->isoFormat('LL') }}{{ $count ? ' · '.$count.' '.trans('livewire-calendar::messages.'.($count === 1 ? 'event' : 'events')) : '' }}"
                                wire:click="showDate('{{ $day->format('Y-m-d') }}')">
                            <span>{{ $day->day }}</span>
                            <span class="lwc-dots">@foreach($colors as $color)<i class="lwc-{{ $color }}"></i>@endforeach</span>
                        </button>
                    @else
                        <span></span>
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach
</div>
