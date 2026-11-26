const userName = sessionStorage.getItem('smartSweepName');
const userRole = sessionStorage.getItem('smartSweepRole');
const userDisplay = document.querySelector('.top .user');
const rolePages = new Map([
    ['Administrator', ['admin.html']],
    ['Dispatcher', ['dispatcher.html']],
    ['Collection Driver', ['routes.html']],
    ['Accountant', ['reports.html']],
    ['Resident', ['dashboard.html', 'bins.html', 'register_bin.html', 'new_bin.php', 'pay.html', 'reviews.html']],
]);
const allowedPages = rolePages.get(userRole) ?? [];
const currentPage = window.location.pathname.split('/').pop() || 'index.html';

if (!userName || !allowedPages.includes(currentPage)) {
    window.location.replace(allowedPages[0] ?? 'login.html');
}

if (userName && userRole && userDisplay) {
    const roleLabel = document.createElement('small');
    roleLabel.textContent = userRole;
    userDisplay.replaceChildren(document.createTextNode(userName), roleLabel);
}
