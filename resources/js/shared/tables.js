/** Gives each cell its column name, so tables.css can show rows as blocks on a phone. */
export function initTables() {
    document.querySelectorAll('table[data-stack]').forEach((table) => {
        const labels = [...table.tHead.rows[0].cells].map((cell) => cell.textContent.trim());
        table.classList.add('gf-stack');
        // Changing how a table is displayed makes screen readers forget that it is one.
        table.setAttribute('role', 'table');

        [...table.rows].forEach((row) => {
            row.setAttribute('role', 'row');
            let column = 0;

            [...row.cells].forEach((cell) => {
                const isHeading = row.parentElement === table.tHead;
                cell.setAttribute('role', isHeading ? 'columnheader' : cell.tagName === 'TH' ? 'rowheader' : 'cell');

                if (!isHeading && !['Action', 'Actions'].includes(labels[column])) {
                    cell.dataset.label = labels[column] ?? '';
                }

                cell.classList.toggle('gf-blank', !cell.textContent.trim() && !cell.children.length);
                column += cell.colSpan;
            });
        });
    });
}
