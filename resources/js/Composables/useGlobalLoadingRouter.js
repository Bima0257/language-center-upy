import { router } from '@inertiajs/vue3';
import {
    beginGlobalLoading,
    endGlobalLoading,
    GLOBAL_LOADING_TIMEOUT,
} from './useGlobalLoading';

const blockingResources = [
    { path: '/admin/cms/alur-tes', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    { path: '/admin/cms/faq', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    { path: '/admin/cms/hero-carousel', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    { path: '/admin/cms/keunggulan', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    { path: '/admin/data-induk/fakultas', methods: ['post', 'put', 'delete'] },
    {
        path: '/admin/data-induk/interpretasi-skor',
        methods: ['post', 'put', 'delete'],
        excludedPaths: ['program-tes'],
    },
    { path: '/admin/data-induk/part-soal', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    {
        path: '/admin/data-induk/program-studi',
        methods: ['post', 'put', 'delete'],
        excludedPaths: ['fakultas'],
    },
    { path: '/admin/data-induk/program-tes', methods: ['post', 'put', 'delete'] },
    { path: '/admin/data-induk/section', methods: ['post', 'put', 'delete'], excludedPaths: ['urutkan'] },
    { path: '/admin/identity/roles', methods: ['post', 'put', 'delete'] },
    { path: '/admin/identity/users', methods: ['post', 'put', 'delete'], excludedPaths: ['bulk'] },
    { path: '/admin/ujian', methods: ['post', 'put', 'delete'], excludedPaths: ['soal'] },
    { path: '/admin/ujian/soal', methods: ['post', 'put', 'delete'] },
    { path: '/pustaka-soal/bank-soal', methods: ['post', 'put', 'delete'] },
    { path: '/pustaka-soal/materi-soal', methods: ['post', 'put', 'delete'] },
    { path: '/pustaka-soal', methods: ['post'], excludedPaths: ['bank-soal', 'materi-soal'] },
];

const blockingExactOperations = [
    { path: '/login', methods: ['post'] },
    { path: '/logout', methods: ['post'] },
    { path: '/admin/cms/kontak', methods: ['put'] },
    { path: '/admin/cms/tentang', methods: ['put'] },
    { path: '/admin/cms/visi-misi', methods: ['put'] },
    { path: '/admin/identity/users/bulk', methods: ['post'] },
    { path: '/admin/identity/permission-modules', methods: ['put'] },
    { path: '/admin/identity/permissions/scan', methods: ['post'] },
    { path: '/admin/pendaftaran-ujian', methods: ['post'] },
    { path: '/admin/pengaturan', methods: ['patch'] },
    { path: '/admin/sertifikat', methods: ['post'] },
    { path: '/profil', methods: ['patch'] },
    { path: '/profil/foto', methods: ['post'] },
    { path: '/password', methods: ['put'] },
    { path: '/onboarding/upload-identity', methods: ['post'] },
];

const blockingPatternOperations = [
    {
        methods: ['put'],
        pattern: /^\/admin\/data-induk\/aturan-penilaian\/skema\/[^/]+\/section\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/data-induk\/interpretasi-skor\/program-tes\/[^/]+\/tambah-massal$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/data-induk\/program-studi\/fakultas\/[^/]+\/tambah-massal$/,
    },
    {
        methods: ['put'],
        pattern: /^\/admin\/identity\/permission-categories\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/identity\/permission-categories\/[^/]+\/permissions\/[^/]+$/,
    },
    {
        methods: ['delete'],
        pattern: /^\/admin\/identity\/permission-categories\/permissions\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/identity\/permissions\/[^/]+\/reset-category$/,
    },
    {
        methods: ['put', 'delete'],
        pattern: /^\/admin\/periode-ujian\/[^/]+$/,
    },
    {
        methods: ['put', 'delete'],
        pattern: /^\/admin\/periode-ujian\/slot\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/periode-ujian\/[^/]+\/slot$/,
    },
    {
        methods: ['put', 'delete'],
        pattern: /^\/admin\/pendaftaran-ujian\/[^/]+$/,
    },
    {
        methods: ['patch'],
        pattern: /^\/admin\/pendaftaran-ujian\/(?:bulk\/(?:setujui-semua|tolak-semua)|[^/]+\/(?:batalkan|buka-hangus|setujui|tolak))$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/sertifikat\/[^/]+\/cabut$/,
    },
    {
        methods: ['put', 'delete'],
        pattern: /^\/admin\/ujian\/[^/]+\/part\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/admin\/ujian\/[^/]+\/periode-ujian$/,
    },
    {
        methods: ['delete'],
        pattern: /^\/pustaka-soal\/soal-massal$/,
    },
    {
        methods: ['put', 'delete'],
        pattern: /^\/pustaka-soal\/soal\/[^/]+$/,
    },
    {
        methods: ['delete'],
        pattern: /^\/pustaka-soal\/materi-soal\/[^/]+\/media\/[^/]+$/,
    },
    {
        methods: ['post'],
        pattern: /^\/ujian\/slot\/[^/]+\/pendaftaran$/,
    },
    {
        methods: ['delete'],
        pattern: /^\/ujian\/pendaftaran\/[^/]+$/,
    },
];

const activeVisits = new WeakMap();
const activeOperationKeys = new Map();
let isInitialized = false;

function getVisit(event) {
    return event?.detail?.visit || event?.visit;
}

function getVisitDetails(visit) {
    if (!visit?.url) return null;

    try {
        const baseUrl = typeof window === 'undefined'
            ? 'http://localhost'
            : window.location.origin;
        const url = new URL(visit.url, baseUrl);
        const pathname = url.pathname.replace(/\/+$/, '') || '/';

        return {
            method: (visit.method || 'get').toLowerCase(),
            pathname,
        };
    } catch {
        return null;
    }
}

function matchesResourceOperation(operation, method, pathname) {
    if (!operation.methods.includes(method)) return false;
    if (pathname === operation.path) return true;
    if (!pathname.startsWith(`${operation.path}/`)) return false;

    const suffix = pathname.slice(operation.path.length + 1);

    return !suffix.includes('/')
        && !operation.excludedPaths?.includes(suffix);
}

function matchesExactOperation(operation, method, pathname) {
    return operation.methods.includes(method) && pathname === operation.path;
}

export function isBlockingVisit(visit) {
    if (visit?.globalLoading === false) return false;
    if (visit?.globalLoading === true) return true;

    const details = getVisitDetails(visit);
    if (!details) return false;

    if (blockingResources.some((operation) =>
        matchesResourceOperation(operation, details.method, details.pathname),
    )) {
        return true;
    }

    if (blockingExactOperations.some((operation) =>
        matchesExactOperation(operation, details.method, details.pathname),
    )) {
        return true;
    }

    return blockingPatternOperations.some((operation) =>
        operation.methods.includes(details.method) && operation.pattern.test(details.pathname),
    );
}

function getOperationKey(visit) {
    const details = getVisitDetails(visit);

    if (!details) return null;

    return `${details.method}:${details.pathname}`;
}

function finishVisit(visit) {
    const operation = activeVisits.get(visit);

    if (!operation) return;

    window.clearTimeout(operation.timeoutId);
    activeVisits.delete(visit);

    if (activeOperationKeys.get(operation.key) === operation) {
        activeOperationKeys.delete(operation.key);
    }

    endGlobalLoading(operation.token);
}

function handleBefore(event) {
    const visit = getVisit(event);

    if (!isBlockingVisit(visit)) return;

    const operationKey = getOperationKey(visit);

    if (operationKey && activeOperationKeys.has(operationKey)) {
        return false;
    }
}

function handleStart(event) {
    const visit = getVisit(event);

    if (!isBlockingVisit(visit)) return;

    const operationKey = getOperationKey(visit);
    const operation = {
        key: operationKey,
        token: beginGlobalLoading(),
        timeoutId: window.setTimeout(
            () => finishVisit(visit),
            GLOBAL_LOADING_TIMEOUT,
        ),
    };

    activeVisits.set(visit, operation);

    if (operationKey) {
        activeOperationKeys.set(operationKey, operation);
    }
}

function handleFinish(event) {
    finishVisit(getVisit(event));
}

export function setupGlobalLoadingRouter() {
    if (isInitialized) return;

    isInitialized = true;

    const removeBeforeListener = router.on('before', handleBefore);
    const removeStartListener = router.on('start', handleStart);
    const removeFinishListener = router.on('finish', handleFinish);

    return () => {
        removeBeforeListener();
        removeStartListener();
        removeFinishListener();
        isInitialized = false;
    };
}
