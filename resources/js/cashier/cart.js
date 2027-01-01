/** Cart state in centavos, so totals never pick up floating point errors. */
export class Cart {
    #lines = new Map();

    /** A senior citizen or PWD discount is taken off the regular price of basic goods. */
    hasSpecialDiscount = false;

    get lines() {
        return [...this.#lines.values()];
    }

    get totalCents() {
        return this.lines.reduce((sum, line) => sum + this.unitCents(line) * line.quantity, 0);
    }

    isWholesale(line) {
        return line.wholesale_price !== null && line.quantity >= line.wholesale_min_quantity && !(this.hasSpecialDiscount && line.is_basic_good);
    }

    /** The server works the price out again at payment. */
    unitCents(line) {
        return Math.round(Number(this.isWholesale(line) ? line.wholesale_price : line.price) * 100);
    }

    /** Returns false when the shelf has no more of this product. */
    add(product) {
        const quantity = (this.#lines.get(product.id)?.quantity ?? 0) + 1;

        if (quantity > product.available) {
            return false;
        }

        this.#lines.set(product.id, { ...product, quantity });

        return true;
    }

    setQuantity(id, quantity) {
        const line = this.#lines.get(id);

        if (line) {
            line.quantity = Math.min(Math.max(1, Math.trunc(quantity) || 1), line.available);
        }
    }

    remove(id) {
        this.#lines.delete(id);
    }

    clear() {
        this.#lines.clear();
    }
}
