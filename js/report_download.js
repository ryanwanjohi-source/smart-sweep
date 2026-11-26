const downloadReportButton = document.getElementById('download-report');

downloadReportButton.addEventListener('click', () => {
    const csvValue = (value) => `"${String(value).replace(/\s+/g, ' ').trim().replace(/"/g, '""')}"`;
    const rows = [
        ['Smart Sweep — Accountant Report'],
        ['Generated', new Date().toLocaleDateString()],
        [],
        ['Summary'],
        ['Metric', 'Value', 'Notes'],
    ];

    for (const card of document.querySelectorAll('.cards .card')) {
        rows.push(Array.from(card.querySelectorAll('.card-title, .number, .note'), (item) => item.textContent));
    }

    for (const box of document.querySelectorAll('.content .box')) {
        const heading = box.querySelector('.box-head h2')?.textContent.trim();
        const table = box.querySelector('table');
        if (!heading || !table) {
            continue;
        }

        rows.push([], [heading]);
        for (const tableRow of table.rows) {
            rows.push(Array.from(tableRow.cells, (cell) => cell.textContent));
        }
    }

    const csv = `\uFEFF${rows.map((row) => row.map(csvValue).join(',')).join('\r\n')}`;
    const downloadUrl = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = downloadUrl;
    link.download = `smart-sweep-accountant-report-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
});
