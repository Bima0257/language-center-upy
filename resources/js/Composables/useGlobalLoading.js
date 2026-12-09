import { computed, ref } from 'vue';

export const GLOBAL_LOADING_SHOW_DELAY = 180;
export const GLOBAL_LOADING_MIN_VISIBLE = 800;
export const GLOBAL_LOADING_TIMEOUT = 120000;

const activeOperations = new Map();
const activeCount = ref(0);
const isVisible = ref(false);
let showTimer = null;
let hideTimer = null;
let visibleAt = null;

function clearShowTimer() {
    if (showTimer === null) return;

    window.clearTimeout(showTimer);
    showTimer = null;
}

function clearHideTimer() {
    if (hideTimer === null) return;

    window.clearTimeout(hideTimer);
    hideTimer = null;
}

function hideLoading() {
    hideTimer = null;

    if (activeCount.value > 0) return;

    isVisible.value = false;
    visibleAt = null;
}

function scheduleHide() {
    if (!isVisible.value || activeCount.value > 0) return;

    const elapsed = visibleAt === null ? GLOBAL_LOADING_MIN_VISIBLE : Date.now() - visibleAt;
    const remaining = Math.max(0, GLOBAL_LOADING_MIN_VISIBLE - elapsed);

    if (remaining === 0) {
        hideLoading();
        return;
    }

    clearHideTimer();
    hideTimer = window.setTimeout(hideLoading, remaining);
}

function scheduleShow() {
    if (isVisible.value || showTimer !== null) return;

    showTimer = window.setTimeout(() => {
        showTimer = null;

        if (activeCount.value > 0) {
            isVisible.value = true;
            visibleAt = Date.now();
        }
    }, GLOBAL_LOADING_SHOW_DELAY);
}

export function beginGlobalLoading() {
    const token = Symbol('global-loading');
    const timeoutId = window.setTimeout(
        () => endGlobalLoading(token),
        GLOBAL_LOADING_TIMEOUT,
    );

    activeOperations.set(token, timeoutId);
    activeCount.value += 1;
    clearHideTimer();
    scheduleShow();

    return token;
}

export function endGlobalLoading(token) {
    const timeoutId = activeOperations.get(token);

    if (timeoutId === undefined) return;

    window.clearTimeout(timeoutId);
    activeOperations.delete(token);
    activeCount.value = Math.max(0, activeCount.value - 1);

    if (activeCount.value === 0) {
        clearShowTimer();
        scheduleHide();
    }
}

export function withGlobalLoading(task) {
    const token = beginGlobalLoading();

    try {
        return Promise.resolve(typeof task === 'function' ? task() : task)
            .finally(() => endGlobalLoading(token));
    } catch (error) {
        endGlobalLoading(token);
        throw error;
    }
}

export function useGlobalLoading() {
    return {
        activeCount,
        isLoading: computed(() => activeCount.value > 0),
        isVisible,
        beginGlobalLoading,
        endGlobalLoading,
        withGlobalLoading,
    };
}
