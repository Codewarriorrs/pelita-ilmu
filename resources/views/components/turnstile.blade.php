@props(['theme' => 'light', 'wireModel' => null])

@if(\App\Rules\Turnstile::isEnabled())
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce

    <div {{ $attributes->merge(['class' => 'pt-1']) }}>
        @if($wireModel)
            <div wire:ignore
                 x-data
                 x-init="
                    const mountTurnstile = () => {
                        if (!window.turnstile || !$refs.box || $refs.box.dataset.rendered === '1') return;
                        $refs.box.dataset.rendered = '1';
                        window.turnstile.render($refs.box, {
                            sitekey: @js(config('services.turnstile.site_key')),
                            theme: @js($theme),
                            callback: (token) => $wire.set(@js($wireModel), token),
                            'expired-callback': () => $wire.set(@js($wireModel), ''),
                            'error-callback': () => $wire.set(@js($wireModel), ''),
                        });
                    };
                    if (window.turnstile) { mountTurnstile(); }
                    else {
                        const timer = setInterval(() => {
                            if (window.turnstile) { clearInterval(timer); mountTurnstile(); }
                        }, 120);
                    }
                 ">
                <div x-ref="box"></div>
            </div>
        @else
            <div class="cf-turnstile"
                 data-sitekey="{{ config('services.turnstile.site_key') }}"
                 data-theme="{{ $theme }}"></div>
        @endif
    </div>
@endif
