
export const baseURL = () => {
    const host = window.location.hostname;
    const protocol = window.location.protocol;

    if (host === 'localhost' || host === '127.0.0.1') {
        return 'http://localhost:8000';
    }

    return `${protocol}//${host}`;
}
