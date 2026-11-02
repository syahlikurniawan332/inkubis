import { notify } from '@/notifications';

export async function fetchFile(url) {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok || response.headers.get('content-type')?.includes('text/html')) {
            const data = await response.json().catch(() => ({}));
            throw new Error(data.message || 'Berkas belum dapat dibuka. Periksa akses dan coba lagi.');
        }
        return URL.createObjectURL(await response.blob());
    } catch (error) {
        notify(error.message || 'Koneksi terputus. Coba lagi.', 'error');
        return null;
    }
}
export async function downloadFile(url, name) {
    const source = await fetchFile(url);
    if (!source) return;
    const link = document.createElement('a');
    link.href = source;
    link.download = name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(source), 1000);
}
