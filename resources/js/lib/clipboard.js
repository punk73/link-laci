/**
 * Copy text inside the tap handler. iOS Safari only allows clipboard writes
 * during the user gesture, so call this before any await.
 */
export async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // fall through to the legacy path
        }
    }
    return legacyCopy(text);
}

function legacyCopy(text) {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '0';
    area.style.opacity = '0';
    area.style.fontSize = '16px'; // stops iOS from zooming
    document.body.appendChild(area);
    area.focus();
    area.setSelectionRange(0, text.length);
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }
    document.body.removeChild(area);
    return ok;
}

/** Web Share API when the phone has it; returns 'shared' | 'cancelled' | 'unsupported'. */
export async function shareLink({ title, text, url }) {
    if (!navigator.share) return 'unsupported';
    try {
        await navigator.share({ title, text, url });
        return 'shared';
    } catch (e) {
        return e?.name === 'AbortError' ? 'cancelled' : 'unsupported';
    }
}
