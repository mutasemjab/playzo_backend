const base = document.body.dataset.api;
const tokenKey = 'playzo.token';
export const loggedIn = () => !!localStorage.getItem(tokenKey);
export const signOut = () => localStorage.removeItem(tokenKey);

export async function api(path, method = 'GET', data) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json', lang: 'ar' };
    const multipart = data instanceof FormData;
    if (multipart) delete headers['Content-Type'];
    if (loggedIn()) headers.Authorization = 'Bearer ' + localStorage.getItem(tokenKey);
    const res = await fetch(base + '/' + path, {
        method,
        keepalive: /\/(?:pulse|finish)$/.test(path),
        headers,
        body: multipart ? data : JSON.stringify(data),
        signal: AbortSignal.timeout(15000),
    });
    if (res.status === 204) return;
    if (res.status === 401) signOut();
    const json = await res.json().catch(() => ({}));
    if (!res.ok)
        throw new Error(json.errors ? Object.values(json.errors)[0][0] : json.message || 'تعذر الاتصال');
    if (json.token) localStorage.setItem(tokenKey, json.token);
    return json;
}
