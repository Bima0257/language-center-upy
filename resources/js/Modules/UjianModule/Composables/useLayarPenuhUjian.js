export function masukLayarPenuh() {
    if (typeof document === 'undefined') {
        return Promise.resolve(false);
    }

    if (document.fullscreenElement) {
        return Promise.resolve(true);
    }

    if (typeof document.documentElement.requestFullscreen !== 'function') {
        return Promise.resolve(false);
    }

    return document.documentElement.requestFullscreen()
        .then(() => true)
        .catch(() => false);
}

export function keluarLayarPenuh() {
    if (
        typeof document === 'undefined'
        || !document.fullscreenElement
        || typeof document.exitFullscreen !== 'function'
    ) {
        return Promise.resolve();
    }

    return document.exitFullscreen().catch(() => {});
}
