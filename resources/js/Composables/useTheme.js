import { ref } from 'vue';

const STORAGE_KEY = 'theme';
const isDark = ref(false);
let initialized = false;

function readStoredTheme() {
    if (typeof window === 'undefined') return null;

    try {
        return localStorage.getItem(STORAGE_KEY)
            ?? sessionStorage.getItem('theme')
            ?? localStorage.getItem('dashboardTheme');
    } catch {
        return null;
    }
}

function applyTheme(dark, { persist = true, notify = true } = {}) {
    isDark.value = dark;

    if (typeof document === 'undefined') return;

    document.documentElement.classList.toggle('dark', dark);

    if (persist && typeof window !== 'undefined') {
        try {
            localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');
            localStorage.removeItem('dashboardTheme');
            sessionStorage.removeItem('theme');
        } catch {
            // Abaikan jika storage tidak tersedia.
        }
    }

    if (notify) {
        document.dispatchEvent(new CustomEvent('theme-changed'));
        document.dispatchEvent(new CustomEvent('dashboard-theme-changed'));
    }
}

function syncFromDom() {
    if (typeof document === 'undefined') return;

    isDark.value = document.documentElement.classList.contains('dark');
}

function initializeTheme() {
    if (initialized || typeof window === 'undefined') return;

    initialized = true;

    const stored = readStoredTheme();

    if (stored === 'dark' || stored === 'light') {
        applyTheme(stored === 'dark', { persist: true, notify: false });
    } else {
        syncFromDom();
    }

    window.addEventListener('storage', (event) => {
        if (event.key !== STORAGE_KEY) return;
        if (event.newValue !== 'dark' && event.newValue !== 'light') return;

        applyTheme(event.newValue === 'dark', { persist: false });
    });

    document.addEventListener('theme-changed', syncFromDom);
    document.addEventListener('dashboard-theme-changed', syncFromDom);
}

export function useTheme() {
    initializeTheme();

    return {
        isDark,
        toggleTheme: () => applyTheme(!isDark.value),
        setTheme: (dark) => applyTheme(Boolean(dark)),
    };
}
