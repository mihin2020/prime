/** Adresses YouTube et Vimeo reconnues (mêmes règles que le service VideoEmbed côté serveur). */
export function videoEmbed(url: string | null | undefined): string | null {
    const value = (url ?? '').trim();
    const youtube = value.match(/^https?:\/\/(?:(?:www\.|m\.)?youtube\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/|(?:www\.)?youtube-nocookie\.com\/embed\/)([A-Za-z0-9_-]{11})/);
    if (youtube) return `https://www.youtube-nocookie.com/embed/${youtube[1]}?rel=0`;
    const vimeo = value.match(/^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/)?(\d{6,12})(?:\/([a-z0-9]+))?/);
    if (vimeo) return `https://player.vimeo.com/video/${vimeo[1]}${vimeo[2] ? `?h=${vimeo[2]}` : ''}`;
    return null;
}

export const isImageUrl = (url: string) => /\.(jpe?g|png|webp|gif|avif)(\?.*)?$/i.test(url);
export const isVideoFileUrl = (url: string) => /\.(mp4|webm)(\?.*)?$/i.test(url);
