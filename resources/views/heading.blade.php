<div class="lwc-toolbar">
    <div class="lwc-nav">
        <button type="button" class="lwc-button" wire:click="goToToday">{{ trans('livewire-calendar::messages.today') }}</button>
        <button type="button" class="lwc-button lwc-arrow" wire:click="goToPrevious"
                aria-label="{{ trans('livewire-calendar::messages.prev') }}">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg>
        </button>
        <button type="button" class="lwc-button lwc-arrow" wire:click="goToNext"
                aria-label="{{ trans('livewire-calendar::messages.next') }}">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5l5 5-5 5"/></svg>
        </button>
    </div>

    <h2 class="lwc-heading" aria-live="polite">{{ $this->heading() }}</h2>

    @if(count($viewModes) > 1)
        <div class="lwc-switch" role="group" aria-label="{{ trans('livewire-calendar::messages.views') }}">
            @foreach($viewModes as $mode)
                <button type="button" wire:click="setViewMode('{{ $mode }}')"
                        aria-pressed="{{ $viewMode === $mode ? 'true' : 'false' }}">{{ trans('livewire-calendar::messages.'.$mode) }}</button>
            @endforeach
        </div>
    @endif
</div>
