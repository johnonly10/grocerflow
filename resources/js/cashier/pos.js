import { confirmAction, showError } from '../libraries/sweetalert';
import { formatMoney } from '../shared/format';
import { requestJson } from '../shared/http';
import { Cart } from './cart';

const root = document.querySelector('[data-pos]');
const find = (name) => root.querySelector(`[data-pos-${name}]`);
const [search, grid, lines, total, change, form, submit, clear, status] = ['search', 'grid', 'lines', 'total', 'change', 'form', 'submit', 'clear', 'status'].map(find);

const cart = new Cart();
let products = [];
let searchTimer;
let latestSearch = 0;
let isPaying = false;
let discount = null;
let latestDiscountCheck = 0;
let isCheckingDiscount = false;
let discountError = '';
// Reused when a payment is retried, so the server never records the same cart twice.
let requestKey = newKey();

// crypto.randomUUID only exists on HTTPS and localhost; Herd serves http://*.test.
function newKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}

function element(tag, className, text = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;

    return node;
}

// On a phone the cart is below the products; the bar that leads to it is only useful until it is reached.
new IntersectionObserver(([entry]) => find('bar').classList.toggle('is-at-cart', entry.isIntersecting), { rootMargin: '0px 0px -40% 0px' }).observe(document.querySelector('#cart'));

function renderProducts() {
    grid.replaceChildren(
        ...products.map((product) => {
            const button = element('button', 'gf-product');
            button.type = 'button';
            button.dataset.productId = product.id;
            button.disabled = product.available < 1;
            button.append(
                element('strong', '', product.name),
                element('small', 'text-secondary', product.available < 1 ? 'Out of stock' : `${product.unit}, ${product.available} left`),
                element('span', 'gf-price gf-number', formatMoney(product.price)),
                ...(product.wholesale_price ? [element('small', 'text-secondary gf-number', `${formatMoney(product.wholesale_price)} from ${product.wholesale_min_quantity}`)] : []),
            );

            return button;
        }),
    );
    status.textContent = products.length ? '' : 'No products match this search.';
}

function renderCart() {
    lines.replaceChildren(
        ...cart.lines.map((line) => {
            const row = element('div', 'gf-cart-line');
            row.dataset.lineId = line.id;

            const name = element('div', 'text-break fw-medium', line.name);
            const price = element('small', 'text-secondary', `${formatMoney(cart.unitCents(line) / 100)} each${cart.isWholesale(line) ? ', wholesale' : ''}`);

            const stepper = element('div', 'gf-stepper');
            const step = (change, icon, label) => {
                const button = element('button', 'btn btn-outline-secondary');
                Object.assign(button, { type: 'button', ariaLabel: `${label} ${line.name}`, disabled: change < 0 ? line.quantity <= 1 : line.quantity >= line.available });
                button.dataset.step = change;
                button.append(element('i', `bi bi-${icon}`));

                return button;
            };
            const quantity = element('input', 'form-control gf-number');
            Object.assign(quantity, { type: 'number', min: 1, max: line.available, value: line.quantity, ariaLabel: `Quantity of ${line.name}` });

            stepper.append(step(-1, 'dash', 'One less'), quantity, step(1, 'plus', 'One more'));

            const remove = element('button', 'btn btn-link text-danger px-2');
            remove.type = 'button';
            remove.dataset.remove = '';
            remove.ariaLabel = `Remove ${line.name}`;
            remove.append(element('i', 'bi bi-trash3'));

            row.append(name, element('div', 'text-end fw-semibold gf-number', formatMoney((cart.unitCents(line) * line.quantity) / 100)), price, stepper, remove);

            return row;
        }),
    );

    if (!cart.lines.length) {
        lines.append(element('p', 'text-secondary my-3', 'Scan a barcode or choose a product to start.'));
    }

    renderPayment();
}

function payableCents() {
    return cart.totalCents - (discount?.cents ?? 0);
}

/** The exact amount, then the next amounts people usually hand over. */
function renderQuickCash() {
    const payable = payableCents();
    const quickCash = find('quick-cash');

    if (quickCash.dataset.payable === String(payable)) {
        return;
    }

    const rounded = [2000, 5000, 10000, 50000, 100000].map((bill) => Math.ceil(payable / bill) * bill).filter((cents) => cents > payable);
    const amounts = payable > 0 ? [payable, ...[...new Set(rounded)].sort((a, b) => a - b).slice(0, 3)] : [];
    quickCash.dataset.payable = payable;
    quickCash.replaceChildren(
        ...amounts.map((cents, index) => {
            const button = element('button', 'btn btn-outline-secondary gf-number', index ? formatMoney(cents / 100, 0) : 'Exact');
            button.type = 'button';
            button.dataset.cash = (cents / 100).toFixed(2);

            return button;
        }),
    );
}

