<aside class="visitor-analytics-notice" aria-label="Website analytics notice">
    <span>We use limited, session-based website analytics to understand traffic and improve PhantomTrades. Analytics identifiers expire when your browser session ends.</span>
</aside>
<style>
.visitor-analytics-notice{position:fixed;z-index:1000;left:16px;bottom:14px;max-width:520px;padding:9px 12px;border:1px solid #ffffff20;border-radius:8px;background:#111d2deF;color:#aab7c8;font:10px/1.45 'DM Sans',sans-serif;box-shadow:0 8px 28px #0005}
@media(max-width:600px){.visitor-analytics-notice{left:8px;right:8px;bottom:8px;max-width:none;font-size:9px}}
</style>
<script>
(() => {
    const eventEndpoint = @json(route('visitor.events'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const sendEvent = (eventName) => {
        fetch(eventEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
            body: JSON.stringify({event_name:eventName})
        }).catch(() => {});
    };
    if (location.pathname === '/register' || location.pathname === '/register/') sendEvent('registration_viewed');
    document.addEventListener('click', event => {
        if (event.target.closest('a[href*="/register"]')) sendEvent('signup_cta_clicked');
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (form instanceof HTMLFormElement) {
            const path = new URL(form.action, location.href).pathname;
            if (path === '/register' || path === '/register/') sendEvent('registration_started');
        }
    }, true);
})();
</script>
