<div>
    <x-turnstile wireModel="turnstileToken" />
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('turnstile-reset', () => {
                    if (window.turnstile) {
                        window.turnstile.reset();
                    }
                });
            });
        </script>
    @endonce
</div>
