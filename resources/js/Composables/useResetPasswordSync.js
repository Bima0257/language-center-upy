const CHANNEL_NAME = 'auth-sync';
const RESET_COMPLETED_EVENT = 'password-reset-completed';
const RESET_COMPLETED_STORAGE_KEY = 'auth.password-reset-completed-at';

export function broadcastPasswordResetCompleted() {
    if (typeof window === 'undefined') return;

    if ('BroadcastChannel' in window) {
        const channel = new BroadcastChannel(CHANNEL_NAME);
        channel.postMessage({ type: RESET_COMPLETED_EVENT, at: Date.now() });
        channel.close();
    }

    try {
        window.localStorage.setItem(RESET_COMPLETED_STORAGE_KEY, String(Date.now()));
    } catch {
        // localStorage bisa diblokir; BroadcastChannel tetap dicoba.
    }
}

export function listenForPasswordResetCompleted(callback) {
    if (typeof window === 'undefined') return () => {};

    let channel = null;

    const onMessage = (event) => {
        if (event.data?.type === RESET_COMPLETED_EVENT) {
            callback();
        }
    };

    const onStorage = (event) => {
        if (event.key === RESET_COMPLETED_STORAGE_KEY) {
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
