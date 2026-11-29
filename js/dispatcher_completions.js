const dispatcherEmail = sessionStorage.getItem('smartSweepEmail');
const completionMessagesBody = document.getElementById('completion-messages');
const completionMessagesStatus = document.getElementById('completion-messages-status');
let loadingCompletionMessages = false;

async function loadCompletionMessages() {
    if (loadingCompletionMessages) {
        return;
    }
    loadingCompletionMessages = true;

    try {
        const response = await fetch(
            `api/driver_completions.php?email=${encodeURIComponent(dispatcherEmail ?? '')}`,
            { headers: { Accept: 'application/json' } }
        );
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not load driver completion messages.');
        }

        completionMessagesBody.replaceChildren();
        if (result.messages.length === 0) {
            completionMessagesStatus.textContent = 'No driver completion messages yet.';
            return;
        }

        for (const message of result.messages) {
            const row = document.createElement('tr');
            for (const value of [
                message.created_at,
                message.driver_name,
                message.route_code,
                message.message,
            ]) {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.append(cell);
            }
            completionMessagesBody.append(row);
        }
        completionMessagesStatus.textContent = 'Updates automatically while this page is open.';
    } catch (error) {
        completionMessagesStatus.textContent =
            error.message || 'Could not load driver completion messages.';
    } finally {
        loadingCompletionMessages = false;
    }
}

loadCompletionMessages();
window.setInterval(loadCompletionMessages, 15000);
