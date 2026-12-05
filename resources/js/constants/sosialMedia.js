import {
    IconBrandFacebook,
    IconBrandInstagram,
    IconBrandLinkedin,
    IconBrandTiktok,
    IconBrandX,
    IconBrandYoutube,
    IconBrandWhatsapp,
    IconWorld,
} from '@tabler/icons-vue';

export const sosialMediaOptions = [
    { value: 'instagram', label: 'Instagram', icon: IconBrandInstagram },
    { value: 'facebook', label: 'Facebook', icon: IconBrandFacebook },
    { value: 'youtube', label: 'YouTube', icon: IconBrandYoutube },
    { value: 'tiktok', label: 'TikTok', icon: IconBrandTiktok },
    { value: 'x', label: 'X', icon: IconBrandX },
    { value: 'linkedin', label: 'LinkedIn', icon: IconBrandLinkedin },
    { value: 'whatsapp', label: 'WhatsApp', icon: IconBrandWhatsapp },
    { value: 'website', label: 'Website', icon: IconWorld },
];

export function sosialMediaMeta(value) {
    return sosialMediaOptions.find((option) => option.value === value) ?? {
        value,
        label: value,
        icon: IconWorld,
    };
}
