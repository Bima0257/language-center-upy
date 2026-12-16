export const FOTO_PROFIL_DEFAULT = '/assets/image/default/default-profile.svg';

export function fotoProfilUrl(foto) {
    const path = typeof foto === 'string' ? foto.trim() : '';

    return path ? `/media/${path}` : FOTO_PROFIL_DEFAULT;
}