function renderPayment() {
    const isCash = form.payment_method.value === 'cash';
    const tenderedCents = Math.round(Number(form.amount_tendered.value) * 100);

    find('cash').hidden = !isCash;
    find('reference').hidden = isCash;
    form.amount_tendered.required = isCash;
    form.provider_reference.required = !isCash;
    find('special').hidden = !form.special_type.value;
    find('discount-row').hidden = !discount;
    find('discount-error').textContent = discountError;
    find('discount-name').textContent = discount?.name ?? '';
    find('discount').textContent = discount ? `-${formatMoney(discount.cents / 100)}` : '';
    total.textContent = formatMoney(payableCents() / 100);
    const isShort = isCash && tenderedCents > 0 && tenderedCents < payableCents();
    find('change-label').textContent = isShort ? 'Still short' : 'Change';
    change.classList.toggle('is-short', isShort);
    change.textContent = formatMoney((tenderedCents > 0 ? Math.abs(tenderedCents - payableCents()) : 0) / 100);
    renderQuickCash();

    const count = cart.lines.reduce((sum, line) => sum + line.quantity, 0);
    find('bar').hidden = !count;
    find('bar-count').textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
    find('bar-total').textContent = total.textContent;
    submit.textContent = isPaying ? 'Saving the sale' : 'Complete sale';
    submit.disabled = isPaying || isCheckingDiscount || isShort || !cart.lines.length;
    clear.disabled = isPaying || !cart.lines.length;
}

/** The next payment is a different cart, so it needs a different key. */
function cartChanged() {
    requestKey = newKey();
    renderCart();
    checkDiscount();
}

function specialDiscount() {
    return form.special_type.value
        ? {
              type: form.special_type.value,
              id_number: form.special_id_number.value.trim(),
              holder_name: form.special_holder_name.value.trim(),
              used_elsewhere: form.special_used_elsewhere.value || null,
          }
        : null;
}

/** The part of the cart that both the discount check and the payment send. */
function cartRequest() {
    return {
        items: cart.lines.map(({ id, quantity }) => ({ product_id: id, quantity })),
        voucher_code: form.voucher_code?.value.trim() || null,
        special_discount: specialDiscount(),
    };
}

function wantsDiscount() {
    return Boolean(form.voucher_code?.value.trim() || form.special_type.value);
}

/** The server works out the discount, again after every cart change. */
async function checkDiscount() {
    const check = ++latestDiscountCheck;
    const special = specialDiscount();
    const isComplete = !special || (special.id_number && special.holder_name);
    discount = null;
    isCheckingDiscount = Boolean(wantsDiscount() && isComplete && cart.lines.length);
    discountError = '';
    renderPayment();

    if (!isCheckingDiscount) {
        return;
    }

    try {
        const result = await requestJson(root.dataset.discountUrl, { method: 'POST', body: cartRequest() });

        if (check === latestDiscountCheck) {
            discount = { name: result.name, cents: Math.round(Number(result.discount) * 100) };
            status.textContent = `${result.name} applied.`;
        }
    } catch (error) {
        if (check === latestDiscountCheck) {
            discountError = error.message;
        }
    }

    if (check === latestDiscountCheck) {
        isCheckingDiscount = false;
        renderPayment();
    }
}

function addToCart(product) {
    if (!cart.add(product)) {
        status.textContent = `No more ${product.name} in stock.`;
        return;
    }

    status.textContent = `${product.name} added.`;
    cartChanged();
}

async function loadProducts() {
    const searchNumber = ++latestSearch;
    const url = new URL(root.dataset.productsUrl);
    url.searchParams.set('search', search.value.trim());

    try {
        const { data } = await requestJson(url);

        // A slower, older search must not replace newer results.
        if (searchNumber === latestSearch) {
            products = data;
            renderProducts();
        }
    } catch (error) {
        status.textContent = error.message;
    }
}

search.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 250);
});

