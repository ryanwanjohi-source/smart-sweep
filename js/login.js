const loginForm = document.getElementById('login-form');
const loginMessage = document.getElementById('login-message');

const rolePages = {
    Administrator: 'admin.html',
    Dispatcher: 'dispatcher.html',
    'Collection Driver': 'routes.html',
    Accountant: 'reports.html',
    Resident: 'dashboard.html',
};

function getSavedSession() {
    return {
        name: sessionStorage.getItem('smartSweepName') ?? localStorage.getItem('smartSweepName'),
        role: sessionStorage.getItem('smartSweepRole') ?? localStorage.getItem('smartSweepRole'),
        email: sessionStorage.getItem('smartSweepEmail') ?? localStorage.getItem('smartSweepEmail'),
    };
}

const savedSession = getSavedSession();
if (savedSession.name && savedSession.role && rolePages[savedSession.role]) {
    window.location.replace(rolePages[savedSession.role]);
}

loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    sessionStorage.removeItem('smartSweepName');
    sessionStorage.removeItem('smartSweepRole');
    sessionStorage.removeItem('smartSweepEmail');
    localStorage.removeItem('smartSweepName');
    localStorage.removeItem('smartSweepRole');
    localStorage.removeItem('smartSweepEmail');

    const submitButton = loginForm.querySelector('button[type="submit"]');
    submitButton.disabled = true;
    loginMessage.textContent = '';

    try {
        const response = await fetch(loginForm.action, {
            method: 'POST',
            body: new FormData(loginForm),
            headers: { Accept: 'application/json' },
        });
        const result = await response.json();

        if (!response.ok) {
            loginMessage.textContent = result.error || 'Unable to log in. Check your email and password.';
            return;
        }

        sessionStorage.setItem('smartSweepName', result.name);
        sessionStorage.setItem('smartSweepRole', result.role);
        sessionStorage.setItem('smartSweepEmail', result.email);

        if (document.getElementById('remember-login')?.checked) {
            localStorage.setItem('smartSweepName', result.name);
            localStorage.setItem('smartSweepRole', result.role);
            localStorage.setItem('smartSweepEmail', result.email);
        }
        window.location.assign(result.page);
    } catch {
        loginMessage.textContent = 'Could not contact the login endpoint. Open http://127.0.0.1:8000/login.html using the PHP server, not a local file or static preview.';
    } finally {
        submitButton.disabled = false;
    }
});
