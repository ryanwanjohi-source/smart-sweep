const demoAccounts = new Map([
    ['admin', { name: 'Ryan Wachira', role: 'Administrator', page: 'admin.html' }],
    ['dkamau', { name: 'David Kamau', role: 'Dispatcher', page: 'dispatcher.html' }],
    ['jmwangi', { name: 'James Mwangi', role: 'Collection Driver', page: 'routes.html' }],
    ['potieno', { name: 'Peter Otieno', role: 'Collection Driver', page: 'routes.html' }],
    ['awambwi', { name: 'Ann Wambui', role: 'Accountant', page: 'reports.html' }],
    ['awambui', { name: 'Ann Wambui', role: 'Accountant', page: 'reports.html' }],
    ['gachieng', { name: 'Grace Achieng', role: 'Resident', page: 'dashboard.html' }],
    ['fnjeri', { name: 'Faith Njeri', role: 'Resident', page: 'dashboard.html' }],
    ['jkiprop', { name: 'John Kiprop', role: 'Resident', page: 'dashboard.html' }],
]);

const loginForm = document.getElementById('login-form');
const loginMessage = document.getElementById('login-message');

loginForm.addEventListener('submit', (event) => {
    event.preventDefault();
    sessionStorage.removeItem('smartSweepName');
    sessionStorage.removeItem('smartSweepRole');

    const username = loginForm.elements.username.value.trim().toLowerCase();
    const account = demoAccounts.get(username);

    if (!account) {
        loginMessage.textContent = 'Username not recognized. Use one of the demo usernames listed above.';
        return;
    }

    sessionStorage.setItem('smartSweepName', account.name);
    sessionStorage.setItem('smartSweepRole', account.role);
    window.location.assign(account.page);
});
