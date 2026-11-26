const routeDriverElements = Array.from(
    document.querySelectorAll('[data-route-code][data-default-driver]')
);
const routeCards = Array.from(document.querySelectorAll('[data-route-card]'));
const currentUserName = sessionStorage.getItem('smartSweepName');
const currentUserRole = sessionStorage.getItem('smartSweepRole');

function showRouteDrivers() {
    for (const element of routeDriverElements) {
        const routeCode = element.dataset.routeCode;
        const defaultDriver = element.dataset.defaultDriver;
        const assignedDriver = localStorage.getItem(`smartSweep:route:${routeCode}`);
        element.textContent = assignedDriver ?? defaultDriver;
    }

    let visibleRouteCount = 0;
    for (const card of routeCards) {
        const routeCode = card.dataset.routeCard;
        const driverElement = routeDriverElements.find(
            (element) => element.dataset.routeCode === routeCode
        );
        card.hidden = currentUserRole === 'Collection Driver'
            && driverElement?.textContent !== currentUserName;
        if (!card.hidden) {
            visibleRouteCount++;
        }
    }

    const routeCounts = { completed: 0, inProgress: 0, planned: 0 };
    for (const card of routeCards) {
        if (card.hidden) {
            continue;
        }
        const status = card.querySelector('.route-head .badge')?.textContent.trim().toLowerCase();
        if (status === 'completed') {
            routeCounts.completed++;
        } else if (status === 'in progress') {
            routeCounts.inProgress++;
        } else if (status === 'planned') {
            routeCounts.planned++;
        }
    }

    document.getElementById('driver-route-count')?.replaceChildren(String(visibleRouteCount));
    document.getElementById('driver-completed-count')?.replaceChildren(String(routeCounts.completed));
    document.getElementById('driver-progress-count')?.replaceChildren(String(routeCounts.inProgress));
    document.getElementById('driver-planned-count')?.replaceChildren(String(routeCounts.planned));

    const emptyMessage = document.getElementById('no-driver-routes');
    if (emptyMessage) {
        emptyMessage.hidden = currentUserRole !== 'Collection Driver' || visibleRouteCount > 0;
    }
}

showRouteDrivers();

const assignmentForm = document.getElementById('route-assignment-form');

if (assignmentForm) {
    const statusMessage = document.getElementById('assignment-status');

    assignmentForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const routeCode = assignmentForm.elements.route.value;
        const driver = assignmentForm.elements.driver.value;
        const routeExists = routeDriverElements.some(
            (element) => element.dataset.routeCode === routeCode
        );

        if (!routeExists || !driver) {
            statusMessage.textContent = 'Choose a route and a driver.';
            return;
        }

        localStorage.setItem(`smartSweep:route:${routeCode}`, driver);
        showRouteDrivers();
        statusMessage.textContent = `${routeCode} assigned to ${driver}. Saved in this browser.`;
    });
}
