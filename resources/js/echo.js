import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

// authEndpoint defaults to the root-absolute "/broadcasting/auth", which
// 404s because this app (like GenServis) is served from a subdirectory
// (APP_URL=http://localhost/cvsu-lms-carmona/public), not the domain root.
// window.APP_BASE_URL is set inline in layouts/app.blade.php via url('/').
const authEndpoint = (window.APP_BASE_URL || '').replace(/\/$/, '') + '/broadcasting/auth';

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint,
});
