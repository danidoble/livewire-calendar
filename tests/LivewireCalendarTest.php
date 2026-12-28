<?php

uses(\Danidoble\LivewireCalendar\Tests\TestCase::class);
use Carbon\Carbon;
use Danidoble\LivewireCalendar\LivewireCalendar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Livewire\Features\SupportTesting\Testable;
use Livewire\LivewireManager;

function createComponent($parameters = []): Testable
{
    return app(LivewireManager::class)->test(LivewireCalendar::class, $parameters);
}

test('can build component', function () {
    //Arrange
    //Act
    $component = createComponent([]);

    //Assert
    expect($component)->not->toBeNull();
});

test('can navigate to next month', function () {
    //Arrange
    $component = createComponent([]);

    //Act
    $component->runAction('goToNextMonth');

    //Assert
    expect($component->get('startsAt'))->toEqual(today()->startOfMonth()->addMonthNoOverflow())
        ->and($component->get('endsAt'))->toEqual(today()->endOfMonth()->startOfDay()->addMonthNoOverflow());

});

test('can navigate to previous month', function () {
    //Arrange
    $component = createComponent([]);

    //Act
    $component->runAction('goToPreviousMonth');

    //Assert
    expect($component->get('startsAt'))->toEqual(today()->startOfMonth()->subMonthNoOverflow())
        ->and($component->get('endsAt'))->toEqual(today()->endOfMonth()->startOfDay()->subMonthNoOverflow());

});

test('can navigate to current month', function () {
    //Arrange
    $component = createComponent([]);

    $component->runAction('goToPreviousMonth');
    $component->runAction('goToPreviousMonth');
    $component->runAction('goToPreviousMonth');

    //Act
    $component->runAction('goToCurrentMonth');

    //Assert
    expect($component->get('startsAt'))->toEqual(today()->startOfMonth())
        ->and($component->get('endsAt'))->toEqual(today()->endOfMonth()->startOfDay());

});

class MonthlyEventsCalendar extends LivewireCalendar
{
    public array $log = [];

    // Same contract as real components: only the month in startsAt, ids restarting at 1
    public function events(): Collection
    {
        $dates = ['2026-12-28', '2026-12-31', '2027-01-01'];

        return collect($dates)
            ->map(fn ($date) => Carbon::parse($date))
            ->filter(fn ($date) => $date->isSameMonth($this->startsAt))
            ->values()
            ->map(fn ($date, $i) => ['id' => $i + 1, 'title' => 'E-'.$date->format('Y-m-d'), 'date' => $date]);
    }

    public function onEventClick($eventId)
    {
        $this->log[] = $this->events()->firstWhere('id', $eventId)['title'];
    }

    public function onEventDropped($eventId, $year, $month, $day)
    {
        $this->log[] = $this->events()->firstWhere('id', $eventId)['title']." > $year-$month-$day";
    }
}

function monthlyCalendar(): Testable
{
    Carbon::setTestNow('2026-12-28 10:00:00');

    return app(LivewireManager::class)->test(MonthlyEventsCalendar::class, ['defaultHeading' => true]);
}

afterEach(fn () => Carbon::setTestNow());

test('month view only shows its own month', function () {
    monthlyCalendar()->assertSee('E-2026-12-31')->assertDontSee('E-2027-01-01');
});

test('week view includes the events of both months it touches', function () {
    monthlyCalendar()->call('setViewMode', 'week')
        ->assertSee('27 Dec – 2 Jan 2027')
        ->assertSee('E-2026-12-28')
        ->assertSee('E-2027-01-01');
});

test('events are resolved in their own month and the calendar stays put', function () {
    $component = monthlyCalendar()->call('setViewMode', 'week')
        ->call('openEvent', '1', '2027-01')
        ->call('openEvent', '1', '2026-12')
        ->call('dropEvent', '1', '2027-01', 2026, 12, 30);

    expect($component->get('log'))->toBe(['E-2027-01-01', 'E-2026-12-28', 'E-2027-01-01 > 2026-12-30'])
        ->and($component->get('startsAt')->format('Y-m-d'))->toBe('2026-12-01');
});

test('navigation moves by the unit of the active view', function (string $mode, string $next) {
    $component = monthlyCalendar()->call('setViewMode', $mode)->call('goToNext');
    expect($component->get('cursor'))->toBe($next)
        ->and($component->get('startsAt')->format('Y-m'))->toBe(substr($next, 0, 7));

    $component->call('goToToday');
    expect($component->get('cursor'))->toBe('2026-12-28');
})->with([
    ['day', '2026-12-29'],
    ['week', '2027-01-04'],
    ['month', '2027-01-01'],
    ['year', '2027-12-28'],
]);

test('day and year views render', function () {
    monthlyCalendar()->call('showDate', '2027-01-01')->assertSet('viewMode', 'day')->assertSee('E-2027-01-01')
        ->call('goToNext')->assertSee('No events')
        ->call('setViewMode', 'year')->assertSee('2027')->assertSee('September');
});

test('unknown views and invalid dates are ignored', function () {
    monthlyCalendar()->call('setViewMode', 'decade')->call('showDate', 'nope')
        ->assertSet('viewMode', 'month')->assertSet('cursor', '2026-12-28');
});

test('timed multi day events cover their first and last day', function () {
    $calendar = new LivewireCalendar;
    $events = collect([['id' => 1, 'title' => 'x', 'date' => '2026-12-28 09:00', 'end' => '2026-12-30 18:00', 'multiDay' => true]]);
    $on = fn ($day) => $calendar->getEventsForDay(Carbon::parse($day), $events)->count();

    expect([$on('2026-12-27'), $on('2026-12-28'), $on('2026-12-30'), $on('2026-12-31')])->toBe([0, 1, 1, 0]);
});

test('the scripts directive is rendered at runtime, not while compiling', function () {
    expect(Blade::compileString('@livewireCalendarScripts'))->toStartWith('<?php')
        ->and(Blade::render('@livewireCalendarScripts'))->toContain('onLivewireCalendarEventDrop');
});

test('attributes never leak into the visible text', function (string $mode) {
    $html = monthlyCalendar()->call('setViewMode', $mode)->html();

    expect($html)->toContain('ondrop=')
        ->and(strip_tags($html))->not->toContain('ondrag')
        ->and(strip_tags($html))->not->toContain('wire:click')
        ->and(preg_match('/<[a-z][^<>]*<!--/', $html))->toBe(0);
})->with(['month', 'week']);
