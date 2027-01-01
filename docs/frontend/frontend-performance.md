# Frontend performance

Compressed sizes from `npm run build`, January 2027:

| File | Size | Loaded |
| --- | --- | --- |
| `app.css` | 50 kB | Every page |
| `app.js` | 25 kB | Every page |
| Chart.js | 56 kB | Pages with a chart |
| SweetAlert2 | 21 kB | The Sell page, or on demand |
| JsBarcode | 11 kB | Member card, vouchers and product pages |

- Add `loading="lazy"`, `width` and `height` to images below the first screen.
- Fonts come from the operating system, so builds and pages make no font requests.
- Paginate every list that can grow.
