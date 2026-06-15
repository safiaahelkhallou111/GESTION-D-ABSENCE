document.addEventListener('DOMContentLoaded', function () {

    const alerts = document.querySelectorAll('.alert, .error-message, .success-message');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            if (alert.style.display !== 'none') {

                alert.style.transition = 'opacity 0.5s ease-out';
                alert.style.opacity = '0';
                setTimeout(function () {
                    alert.style.display = 'none';
                }, 500);
            }
        }, 5000);
    });

    const tableSearchInputs = document.querySelectorAll('[data-table-search]');
    tableSearchInputs.forEach(function (input) {
        const targetTableId = input.getAttribute('data-table-search');
        const table = document.getElementById(targetTableId);
        if (!table) return;

        input.addEventListener('keyup', function () {
            const filterValue = input.value.toLowerCase();
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(function (row) {
                let match = false;
                const cells = row.querySelectorAll('td');
                cells.forEach(function (cell) {
                    if (cell.textContent.toLowerCase().includes(filterValue)) {
                        match = true;
                    }
                });

                if (match) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
});