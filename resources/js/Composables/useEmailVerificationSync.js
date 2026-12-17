const CHANNEL_NAME = 'auth-sync';
const EMAIL_VERIFIED_EVENT = 'email-verified';
const EMAIL_VERIFIED_STORAGE_KEY = 'auth.email-verified-at';

export function broadcastEmailVerified() {
    if (typeof window === 'undefined') return;

    if ('BroadcastChannel' in window) {
        const channel = new BroadcastChannel(CHANNEL_NAME);
        channel.postMessage({ type: EMAIL_VERIFIED_EVENT, at: Date.now() });
        channel.close();
    }

    try {
        window.localStorage.setItem(EMAIL_VERIFIED_STORAGE_KEY, String(Date.now()));
    } catch {
        // localStorage bisa diblokir; BroadcastChannel tetap dicoba.
    }
}

export function listenForEmailVerified(callback) {
    if (typeof window === 'undefined') return () => {};

    let channel = null;

    const onMessage = (event) => {
        if (event.data?.type === EMAIL_VERIFIED_EVENT) {
            callback();
        }
    };

    const onStorage = (event) => {
        if (event.key === EMAIL_VERIFIED_STORAGE_KEY) {
            callback();
        }
    };

    if ('BroadcastChannel' in window) {
        channel = new BroadcastChannel(CHANNEL_NAME);
        channel.addEventListener('message', onMessage);
    }

    window.addEventListener('storage', onStorage);

    return () => {
        if (channel) {
            channel.removeEventListener('message', onMessage);
            channel.close();
        }

        window.removeEventListener('storage', onStorage);
    };
}
