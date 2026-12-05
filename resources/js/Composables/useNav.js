import {
    IconChartPie,
    IconBooks,
    IconClipboardCheck,
    IconCircleCheck,
    IconFileDescription,
    IconEyeCheck,
    IconUsers,
    IconReport,
    IconCertificate,
    IconFolders,
    IconCategory,
    IconListDetails,
    IconHelpCircle,
    IconSparkles,
    IconInfoCircle,
    IconCalendarEvent,
    IconHistory,
    IconSettings,
    IconBuilding,
    IconSchool,
    IconPlayerPlay,
    IconTemplate,
    IconCarouselHorizontal,
    IconTarget,
    IconMapPin,
    IconMailbox,
} from "@tabler/icons-vue";

export function getNav(roles, permissions = []) {
    const isPeserta = roles.includes("peserta");
    const isSuperadmin = roles.includes("superadmin");
    const isAdmin = roles.includes("admin") || roles.includes("superadmin");
    const can = (permission) =>
        isSuperadmin || permissions.includes(permission);

    const nav = [];

    if (isPeserta) {
        nav.push(
            { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
            {
                label: "Tryout",
                icon: IconClipboardCheck,
                route: "ujian.tersedia",
                permission: "ujian.tersedia",
            },
            {
                label: "Ujian Resmi",
                icon: IconCalendarEvent,
                route: "ujian.resmi",
                permission: "ujian.resmi",
            },
            {
                label: "Pendaftaran Ujian",
                icon: IconFileDescription,
                route: "ujian.pendaftaran.daftar",
                permission: "ujian.pendaftaran.daftar",
            },
            {
                label: "Riwayat Ujian",
                icon: IconHistory,
                route: "ujian.riwayat",
                permission: "ujian.riwayat",
            },
            {
                label: "Sertifikat",
                icon: IconCertificate,
                route: "ujian.sertifikat",
                permission: "ujian.sertifikat",
            },
        );
    }

    if (isAdmin) {
        nav.push(
            { label: "Dasbor", icon: IconChartPie, route: "dasbor" },
            {
                label: "Data Akademik",
                icon: IconSchool,
                children: [
                    {
                        label: "Fakultas",
                        icon: IconBuilding,
                        route: "admin.data-induk.fakultas.daftar",
                        permission: "admin.data-induk.fakultas.daftar",
                    },
                    {
                        label: "Program Studi",
                        icon: IconSchool,
                        route: "admin.data-induk.program-studi.daftar",
                        permission: "admin.data-induk.program-studi.daftar",
                    },
                ],
            },
            {
                label: "Konfigurasi Ujian",
                icon: IconSettings,
                children: [
                    {
                        label: "Program Tes",
                        icon: IconCategory,
                        route: "admin.data-induk.program-tes.daftar",
                        permission: "admin.data-induk.program-tes.daftar",
                    },
                    {
                        label: "Section",
                        icon: IconListDetails,
                        route: "admin.data-induk.section.daftar",
                        permission: "admin.data-induk.section.daftar",
                    },
                    {
                        label: "Aturan Penilaian",
                        icon: IconSettings,
                        route: "admin.data-induk.aturan-penilaian.daftar",
                        permission: "admin.data-induk.aturan-penilaian.daftar",
                    },
                    {
                        label: "Interpretasi Skor",
                        icon: IconListDetails,
                        route: "admin.data-induk.interpretasi-skor.daftar",
                        permission: "admin.data-induk.interpretasi-skor.daftar",
                    },
                ],
            },
            {
                label: "Materi & Soal",
                icon: IconBooks,
                children: [
                    {
                        label: "Part Soal",
                        icon: IconListDetails,
                        route: "admin.data-induk.part-soal.daftar",
                        permission: "admin.data-induk.part-soal.daftar",
                    },
                    {
                        label: "Bank Soal",
                        icon: IconFolders,
                        route: "pustaka-soal.bank-soal.daftar",
                        permission: "pustaka-soal.bank-soal.daftar",
                    },
                ],
            },
            {
                label: "Pelaksanaan Ujian",
                icon: IconClipboardCheck,
                children: [
                    {
                        label: "Daftar Ujian",
                        icon: IconClipboardCheck,
                        route: "admin.ujian.daftar",
                        permission: "admin.ujian.daftar",
                    },
                    {
                        label: "Demo Ujian",
                        icon: IconPlayerPlay,
                        route: "admin.demo-ujian.daftar",
                        permission: "admin.demo-ujian.daftar",
                    },
                    {
                        label: "Penjadwalan Ujian",
                        icon: IconCalendarEvent,
                        route: "admin.periode-ujian.daftar",
                        permission: "admin.periode-ujian.daftar",
                    },
                    {
                        label: "Periode Pendaftaran",
                        icon: IconUsers,
                        route: "admin.pendaftaran-ujian.daftar",
                        permission: "admin.pendaftaran-ujian.daftar",
                    },
                    {
                        label: "Approval Pendaftaran",
                        icon: IconCircleCheck,
                        route: "admin.pendaftaran-ujian.approval",
                        permission: "admin.pendaftaran-ujian.approval",
                    },
                    {
                        label: "Peserta Ujian",
                        icon: IconUsers,
                        route: "admin.pendaftaran-ujian.peserta-semua",
                        permission: "admin.pendaftaran-ujian.peserta-semua",
                    },
                    {
                        label: "Monitoring Ujian",
                        icon: IconEyeCheck,
                        route: "pengawas.dasbor",
                        permission: "pengawas.dasbor",
                        matchPrefixes: ["pengawas.sesi"],
                    },
                ],
            },
            {
                label: "Hasil & Laporan",
                icon: IconReport,
                children: [
                    {
                        label: "Sertifikat",
                        icon: IconCertificate,
                        route: "admin.sertifikat.daftar",
                        permission: "admin.sertifikat.daftar",
                    },
                    {
                        label: "Laporan Sesi",
                        icon: IconReport,
                        route: "admin.laporan.sesi",
                        permission: "admin.laporan.sesi",
                    },
                ],
            },
            {
                label: "CMS",
                icon: IconTemplate,
                children: [
                    {
                        label: "Hero Carousel",
                        icon: IconCarouselHorizontal,
                        route: "admin.cms.hero-carousel.daftar",
                        permission: "admin.cms.hero-carousel.daftar",
                    },
                    {
                        label: "Alur Tes",
                        icon: IconListDetails,
                        route: "admin.cms.alur-tes.daftar",
                        permission: "admin.cms.alur-tes.daftar",
                    },
                    {
                        label: "FAQ",
                        icon: IconHelpCircle,
                        route: "admin.cms.faq.daftar",
                        permission: "admin.cms.faq.daftar",
                    },
                    {
                        label: "Keunggulan",
                        icon: IconSparkles,
                        route: "admin.cms.keunggulan.daftar",
                        permission: "admin.cms.keunggulan.daftar",
                    },
                    {
                        label: "Tentang",
                        icon: IconInfoCircle,
                        route: "admin.cms.tentang.daftar",
                        permission: "admin.cms.tentang.daftar",
                    },
                    {
                        label: "Visi & Misi",
                        icon: IconTarget,
                        route: "admin.cms.visi-misi.daftar",
                        permission: "admin.cms.visi-misi.daftar",
                    },
                    {
                        label: "Kontak",
                        icon: IconMapPin,
                        route: "admin.cms.kontak.daftar",
                        permission: "admin.cms.kontak.daftar",
                    },
                    {
                        label: "Pesan Kontak",
                        icon: IconMailbox,
                        route: "admin.cms.pesan-kontak.daftar",
                        permission: "admin.cms.pesan-kontak.daftar",
                    },
                ],
            },
            {
                label: "Sistem",
                icon: IconSettings,
                children: [
                    {
                        label: "Permission",
                        icon: IconCategory,
                        route: "admin.identity.permissions.index",
                        permission: "admin.identity.permissions.index",
                    },
                    {
                        label: "Role",
                        icon: IconSettings,
                        route: "admin.identity.roles.index",
                        permission: "admin.identity.roles.index",
                    },
                    {
                        label: "Pengguna",
                        icon: IconUsers,
                        route: "admin.identity.users.index",
                        permission: "admin.identity.users.index",
                    },
                    {
                        label: "Pengaturan",
                        icon: IconSettings,
                        route: "admin.pengaturan.daftar",
                        permission: "admin.pengaturan.daftar",
                    },
                    {
                        label: "Catatan Aktivitas",
                        icon: IconHistory,
                        route: "admin.catatan-aktivitas.daftar",
                        permission: "admin.catatan-aktivitas.daftar",
                    },
                    {
                        label: "Pratinjau Komponen",
                        icon: IconCategory,
                        route: "admin.komponen.daftar",
                        permission: "admin.komponen.daftar",
                    },
                ],
            },
        );
    }

    return nav.flatMap((item) => {
        if (item.permission && !can(item.permission)) {
            return [];
        }

        if (!item.children) {
            return [item];
        }

        const children = item.children.filter(
            (child) => !child.permission || can(child.permission),
        );

        return children.length ? [{ ...item, children }] : [];
    });
}

function baseOf(route) {
    const segments = route.split(".");
    segments.pop();
    return segments.join(".");
}

function routeMatches(routeName, base) {
    return routeName === base || routeName.startsWith(base + ".");
}

export function findActiveNavItem(nav, currentRouteName) {
    if (!currentRouteName) return null;

    let best = null;
    let bestScore = -1;

    const consider = (item, parent = null) => {
        if (!item?.route || item.route === "#") return;

        let score = -1;

        if (currentRouteName === item.route) {
            score = 100000 + item.route.length;
        } else {
            const prefixes = [];

            if (item.route.endsWith(".daftar") || item.route.endsWith(".index")) {
                prefixes.push(baseOf(item.route));
            }

            if (Array.isArray(item.matchPrefixes)) {
                prefixes.push(...item.matchPrefixes);
            }

            for (const prefix of prefixes) {
                if (routeMatches(currentRouteName, prefix)) {
                    score = Math.max(score, prefix.length);
                }
            }
        }

        if (score > bestScore) {
            bestScore = score;
            best = { item, parent, score };
        }
    };

    for (const item of nav) {
        if (item.children) {
            for (const child of item.children) {
                consider(child, item);
            }
        } else {
            consider(item);
        }
    }

    return best;
}

export function getBreadcrumbs(title) {
    const roles = window.__inertia_page?.props?.auth?.roles || [];
    const permissions = window.__inertia_page?.props?.auth?.permissions || [];

    let routeName = null;
    try {
        routeName = window.route()?.current();
    } catch {
        routeName = null;
    }

    const url = window.__inertia_page?.url || "";
    const fallback = (candidate) =>
        !candidate || url.includes(candidate.replace(".", "/"));

    const isActiveRoute = (candidate) => {
        if (!candidate) return false;
        if (routeName) return routeName === candidate;
        return fallback(candidate);
    };

    if (routeName === "dasbor") {
        return [{ label: "Dasbor", route: "dasbor" }];
    }

    const items = [{ label: "Dasbor", route: "dasbor" }];

    let best = null;
    let bestScore = -1;

    const consider = (item, parent = null) => {
        if (!item?.route) return;

        let score = -1;

        if (isActiveRoute(item.route)) {
            score = 100000 + item.route.length;
        } else if (routeName) {
            const base = baseOf(item.route);

            if (routeMatches(routeName, base)) {
                score = base.length;
            }
        }

        if (score > bestScore) {
            bestScore = score;
            best = { parent, child: item };
        }
    };

    for (const item of getNav(roles, permissions)) {
        if (item.children) {
            for (const child of item.children) {
                consider(child, item);
            }
        } else {
            consider(item);
        }
    }

    if (best) {
        if (best.parent) {
            items.push({ label: best.parent.label });
        }
        items.push({ label: best.child.label, route: best.child.route });
    }

    if (title && best?.child?.label !== title) {
        items.push({ label: title });
    }

    return items;
}
