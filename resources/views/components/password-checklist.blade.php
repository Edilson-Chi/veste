{{--
    Live "8+ characters / A number / ..." chips under a password field (FR004-LS004).

    Must sit inside an Alpine scope that provides `rules` and `allMet` (the
    signupForm component in resources/js/app.js). Each chip says whether it is
    met in text, not only by colour, and screen readers hear one polite
    announcement when every rule is met rather than one per keystroke.
--}}
@props(['id' => 'password-checklist'])

<div id="{{ $id }}">
    <ul aria-label="Password requirements" class="flex flex-wrap gap-2">
        <template x-for="rule in rules" x-bind:key="rule.id">
            <li x-bind:data-met="rule.met"
                class="inline-flex items-center gap-1.5 rounded-sm px-2.5 py-1 font-label text-xs ring-1 ring-inset transition-colors"
                x-bind:class="rule.met ? 'bg-accent text-accent-foreground ring-moss/50' : 'text-muted-foreground ring-input'">
                <span aria-hidden="true" x-text="rule.met ? '✓' : '·'"></span>
                <span x-text="rule.label"></span>
                <span class="sr-only" x-text="rule.met ? ', met' : ', not met'"></span>
            </li>
        </template>
    </ul>

    <p class="sr-only" role="status" aria-live="polite" x-text="allMet ? 'Password meets all requirements.' : ''"></p>
</div>
