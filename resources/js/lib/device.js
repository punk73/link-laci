// localStorage mirror of the httpOnly device-token cookie, so a phone whose
// cookies were cleared can still get back into its guest library.

import { api } from './api';

const KEY = 'linklaci.device';

export function saveDeviceToken(token) {
    try {
        localStorage.setItem(KEY, token);
    } catch {
        // private mode / storage full: the cookie still works
    }
}

export function clearDeviceToken() {
    try {
        localStorage.removeItem(KEY);
    } catch {
        // ignore
    }
}

export function storedDeviceToken() {
    try {
        return localStorage.getItem(KEY);
    } catch {
        return null;
    }
}

/** Returns true when a stored token logged this browser back in. */
export async function restoreFromStorage() {
    const token = storedDeviceToken();
    if (!token) return false;
    try {
        await api('/perangkat/pulihkan', { method: 'POST', body: { token } });
        return true;
    } catch (e) {
        if (e.status === 422) clearDeviceToken(); // revoked or unknown
        return false;
    }
}
