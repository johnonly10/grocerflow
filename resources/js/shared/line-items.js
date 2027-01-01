/** Adds and removes rows in the shared.line-items component. */
export function initLineItems() {
    document.querySelectorAll('[data-line-items]').forEach((root) => {
        const rows = root.querySelector('[data-line-rows]');
        let nextIndex = Number(root.dataset.nextIndex);

        root.addEventListener('click', (event) => {
            if (event.target.closest('[data-line-add]')) {
                rows.insertAdjacentHTML('beforeend', root.querySelector('template').innerHTML.replaceAll('__INDEX__', nextIndex++));
                rows.lastElementChild.querySelector('select').focus();
            }

            if (event.target.closest('[data-line-remove]') && rows.children.length > 1) {
                event.target.closest('[data-line]').remove();
            }
        });
    });
}
