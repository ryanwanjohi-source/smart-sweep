const currentPage = window.location.pathname.split('/').pop();
const phpPages = new Set(['login.html', 'signup.html', 'new_user.html']);
const isLocalHost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
const isUnsupportedOrigin = window.location.protocol === 'file:'
    || (isLocalHost && window.location.port !== '8000');

if (phpPages.has(currentPage) && isUnsupportedOrigin) {
    window.location.replace(`http://127.0.0.1:8000/${currentPage}`);
}
