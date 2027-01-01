import JsBarcode from 'jsbarcode';

document.querySelectorAll('[data-barcode]').forEach((svg) => {
    JsBarcode(svg, svg.dataset.barcode, { format: 'CODE128', width: 1.6, height: 64, margin: 8, displayValue: false });
});
