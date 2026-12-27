const queue = window._paq = window._paq || [];
let started = false;
let previousUrl;

document.addEventListener('livewire:navigated', () => {
    // Une seule vue au chargement comme à chaque navigation Livewire.
    if (document.querySelector('meta[name="robots"][content="noindex"]')) return;

    if (!started) {
        started = true;
        queue.push(['setTrackerUrl', 'https://matomo.antikor.fr/matomo.php']);
        queue.push(['setSiteId', '1']);
        queue.push(['enableLinkTracking']);
        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://matomo.antikor.fr/matomo.js';
        document.head.appendChild(script);
    }

    if (previousUrl) queue.push(['setReferrerUrl', previousUrl]);
    previousUrl = location.origin + location.pathname;
    queue.push(['setCustomUrl', previousUrl]);
    queue.push(['setDocumentTitle', document.title]);
    queue.push(['trackPageView']);
});
