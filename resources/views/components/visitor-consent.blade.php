<style>
#visitor-consent-banner{position:fixed;z-index:9999;left:18px;right:18px;bottom:18px;max-width:720px;margin:auto;padding:18px 20px;background:#111d2d;border:1px solid #d4a84366;border-radius:14px;box-shadow:0 18px 55px #0009;color:#edf2f8;font:13px/1.55 'DM Sans',sans-serif}
#visitor-consent-banner p{margin:6px 0 13px;color:#aab7c8}
#visitor-consent-banner strong{color:#f0d99f;font-size:14px}
#visitor-consent-banner .consent-actions{display:flex;gap:9px;flex-wrap:wrap}
#visitor-consent-banner button{border:1px solid #526176;border-radius:8px;padding:9px 14px;background:#17263a;color:#fff;font-weight:700;cursor:pointer}
#visitor-consent-banner button[data-choice="accepted"]{background:#c99b42;border-color:#c99b42;color:#111827}
@media(max-width:520px){#visitor-consent-banner{left:10px;right:10px;bottom:10px;padding:15px}}
#visitor-privacy-settings{position:fixed;z-index:9998;right:18px;bottom:18px;border:1px solid #526176;border-radius:8px;padding:8px 11px;background:#111d2d;color:#c9d5e4;font:11px 'DM Sans',sans-serif;cursor:pointer}
</style>
<button type="button" id="visitor-privacy-settings" aria-controls="visitor-consent-banner">Privacy settings</button>
<div id="visitor-consent-banner" role="dialog" aria-label="Analytics cookie preferences" aria-live="polite" hidden>
    <strong>Help us improve PhantomTrades</strong>
    <p>Allow optional analytics cookies so we can understand website visits, improve navigation and measure sign-up journeys. We do not need analytics consent to provide account or trading services.</p>
    <div class="consent-actions">
        <button type="button" data-choice="accepted">Accept analytics</button>
        <button type="button" data-choice="rejected">Reject optional analytics</button>
    </div>
</div>
<script>
(() => {
    const consent = @json(request()->cookie('shell_analytics_consent'));
    const endpoint = @json(route('visitor.consent'));
    const eventEndpoint = @json(route('visitor.events'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const banner = document.getElementById('visitor-consent-banner');

    const sendConsent = async (choice) => {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
            body: JSON.stringify({choice})
        });
        if (!response.ok) throw new Error('Consent could not be saved');
        location.reload();
    };

    const privacyButton = document.getElementById('visitor-privacy-settings');
    if (privacyButton && banner) {
        privacyButton.addEventListener('click', () => { banner.hidden = false; });
    }

    if (!['accepted', 'rejected'].includes(consent) && banner) {
        banner.hidden = false;
        if (privacyButton) privacyButton.hidden = true;
        banner.querySelectorAll('button[data-choice]').forEach(button => {
            button.addEventListener('click', async () => {
                button.disabled = true;
                try { await sendConsent(button.dataset.choice); }
                catch (error) {
                    button.disabled = false;
                    banner.querySelector('p').textContent = 'We could not save your choice. Please try again.';
                }
            });
        });
    }

    if (consent !== 'accepted') return;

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