// Barcode scanners type the code and press Enter.
search.addEventListener('keydown', async (event) => {
    if (event.key !== 'Enter') {
        return;
    }

    event.preventDefault();
    clearTimeout(searchTimer);
    const code = search.value.trim();

    if (!code) {
        return;
    }

    // Clear at once, so a fast second scan does not join onto this code.
    search.value = '';

    try {
        const url = new URL(root.dataset.productsUrl);
        url.searchParams.set('search', code);
        const { data } = await requestJson(url);
        const match = data.find((product) => product.barcode === code || product.sku.toLowerCase() === code.toLowerCase());

        if (match) {
            addToCart(match);
        } else {
            latestSearch++;
            products = data;
            renderProducts();
            status.textContent = data.length ? `Choose a product for "${code}".` : `Nothing found for "${code}".`;
        }
    } catch (error) {
        status.textContent = error.message;
    }
});

grid.addEventListener('click', (event) => {
    const button = event.target.closest('[data-product-id]');

    if (button) {
        addToCart(products.find((product) => product.id === Number(button.dataset.productId)));

        // Ready for the next scan. On a touch screen this would open the keyboard.
        if (window.matchMedia('(pointer: fine)').matches) {
            search.focus({ preventScroll: true });
        }
    }
});

lines.addEventListener('change', (event) => {
    const row = event.target.closest('[data-line-id]');
    cart.setQuantity(Number(row.dataset.lineId), Number(event.target.value));
    cartChanged();
});

lines.addEventListener('click', (event) => {
    const button = event.target.closest('button');

    if (!button) {
        return;
    }

    const id = Number(button.closest('[data-line-id]').dataset.lineId);

    if ('remove' in button.dataset) {
        cart.remove(id);
        cartChanged();
        return;
    }

    cart.setQuantity(id, cart.lines.find((line) => line.id === id).quantity + Number(button.dataset.step));
    cartChanged();
    lines.querySelector(`[data-line-id="${id}"] [data-step="${button.dataset.step}"]`).focus();
});

find('quick-cash').addEventListener('click', (event) => {
    const button = event.target.closest('button');

    if (button) {
        form.amount_tendered.value = button.dataset.cash;
        renderPayment();
    }
});

// A scanner types like a keyboard. Without this, a scan is lost, or presses the last used button, when the search field is not active.
document.addEventListener('keydown', (event) => {
    const isPlainCharacter = event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;

    if (isPlainCharacter && !event.target.closest('input:not([type="radio"]), select, textarea, .swal2-container')) {
        search.focus();
    }
});

clear.addEventListener('click', async () => {
    if (await confirmAction('Remove every item from this cart?', 'Clear cart', true)) {
        cart.clear();
        cartChanged();
        loadProducts();
    }
});

form.addEventListener('input', renderPayment);

form.special_type.addEventListener('change', () => {
    cart.hasSpecialDiscount = Boolean(form.special_type.value);
    status.textContent = '';
    renderCart();
});

[form.voucher_code, form.special_type, form.special_id_number, form.special_holder_name, form.special_used_elsewhere].forEach((field) => field?.addEventListener('change', checkDiscount));

// Scanned codes and numbers end with Enter, which must not complete the sale.
form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && (lines.contains(event.target) && event.target.matches('input') || event.target.name.startsWith('special_') || ['voucher_code', 'member_number'].includes(event.target.name))) {
        event.preventDefault();
        event.target.blur();
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (isPaying || isCheckingDiscount || !cart.lines.length) {
        return;
    }

    // Without this, a refused discount would silently charge the full price.
    if (wantsDiscount() && !discount) {
        form.querySelectorAll('[data-pos-extra]').forEach((details) => (details.open = true));
        showError(`${discountError || 'Some details are missing.'} Correct the discount details, or clear them to charge the full price.`);
        return;
    }

    isPaying = true;
    renderPayment();
    const isCash = form.payment_method.value === 'cash';

    try {
        const { receipt_url: receiptUrl } = await requestJson(root.dataset.checkoutUrl, {
            method: 'POST',
            body: {
                request_key: requestKey,
                ...cartRequest(),
                expected_total: (payableCents() / 100).toFixed(2),
                payment_method: form.payment_method.value,
                amount_tendered: isCash ? form.amount_tendered.value : null,
                provider_reference: isCash ? null : form.provider_reference.value,
                member_number: form.member_number.value.trim() || null,
            },
        });
        window.location.assign(receiptUrl);
    } catch (error) {
        isPaying = false;
        checkDiscount();
        showError(error.message);
    }
});

renderCart();
loadProducts();
