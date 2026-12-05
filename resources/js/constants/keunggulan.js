import {
    IconAward,
    IconBrain,
    IconBroadcast,
    IconCalendarEvent,
    IconCertificate,
    IconChartBar,
    IconDeviceLaptop,
    IconListCheck,
    IconMessages,
    IconSchool,
    IconSparkles,
} from '@tabler/icons-vue';

const IKON_KEUNGGULAN = {
    'device-laptop': IconDeviceLaptop,
    calendar: IconCalendarEvent,
    award: IconAward,
    'list-check': IconListCheck,
    brain: IconBrain,
    school: IconSchool,
    'chart-bar': IconChartBar,
    messages: IconMessages,
    broadcast: IconBroadcast,
    certificate: IconCertificate,
};

export function ikonKeunggulan(key) {
    return IKON_KEUNGGULAN[key] ?? IconSparkles;
}
