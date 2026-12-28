<?php

namespace Danidoble\LivewireCalendar;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class LivewireCalendar extends Component
{
    public Carbon $startsAt;

    public Carbon $endsAt;

    public Carbon|CarbonInterface $gridStartsAt;

    public Carbon|CarbonInterface $gridEndsAt;

    public ?int $weekStartsAt = null;

    public ?int $weekEndsAt = null;

    public ?string $calendarView = null;

    public ?string $dayView = null;

    public ?string $eventView = null;

    public ?string $dayOfWeekView = null;

    public ?string $dragAndDropClasses = null;

    public ?string $beforeCalendarView = null;

    public ?string $afterCalendarView = null;

    public ?int $pollMillis = null;

    public ?string $pollAction = null;

    public bool $dragAndDropEnabled = true;

    public bool $dayClickEnabled = true;

    public bool $eventClickEnabled = true;

    public bool $hideWeekends = false;

    public bool $defaultHeading = false;

    /** Active view: day, week, month or year. */
    public string $viewMode = 'month';

    /** Views offered in the toolbar, in display order. */
    public array $viewModes = ['day', 'week', 'month', 'year'];

    /** Focused day (Y-m-d). startsAt/endsAt always hold the month it belongs to. */
    #[Locked]
    public string $cursor = '';

    /** Events listed per day in the month view before collapsing into "+N more". */
    public int $maxEventsPerDay = 3;

    protected array $casts = [
        'startsAt' => 'date',
        'endsAt' => 'date',
        'gridStartsAt' => 'date',
        'gridEndsAt' => 'date',
    ];

    public function mount(
        $initialYear = null,
        $initialMonth = null,
        $weekStartsAt = null,
        $calendarView = null,
        $dayView = null,
        $eventView = null,
        $dayOfWeekView = null,
        $dragAndDropClasses = null,
        $beforeCalendarView = null,
        $afterCalendarView = null,
        $pollMillis = null,
        $pollAction = null,
        $dragAndDropEnabled = true,
        $dayClickEnabled = true,
        $eventClickEnabled = true,
        $hideWeekends = false,
        $defaultHeading = false,
        $extras = []): void
    {
        $this->weekStartsAt = $weekStartsAt ?? Carbon::SUNDAY;
        $this->weekEndsAt = $this->weekStartsAt == Carbon::SUNDAY
            ? Carbon::SATURDAY
            : collect([0, 1, 2, 3, 4, 5, 6])->get($this->weekStartsAt + 6 - 7);

        $initialYear = $initialYear ?? Carbon::today()->year;
        $initialMonth = $initialMonth ?? Carbon::today()->month;

        $this->startsAt = Carbon::createFromDate($initialYear, $initialMonth, 1)->startOfDay();
        $this->endsAt = $this->startsAt->clone()->endOfMonth()->startOfDay();

        $this->calculateGridStartsEnds();
        $this->syncCursorWithMonth();

        if (! in_array($this->viewMode, $this->viewModes, true)) {
            $this->viewMode = 'month';
        }

        $this->defaultHeading = $defaultHeading ?? false;

        $this->setupViews($calendarView, $dayView, $eventView, $dayOfWeekView, $beforeCalendarView, $afterCalendarView);

        $this->setupPoll($pollMillis, $pollAction);

        $this->dragAndDropEnabled = $dragAndDropEnabled;
        $this->dragAndDropClasses = $dragAndDropClasses ?? 'lwc-drop';

        $this->dayClickEnabled = $dayClickEnabled;
        $this->eventClickEnabled = $eventClickEnabled;

        $this->hideWeekends = $hideWeekends;

        $this->afterMount($extras);
    }

    public function afterMount($extras = [])
    {
        //
    }

    public function setupViews($calendarView = null,
        $dayView = null,
        $eventView = null,
        $dayOfWeekView = null,
        $beforeCalendarView = null,
        $afterCalendarView = null): void
    {
        $this->calendarView = $calendarView ?? 'livewire-calendar::calendar';
        $this->dayView = $dayView ?? 'livewire-calendar::day';
        $this->eventView = $eventView ?? 'livewire-calendar::event';
        $this->dayOfWeekView = $dayOfWeekView ?? 'livewire-calendar::day-of-week';

        $this->beforeCalendarView = $beforeCalendarView ?? null;

        if ($this->defaultHeading && $this->beforeCalendarView === null) {
            $this->beforeCalendarView = 'livewire-calendar::heading';
        }

        $this->afterCalendarView = $afterCalendarView ?? null;
    }

    public function setupPoll($pollMillis, $pollAction): void
    {
        $this->pollMillis = $pollMillis;
        $this->pollAction = $pollAction;
    }

    public function goToPreviousMonth(): void
    {
        $this->startsAt->subMonthNoOverflow()->startOfMonth()->startOfDay();
        $this->endsAt->subMonthNoOverflow()->endOfMonth()->startOfDay();

        $this->calculateGridStartsEnds();
        $this->syncCursorWithMonth();
    }

