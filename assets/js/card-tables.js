/* TransiStock: tampilkan setiap record tabel sebagai kartu informasi */
(function () {
    'use strict';

    function convertTablesToCards() {
        document.querySelectorAll('table').forEach(function (table) {
            if (table.dataset.cardsReady === '1') return;

            var headers = Array.from(table.querySelectorAll('thead th')).map(function (th) {
                return th.textContent.trim().replace(/\s+/g, ' ');
            });

            var body = table.querySelector('tbody');
            if (!body) return;

            table.dataset.cardsReady = '1';
            table.classList.add('records-as-cards');

            Array.from(body.querySelectorAll(':scope > tr')).forEach(function (row) {
                var cells = Array.from(row.children).filter(function (cell) {
                    return cell.tagName === 'TD' || cell.tagName === 'TH';
                });

                if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                    row.classList.add('record-card-empty');
                    cells[0].setAttribute('colspan', '1');
                    return;
                }

                row.classList.add('record-card');
                cells.forEach(function (cell, index) {
                    cell.setAttribute('data-label', headers[index] || ('Informasi ' + (index + 1)));
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', convertTablesToCards);
    } else {
        convertTablesToCards();
    }
})();
