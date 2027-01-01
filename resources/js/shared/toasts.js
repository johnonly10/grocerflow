import { Toast } from '../bootstrap';

/** Shows the flash messages rendered by the shared.flash component. */
export function initToasts() {
    document.querySelectorAll('[data-flash]').forEach((element) => Toast.getOrCreateInstance(element).show());
}