    public function goToNextMonth(): void
    {
        $this->startsAt->addMonthNoOverflow()->startOfMonth()->startOfDay();
        $this->endsAt->addMonthNoOverflow()->endOfMonth()->startOfDay();

        $this->calculateGridStartsEnds();
        $this->syncCursorWithMonth();
    }

    public function goToCurrentMonth(): void
    {
        $this->startsAt = Carbon::today()->startOfMonth()->startOfDay();
        $this->endsAt = $this->startsAt->clone()->endOfMonth()->startOfDay();

        $this->calculateGridStartsEnds();
        $this->syncCursorWithMonth();
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, $this->viewModes, true)) {
            $this->viewMode = $mode;
        }
    }

    public function goToPrevious(): void
    {
        $this->move(-1);
    }

    public function goToNext(): void
    {
        $this->move(1);
    }

    public function goToToday(): void
    {
        $this->focusDate(Carbon::today());
    }

    /** Focus a date (Y-m-d) and open it in the given view. */
    public function showDate(string $date, string $mode = 'day'): void
    {
        if (! Carbon::hasFormat($date, 'Y-m-d')) {
            return;
        }

        $this->focusDate(Carbon::createFromFormat('!Y-m-d', $date));
        $this->setViewMode($mode);
    }

    protected function move(int $step): void
    {
        $date = $this->cursorDate();

        match ($this->viewMode) {
            'day' => $this->focusDate($date->addDays($step)),
            'week' => $this->focusDate($date->addWeeks($step)),
            'year' => $this->focusDate($date->addYearsNoOverflow($step)),
            default => $step > 0 ? $this->goToNextMonth() : $this->goToPreviousMonth(),
        };
    }

    protected function focusDate(Carbon $date): void
    {
        $this->cursor = $date->format('Y-m-d');
        $this->setMonth($date);
    }

    protected function cursorDate(): Carbon
    {
        return $this->cursor !== ''
            ? Carbon::createFromFormat('!Y-m-d', $this->cursor)
            : $this->startsAt->clone();
    }

    protected function setMonth(Carbon $date): void
    {
        $this->startsAt = $date->clone()->startOfMonth()->startOfDay();
        $this->endsAt = $this->startsAt->clone()->endOfMonth()->startOfDay();

        $this->calculateGridStartsEnds();
    }

    protected function syncCursorWithMonth(): void
    {
        $today = Carbon::today();

        $this->cursor = ($today->isSameMonth($this->startsAt) ? $today : $this->startsAt)->format('Y-m-d');
    }

    /**
     * Run a callback as if the calendar were on another month (Y-m), then restore it.
     *
     * events() only knows about the month in startsAt/endsAt, and components usually number
     * their events per month, so both reading and resolving an event need its month.
     */
    protected function withinMonth(string $month, callable $callback): mixed
    {
        $current = $this->startsAt->clone();

        if ($month === $current->format('Y-m') || ! Carbon::hasFormat($month, 'Y-m')) {
            return $callback();
        }

        $this->setMonth(Carbon::createFromFormat('!Y-m', $month));

        try {
            return $callback();
        } finally {
            $this->setMonth($current);
        }
    }

    /** Resolve a click on an event that belongs to the given month (Y-m). */
    public function openEvent($eventId, string $month): void
    {
        if ($this->eventClickEnabled) {
            $this->withinMonth($month, fn () => $this->onEventClick($eventId));
        }
    }

    /** Resolve a drop of an event that belongs to the given month (Y-m). */
    public function dropEvent($eventId, string $month, $year, $toMonth, $day): void
    {
        if ($this->dragAndDropEnabled) {
            $this->withinMonth($month, fn () => $this->onEventDropped($eventId, $year, $toMonth, $day));
        }
    }

    /** Days shown by the week view. */
    public function weekDays(): Collection
    {
        $start = $this->cursorDate()->startOfWeek($this->weekStartsAt);

        return collect(range(0, 6))
            ->map(fn (int $offset) => $start->clone()->addDays($offset))
            ->reject(fn (Carbon $day) => $this->hideWeekends && $day->isWeekend())
            ->values();
    }

    /** The twelve months of the year view, each one a list of weeks. */
    public function yearGrid(): Collection
    {
        return collect(range(1, 12))->map(function (int $month) {
            $first = Carbon::create($this->startsAt->year, $month)->startOfDay();
            $day = $first->clone()->startOfWeek($this->weekStartsAt);
            $last = $first->clone()->endOfMonth()->endOfWeek($this->weekEndsAt);
            $days = collect();

            while ($day->lessThanOrEqualTo($last)) {
                $days->push($day->clone());
                $day->addDay();
            }

            return ['month' => $first, 'days' => $days];
        });
    }

    public function heading(): string
    {
        $date = $this->cursorDate();

        if ($this->viewMode === 'week') {
            $start = $date->clone()->startOfWeek($this->weekStartsAt);

            return $start->isoFormat('D MMM').' – '.$start->clone()->addDays(6)->isoFormat('D MMM YYYY');
        }

        return Str::ucfirst(match ($this->viewMode) {
            'day' => $date->isoFormat('dddd, LL'),
            'year' => (string) $this->startsAt->year,
            default => $this->startsAt->monthName.' '.$this->startsAt->year,
        });
    }

    /** Time or date range label of an event; null when it lasts all day. */
    public function eventTime(array $event): ?string
    {
        $start = Carbon::parse($event['date']);
        $end = isset($event['end']) ? Carbon::parse($event['end']) : null;

        if ($end !== null && ($event['multiDay'] ?? false) === true) {
            return $start->isoFormat('D MMM').' – '.$end->isoFormat('D MMM');
        }

        if ($start->format('H:i') === '00:00') {
            return null;
        }

        // Components use the end of the day to say "no end time"
        return $end === null || $end->format('H:i') === '23:59' || $end->lessThanOrEqualTo($start)
            ? $start->format('H:i')
            : $start->format('H:i').' – '.$end->format('H:i');
    }

    /** Events per month (Y-m) for every month the current view touches. */
    protected function eventsByMonth(): Collection
    {
        $current = $this->startsAt->format('Y-m');

        $months = match ($this->viewMode) {
            'week' => $this->weekDays()->map(fn (Carbon $day) => $day->format('Y-m'))->unique(),
            'year' => collect(range(1, 12))->map(fn (int $month) => sprintf('%04d-%02d', $this->startsAt->year, $month)),
            default => collect([$current]),
        };

        // The focused month goes last: events() may leave state behind in the component
        return $months->reject(fn (string $month) => $month === $current)
            ->push($current)
            ->mapWithKeys(fn (string $month) => [
                $month => $this->withinMonth($month, fn () => $this->events()),
            ]);
    }

    public function toggleWeekends(): void
    {
        $this->hideWeekends = ! $this->hideWeekends;
    }

    public function calculateGridStartsEnds(): void
    {
        $this->gridStartsAt = $this->startsAt->clone()->startOfWeek($this->weekStartsAt);
        $this->gridEndsAt = $this->endsAt->clone()->endOfWeek($this->weekEndsAt);
    }

    /**
     * @throws Exception
     */
    public function monthGrid(): Collection
    {
        $firstDayOfGrid = $this->gridStartsAt;
        $lastDayOfGrid = $this->gridEndsAt;

        // this breaks the calendar when the month has 6 weeks
        //        $numbersOfWeeks = $lastDayOfGrid->diffInWeeks($firstDayOfGrid) + 1;
        //        $days = $lastDayOfGrid->diffInDays($firstDayOfGrid) + 1;
        //        if ($days % 7 != 0) {
        //            throw new Exception('Livewire Calendar not correctly configured. Check initial inputs.');
        //        }

        $monthGrid = collect();
        $currentDay = $firstDayOfGrid->clone();

        while (! $currentDay->greaterThan($lastDayOfGrid)) {
            $monthGrid->push($currentDay->clone());
            $currentDay->addDay();
        }

        $monthGrid = $monthGrid->chunk(7);
        // this breaks the calendar when the month has 6 weeks
        //        if ($numbersOfWeeks != $monthGrid->count()) {
        //            throw new Exception('Livewire Calendar calculated wrong number of weeks. Sorry :(');
        //        }

        return $monthGrid;
    }

    public function events(): Collection
    {
        return collect();
    }

    public function getEventsForDay($day, Collection $events): Collection
    {
        return $events->filter(function ($event) use ($day) {
            if (isset($event['multiDay']) && $event['multiDay'] === true) {
                return $day->between(
                    Carbon::parse($event['date'])->startOfDay(),
                    Carbon::parse($event['end'])->endOfDay()
                );
            }

            return Carbon::parse($event['date'])->isSameDay($day);
        });
    }

    public function onDayClick($year, $month, $day)
    {
        //
    }

    public function onEventClick($eventId)
    {
        //
    }

    public function onEventDropped($eventId, $year, $month, $day)
    {
        //
    }

    /**
     * @throws Exception
     */
    public function render(): Factory|View|\Illuminate\Contracts\View\View
    {
        $eventsByMonth = $this->eventsByMonth();
        $events = $eventsByMonth->get($this->startsAt->format('Y-m'));

        return view($this->calendarView)
            ->with([
                'componentId' => $this->getId(),
                'monthGrid' => $this->monthGrid(),
                'events' => $events,
                'getEventsForDay' => function ($day) use ($events) {
                    return $this->getEventsForDay($day, $events);
                },
                'getEventsForDate' => function (Carbon $day) use ($eventsByMonth) {
                    return $this->getEventsForDay($day, $eventsByMonth->get($day->format('Y-m'), collect()))
                        ->sortBy(fn ($event) => Carbon::parse($event['date'])->format('H:i'))
                        ->values();
                },
            ]);
    }

    /**
     * @throws Throwable
     */
    public function scripts(): string
    {
        return view('livewire-calendar::Components.scripts')->render();
    }
}
