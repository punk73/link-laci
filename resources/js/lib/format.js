const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

/** 125000 → "Rp125.000" */
export function rupiah(value) {
    if (value === null || value === undefined || value === '') return '';
    return 'Rp' + nf.format(Math.round(Number(value)));
}

/** Price, or a "Rp10.000–Rp25.000" range when variants differ. */
export function priceLabel(p) {
    if (p.price_min && p.price_max && p.price_min !== p.price_max) {
        return `${rupiah(p.price_min)}–${rupiah(p.price_max)}`;
    }
    return rupiah(p.price);
}

/** 8 → "8%", 6.5 → "6,5%" */
export function percent(value) {
    if (value === null || value === undefined) return '';
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value) + '%';
}

const rtf = new Intl.RelativeTimeFormat('id', { numeric: 'auto' });

/** ISO date → "2 jam lalu" */
export function timeAgo(iso) {
    if (!iso) return '';
    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const units = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];
    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit);
    }
    return 'baru saja';
}

export function shortUrl(url) {
    return (url || '').replace(/^https?:\/\//, '').replace(/\/$/, '');
}

/** Default "Salin + teks" template; editable in Settings later. */
export const DEFAULT_TEMPLATE = '{judul}\nHarga: {harga}\n👉 {link}';

export function fillTemplate(template, p) {
    return (template || DEFAULT_TEMPLATE)
        .replaceAll('{judul}', p.display_title || '')
        .replaceAll('{harga}', priceLabel(p) || '-')
        .replaceAll('{komisi}', percent(p.commission_rate) || '-')
        .replaceAll('{toko}', p.shop_name || '')
        .replaceAll('{link}', p.link || '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}
