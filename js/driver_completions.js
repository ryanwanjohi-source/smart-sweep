const driverEmail = sessionStorage.getItem('smartSweepEmail');
const driverRole = sessionStorage.getItem('smartSweepRole');
const completionControls = Array.from(document.querySelectorAll('[data-route-completion]'));

for (const control of completionControls) {
    control.hidden = driverRole !== 'Collection Driver';
}

if (driverRole === 'Collection Driver' && completionControls.length > 0) {
    async function getDriverMessages() {
        const response = await fetch(
            `api/driver_completions.php?email=${encodeURIComponent(driverEmail ?? '')}`,
            { headers: { Accept: 'application/json' } }
        );
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not load your completion messages.');
        }
        return result.messages;
    }

    async function sendCompletion(button) {
        const routeCode = button.dataset.completeRoute;
        const status = document.querySelector(`[data-completion-status="${routeCode}"]`);
        button.disabled = true;
        status.textContent = 'Sending completion message...';

        try {
            const response = await fetch('api/driver_completions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ email: driverEmail, route_code: routeCode }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'The completion message could not be sent.');
            }

            button.textContent = 'Message sent to dispatcher';
            status.textContent = result.message;
        } catch (error) {
            status.textContent = error.message || 'The completion message could not be sent.';
            button.disabled = false;
        }
    }

    for (const button of document.querySelectorAll('[data-complete-route]')) {
        const routeCode = button.dataset.completeRoute;
        const card = button.closest('[data-route-card]');
        const status = document.querySelector(`[data-completion-status="${routeCode}"]`);
        const routeStatus = card?.querySelector('.route-head .badge')?.textContent.trim();

        if (routeStatus === 'Completed') {
            button.hidden = true;
            status.textContent = 'This route is already completed.';
            continue;
        }

        button.addEventListener('click', () => sendCompletion(button));
    }

    getDriverMessages()
        .then((messages) => {
            for (const button of document.querySelectorAll('[data-complete-route]')) {
                const sentMessage = messages.find(
                    (message) => message.route_code === button.dataset.completeRoute
                );
                if (sentMessage) {
                    button.disabled = true;
                    button.textContent = 'Message sent to dispatcher';
                    document.querySelector(
                        `[data-completion-status="${sentMessage.route_code}"]`
                    ).textContent = sentMessage.message;
                }
            }
        })
        .catch((error) => {
            const status = document.querySelector('[data-completion-status]');
            if (status) {
                status.textContent = error.message || 'Could not load your completion messages.';
            }
        });
}
