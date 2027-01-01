/** Small helps for every form: show a password, go to the first mistake, and prevent sending twice. */
export function initForms() {
    document.querySelectorAll('input[type="password"]').forEach(addPasswordToggle);
    document.querySelector('.is-invalid')?.focus();

    // Runs after the confirmation question, which cancels the event until the person agrees.
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented || event.target.method === 'get') {
            return;
        }

        // After this event, because a disabled button would not send its own value.
        setTimeout(() => {
            event.target.querySelectorAll('button:not([type="button"])').forEach((button) => (button.disabled = true));
            event.submitter?.classList.add('is-loading');
        });
    });

    // The browser's Back button can restore the page with its buttons still off.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            window.location.reload();
        }
    });
}

function addPasswordToggle(input) {
    const group = document.createElement('div');
    const button = document.createElement('button');
    group.className = 'input-group has-validation';
    button.type = 'button';
    button.className = 'btn btn-outline-secondary';
    button.textContent = 'Show';
    button.setAttribute('aria-label', 'Show password');
    input.replaceWith(group);
    group.append(input, button);

    const help = document.getElementById(input.getAttribute('aria-describedby'));
    if (help?.classList.contains('invalid-feedback')) {
        group.append(help);
    }

    button.addEventListener('click', () => {
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Hide' : 'Show';
        button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
}
