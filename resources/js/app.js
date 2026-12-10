// Counts contact attempts in Google Analytics. Only the kind of action is sent, never what a visitor typed.
const events = { call: 'call_click', zalo: 'zalo_click' };

// Without a measurement id there is no gtag, and nothing happens.
const track = (name) => window.gtag?.('event', name);

document.addEventListener('click', (event) => {
    const name = events[event.target.closest?.('[data-track]')?.dataset.track];

    if (name) {
        track(name);
    }
});

// The contact form says it was sent with this Livewire event.
window.addEventListener('contact-submitted', () => track('generate_lead'));
