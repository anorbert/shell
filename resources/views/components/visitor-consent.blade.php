@php($analyticsChoice = request()->cookie('shell_analytics_consent'))
<div id="visitorConsent" role="dialog" aria-label="Analytics preferences" @if($analyticsChoice) hidden @endif style="position:fixed;z-index:9999;left:18px;bottom:18px;width:min(440px,calc(100vw - 36px));padding:18px;background:#101d2d;border:1px solid #c7a45e55;border-radius:14px;box-shadow:0 18px 60px #0009;color:#eaf0f7">
    <strong style="display:block;font-size:13px;margin-bottom:7px">Your privacy choices</strong>
    <p style="font-size:11px;line-height:1.55;color:#aab7c7;margin:0 0 13px">SHELL can use optional analytics to understand website visits and improve the experience. Analytics uses a pseudonymous browser identifier. We do not store raw IP addresses or full browsing query strings. Detailed activity is retained for up to 90 days; inactive anonymous profiles are removed after 13 months. Essential site functions work either way.</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" data-consent-choice="accepted" class="button button-primary">Allow analytics</button><button type="button" data-consent-choice="rejected" class="button button-quiet">Reject optional analytics</button></div>
</div>
<button type="button" id="visitorPrivacySettings" @if(!$analyticsChoice) hidden @endif style="position:fixed;z-index:9998;left:18px;bottom:18px;border:1px solid #c7a45e66;border-radius:20px;padding:8px 12px;background:#101d2d;color:#d7bd86;font-size:10px;cursor:pointer">Privacy settings</button>
<script>
(() => {
    const panel=document.getElementById('visitorConsent');
    const sendEvent=(eventName)=>{
        fetch(@json(route('visitor.events')),{method:'POST',credentials:'same-origin',keepalive:true,
            headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},
            body:JSON.stringify({event_name:eventName})}).catch(()=>{});
    };
    if(location.pathname==='/register'||location.pathname==='/register/')sendEvent('registration_viewed');
    document.addEventListener('click',event=>{
        if(event.target.closest('a[href*="/register"]'))sendEvent('signup_cta_clicked');
    });
    document.addEventListener('submit',event=>{
        const form=event.target;
        if(form instanceof HTMLFormElement) {
            const formPath=new URL(form.action,location.href).pathname;
            if(formPath==='/register'||formPath==='/register/')sendEvent('registration_started');
        }
    },true);
    const settings=document.getElementById('visitorPrivacySettings');
    settings?.addEventListener('click',()=>{panel.hidden=false;settings.hidden=true});
    document.querySelectorAll('[data-consent-choice]').forEach(button=>button.addEventListener('click',async()=>{
        button.disabled=true;
        try{
            const response=await fetch(@json(route('visitor.consent')),{
                method:'POST',credentials:'same-origin',
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},
                body:JSON.stringify({choice:button.dataset.consentChoice})
            });
            if(!response.ok)throw new Error('Unable to save your preference.');
            panel.hidden=true;
            settings.hidden=false;
        }catch(error){button.disabled=false;window.alert(error.message)}
    }));
})();
</script>
