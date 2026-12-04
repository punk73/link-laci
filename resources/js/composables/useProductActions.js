import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { api } from '../lib/api';
import { copyText, shareLink } from '../lib/clipboard';
import { DEFAULT_TEMPLATE, fillTemplate } from '../lib/format';
import { toast } from './useToast';

/** Copy / share / favourite, shared by the library and the detail screen. */
export function useProductActions() {
    const page = usePage();
    const justCopied = ref(null);
    let timer;

    function template() {
        return page.props.auth?.user?.copy_template || DEFAULT_TEMPLATE;
    }

    function markCopied(p) {
        justCopied.value = p.id;
        clearTimeout(timer);
        timer = setTimeout(() => (justCopied.value = null), 1800);
        p.copy_count = (p.copy_count || 0) + 1;
        api(`/api/products/${p.id}/copied`, { method: 'POST', body: {} }).catch(() => {});
    }

    // Clipboard first, inside the tap: iOS refuses clipboard writes after an await.
    async function copyLink(p) {
        const ok = await copyText(p.link);
        if (!ok) return toast('Gagal menyalin. Tekan lama link untuk menyalin manual.', 'error', 3500);
        markCopied(p);
        toast(`Link "${p.display_title}" disalin`);
    }

    async function copyWithText(p) {
        const ok = await copyText(fillTemplate(template(), p));
        if (!ok) return toast('Gagal menyalin.', 'error');
        markCopied(p);
        toast('Link + teks promosi disalin');
    }

    async function share(p) {
        const result = await shareLink({ title: p.display_title, text: fillTemplate(template(), p), url: undefined });
        if (result === 'shared') return markCopied(p);
        if (result === 'unsupported') return copyWithText(p); // desktop: fall back to copying
    }

    async function toggleFavorite(p) {
        const next = !p.is_favorite;
        p.is_favorite = next; // optimistic
        try {
            await api(`/api/products/${p.id}/favorite`, { method: 'POST', body: { value: next } });
        } catch {
            p.is_favorite = !next;
            toast('Gagal menyimpan favorit', 'error');
        }
    }

    return { justCopied, copyLink, copyWithText, share, toggleFavorite };
}
