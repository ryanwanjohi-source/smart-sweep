const userName = sessionStorage.getItem('smartSweepName') ?? localStorage.getItem('smartSweepName');
const userRole = sessionStorage.getItem('smartSweepRole') ?? localStorage.getItem('smartSweepRole');
const userEmail = sessionStorage.getItem('smartSweepEmail') ?? localStorage.getItem('smartSweepEmail');
if (userName && userRole) {
    sessionStorage.setItem('smartSweepName', userName);
    sessionStorage.setItem('smartSweepRole', userRole);
    if (userEmail) {
        sessionStorage.setItem('smartSweepEmail', userEmail);
    }
}
const userDisplay = document.querySelector('.top .user');
const rolePages = new Map([
    ['Administrator', ['admin.html', 'users.html', 'new_user.html']],
    ['Dispatcher', ['dispatcher.html', 'schedule_route.html']],
    ['Collection Driver', ['routes.html', 'schedule_route.html']],
    ['Accountant', ['reports.html', 'pay.html']],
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
