@assets
<style>
    .lwc {
        --lwc-bg: #fff; --lwc-soft: #fafafa; --lwc-hover: #f5f5f5; --lwc-line: #e5e5e5;
        --lwc-text: #171717; --lwc-muted: #737373; --lwc-accent: #4f46e5; --lwc-thumb: #d4d4d4; --lwc-ink: 55%;
        color: var(--lwc-text); font-size: .875rem; line-height: 1.25rem;
    }
    .dark .lwc {
        --lwc-bg: #0a0a0a; --lwc-soft: #121212; --lwc-hover: #1c1c1c; --lwc-line: #262626;
        --lwc-text: #f5f5f5; --lwc-muted: #a3a3a3; --lwc-accent: #6366f1; --lwc-thumb: #404040; --lwc-ink: 45%;
    }
    .lwc *, .lwc *::before { box-sizing: border-box; }
    :where(.lwc) button { font: inherit; color: inherit; cursor: pointer; }
    .lwc button:focus-visible { outline: 2px solid var(--lwc-accent); outline-offset: 2px; }

    /* Thin scrollbars: long week columns and whatever container scrolls the calendar */
    .lwc-scroll { overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--lwc-thumb) transparent; }
    *:has(.lwc) { scrollbar-width: thin; scrollbar-color: #d4d4d4 transparent; }
    .dark *:has(.lwc), .dark:has(.lwc) { scrollbar-color: #404040 transparent; }

    .lwc-red { --lwc-c: #ef4444; } .lwc-orange { --lwc-c: #f97316; } .lwc-yellow { --lwc-c: #eab308; }
    .lwc-green { --lwc-c: #22c55e; } .lwc-blue { --lwc-c: #3b82f6; } .lwc-purple { --lwc-c: #a855f7; }
    .lwc-default { --lwc-c: #6366f1; }

    .lwc-toolbar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: .75rem; padding: 1rem 0; }
    .lwc-nav { display: flex; gap: .375rem; }
    .lwc-heading { font-size: 1.25rem; line-height: 1.75rem; font-weight: 600; text-align: center; }
    .lwc-button { height: 2.25rem; padding: 0 .875rem; border: 1px solid var(--lwc-line); border-radius: .5rem; background: var(--lwc-bg); font-weight: 500; transition: background .15s; }
    .lwc-button:hover { background: var(--lwc-hover); }
    .lwc-arrow { width: 2.25rem; padding: 0; display: grid; place-items: center; }
    .lwc-arrow svg { width: 1.125rem; height: 1.125rem; }
    .lwc-switch { justify-self: end; display: flex; padding: .1875rem; border-radius: .625rem; background: var(--lwc-hover); }
    .lwc-switch button { height: 1.875rem; padding: 0 .875rem; border-radius: .4375rem; color: var(--lwc-muted); font-weight: 500; transition: background .15s, color .15s; }
    .lwc-switch button:hover { color: var(--lwc-text); }
    .lwc-switch button[aria-pressed="true"] { background: var(--lwc-bg); color: var(--lwc-text); box-shadow: 0 1px 3px rgb(0 0 0 / .15); }
    .dark .lwc-switch button[aria-pressed="true"] { background: #333; }

    .lwc-body { transition: opacity .15s; }
    .lwc-busy { opacity: .5; pointer-events: none; }
    .lwc-panel { background: var(--lwc-bg); border: 1px solid var(--lwc-line); border-radius: .75rem; overflow: hidden; }

    /* Month */
    .lwc-row { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); }
    .lwc-weekday { padding: .625rem .5rem; text-align: center; font-size: .75rem; font-weight: 500; color: var(--lwc-muted); background: var(--lwc-soft); }
    .lwc-short { display: none; }
    .lwc-cell { min-width: 0; min-height: 8.5rem; padding: .375rem; border-top: 1px solid var(--lwc-line); border-left: 1px solid var(--lwc-line); transition: background .15s; }
    .lwc-cell:first-child, .lwc-column:first-child { border-left: 0; }
    .lwc-cell[wire\:click], .lwc-column[wire\:click], .lwc-day[wire\:click] { cursor: pointer; }
    .lwc-weekend { background: var(--lwc-soft); }
    .lwc-cell[wire\:click]:hover { background: var(--lwc-hover); }
    .lwc-out .lwc-number { color: var(--lwc-muted); opacity: .55; }
    .lwc-number { display: grid; place-items: center; min-width: 1.75rem; height: 1.75rem; padding: 0 .25rem; border-radius: 999px; font-size: .8125rem; font-weight: 500; }
    button.lwc-number:hover { background: var(--lwc-line); }
    .lwc .lwc-today .lwc-number, .lwc .lwc-mini-day.lwc-today > span:first-child { background: var(--lwc-accent); color: #fff; opacity: 1; }
    .lwc-stack { display: grid; grid-template-columns: minmax(0, 1fr); align-content: start; gap: .25rem; margin-top: .25rem; }
    .lwc-more { justify-self: start; padding: 0 .375rem; border-radius: .25rem; font-size: .75rem; color: var(--lwc-muted); }
    button.lwc-more:hover { color: var(--lwc-text); background: var(--lwc-line); }
    .lwc-drop { box-shadow: inset 0 0 0 2px var(--lwc-accent); }

    /* Events */
    .lwc-event { display: grid; gap: .125rem; padding: .5rem .625rem; border-radius: .5rem; border-left: 3px solid var(--lwc-c); background: color-mix(in srgb, var(--lwc-c) 13%, var(--lwc-bg)); font-size: .8125rem; line-height: 1.125rem; overflow-wrap: anywhere; transition: background .15s; }
    .lwc-event[wire\:click\.stop] { cursor: pointer; }
    .lwc-event:hover { background: color-mix(in srgb, var(--lwc-c) 24%, var(--lwc-bg)); }
    .lwc-event-title { font-weight: 600; color: color-mix(in srgb, var(--lwc-c) var(--lwc-ink), var(--lwc-text)); }
    .lwc-event-text, .lwc-event-time { font-size: .75rem; line-height: 1rem; }
    .lwc-event-time { color: var(--lwc-muted); font-variant-numeric: tabular-nums; }
    .lwc-compact { display: block; padding: .125rem .375rem; border-radius: .3125rem; font-size: .75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* Week */
    .lwc-week { display: grid; grid-template-columns: repeat(var(--lwc-cols, 7), minmax(0, 1fr)); }
    .lwc-column { min-width: 0; min-height: 24rem; border-left: 1px solid var(--lwc-line); }
    .lwc-column-head { display: grid; justify-items: center; gap: .125rem; padding: .625rem .5rem; border-bottom: 1px solid var(--lwc-line); font-size: .75rem; color: var(--lwc-muted); }
    .lwc-column-head .lwc-number { min-width: 2.25rem; height: 2.25rem; font-size: 1.125rem; color: var(--lwc-text); }
    .lwc-column .lwc-stack { margin: 0; padding: .5rem; max-height: 65vh; }

    /* Day */
    .lwc-day { min-height: 20rem; }
    .lwc-slot { display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); gap: 1rem; padding: 1rem; }
    .lwc-slot + .lwc-slot { border-top: 1px solid var(--lwc-line); }
    .lwc-hour { padding-top: .5rem; font-size: .8125rem; color: var(--lwc-muted); font-variant-numeric: tabular-nums; }
    .lwc-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(16rem, 100%), 1fr)); gap: .5rem; }
    .lwc-empty { padding: 8rem 1rem; text-align: center; color: var(--lwc-muted); }

    /* Year */
    .lwc-year { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .lwc-mini { padding: .75rem; }
    .lwc-mini-title { padding: .125rem .5rem; margin-bottom: .375rem; border-radius: .375rem; font-weight: 600; }
    .lwc-mini-title:hover { background: var(--lwc-hover); }
    .lwc-mini-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); text-align: center; font-size: .75rem; }
    .lwc-mini-weekday { padding: .25rem 0; color: var(--lwc-muted); }
    .lwc-mini-day { display: grid; justify-items: center; gap: .0625rem; padding: .125rem 0; border-radius: .375rem; }
    .lwc-mini-day:hover { background: var(--lwc-hover); }
    .lwc-mini-day > span:first-child { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 999px; }
    .lwc-dots { display: flex; gap: .125rem; height: .25rem; }
    .lwc-dots i { width: .25rem; height: .25rem; border-radius: 999px; background: var(--lwc-c); }

    @media (max-width: 1279px) { .lwc-year { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 1023px) {
        .lwc-year { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .lwc-toolbar { grid-template-columns: 1fr auto; }
        .lwc-heading { grid-column: 1 / -1; grid-row: 1; text-align: left; }
    }
    @media (max-width: 767px) {
        .lwc-toolbar { grid-template-columns: minmax(0, 1fr) auto; padding: .75rem; }
        .lwc-heading { grid-column: 1; font-size: 1.0625rem; line-height: 1.5rem; }
        .lwc-nav { grid-column: 2; grid-row: 1; }
        .lwc-switch { grid-column: 1 / -1; justify-self: stretch; }
        .lwc-switch button { flex: 1; padding: 0 .25rem; }
        .lwc-long { display: none; }
        .lwc-short { display: inline; }
        .lwc-cell { min-height: 4.5rem; padding: .25rem; }
        .lwc-cell .lwc-number { margin: 0 auto; }
        .lwc-cell .lwc-stack { display: flex; flex-wrap: wrap; justify-content: center; }
        .lwc-compact { width: .4375rem; height: .4375rem; padding: 0; border: 0; border-radius: 999px; background: var(--lwc-c); }
        .lwc-compact > * { display: none; }
        .lwc-cell .lwc-more { padding: 0; font-size: .625rem; line-height: .75rem; }
        .lwc-year, .lwc-week { grid-template-columns: minmax(0, 1fr); }
        .lwc-column { min-height: 0; display: grid; grid-template-columns: 3.5rem minmax(0, 1fr); border-left: 0; }
        .lwc-column + .lwc-column { border-top: 1px solid var(--lwc-line); }
        .lwc-column-head { border-bottom: 0; align-content: start; }
        .lwc-column .lwc-stack { max-height: none; min-height: 4rem; }
        .lwc-slot { grid-template-columns: minmax(0, 1fr); gap: .5rem; }
    }
</style>
<script>
    window.LivewireCalendar = {
        classes(value) {
            return value.split(' ').filter(Boolean);
        },
        start(event, id, month) {
            event.dataTransfer.setData('id', id);
            event.dataTransfer.setData('month', month);
        },
        over(event, classes) {
            event.preventDefault();
            event.currentTarget.classList.add(...this.classes(classes));
        },
        leave(event, classes) {
            // Moving over a child also fires dragleave
            if (!event.currentTarget.contains(event.relatedTarget)) {
                event.currentTarget.classList.remove(...this.classes(classes));
            }
        },
        drop(event, componentId, year, month, day, classes) {
            event.preventDefault();
            event.currentTarget.classList.remove(...this.classes(classes));

            const id = event.dataTransfer.getData('id');
            if (id) {
                window.Livewire.find(componentId).call('dropEvent', id, event.dataTransfer.getData('month'), year, month, day);
            }
        },
    };
</script>
@endassets
