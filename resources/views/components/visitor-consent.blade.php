<script>
(() => {
    const sendEvent = (eventName) => {
        fetch(@json(route('visitor.events')), {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ event_name: eventName })
        }).catch(() => {});
    };

    if (location.pathname === '/register' || location.pathname === '/register/') {
        sendEvent('registration_viewed');
    }

    document.addEventListener('click', (event) => {
        if (event.target.closest('a[href*="/register"]')) {
            sendEvent('signup_cta_clicked');
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement) {
            const formPath = new URL(form.action, location.href).pathname;
            if (formPath === '/register' || formPath === '/register/') {
                sendEvent('registration_started');
            }
        }
    }, true);
})();
</script>
