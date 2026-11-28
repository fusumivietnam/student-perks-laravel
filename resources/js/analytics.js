// Basic consent mode: no Google code or request until explicit acceptance.
const root = document.getElementById('analytics-consent');

if (root) {
    const id = root.dataset.measurementId;
    const storageKey = 'student-perks.analytics.v1.' + id;
    const options = root.querySelector('#analytics-options');
    const preferences = root.querySelector('[data-analytics-preferences]');
    const accept = root.querySelector('[data-analytics-accept]');
    const reject = root.querySelector('[data-analytics-reject]');
    let loaded = false;
    let choice = null;
    try {
        choice = localStorage.getItem(storageKey);
    } catch {
        // Storage unavailable: do not persist consent or load third-party code.
    }

    function showOptions(show) {
        options.hidden = !show;
        preferences.setAttribute('aria-expanded', String(show));
    }

    function startAnalytics() {
        if (loaded || choice !== 'accepted' || !/^G-[A-Z0-9]{4,20}$/.test(id)) return;
        loaded = true;
        window['ga-disable-' + id] = false;
        window.dataLayer = window.dataLayer || [];
        function gtag() { window.dataLayer.push(arguments); }
        window.gtag = gtag;
        gtag('consent', 'default', {
            analytics_storage: 'denied', ad_storage: 'denied',
            ad_user_data: 'denied', ad_personalization: 'denied',
        });
        gtag('consent', 'update', { analytics_storage: 'granted' });
        gtag('js', new Date());
        gtag('config', id, {
            send_page_view: false,
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
            page_location: root.dataset.pageLocation,
            page_referrer: '',
            page_title: 'Student Perks Hub',
        });
        gtag('event', 'page_view', {
            page_location: root.dataset.pageLocation,
            page_referrer: '',
            page_title: 'Student Perks Hub',
        });
        const script = document.createElement('script');
        script.async = true;
        script.referrerPolicy = 'no-referrer';
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.append(script);
    }

    function stopAnalytics() {
        window['ga-disable-' + id] = true;
        // Remove accessible first-party GA cookies, including parent-domain variants.
        const hosts = location.hostname.split('.');
        const domains = ['', ...hosts.map((_, index) => hosts.slice(index).join('.'))];
        for (const cookie of document.cookie.split(';')) {
            const name = cookie.split('=')[0].trim();
            if (name !== '_ga' && !name.startsWith('_ga_')) continue;
            for (const domain of domains) {
                document.cookie = name + '=; Max-Age=0; Path=/; Secure' + (domain ? '; Domain=' + domain : '');
            }
        }
    }

    function choose(value) {
        try {
            localStorage.setItem(storageKey, value);
        } catch {
            if (value === 'rejected') {
                stopAnalytics();
                choice = null;
                showOptions(true);
            }
            return;
        }
        choice = value;
        showOptions(false);
        preferences.focus();
        if (value === 'accepted') {
            startAnalytics();
        } else {
            stopAnalytics();
            if (!loaded) return;
            // Remove the loaded third-party runtime by navigating to a clean page.
            location.reload();
        }
    }

    preferences.hidden = false;
    showOptions(choice !== 'accepted' && choice !== 'rejected');
    preferences.addEventListener('click', () => {
        showOptions(options.hidden);
        if (!options.hidden) reject.focus();
    });
    accept.addEventListener('click', () => choose('accepted'));
    reject.addEventListener('click', () => choose('rejected'));
    window.addEventListener('storage', event => {
        if (event.key === storageKey || event.key === null) {
            choice = event.newValue;
            if (loaded && choice !== 'accepted') {
                stopAnalytics();
                location.reload();
            } else {
                showOptions(choice !== 'accepted' && choice !== 'rejected');
            }
        }
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted || !loaded) return;
        try {
            choice = localStorage.getItem(storageKey);
        } catch {
            choice = null;
        }
        if (choice !== 'accepted') {
            stopAnalytics();
            location.reload();
        }
    });
    startAnalytics();
}
