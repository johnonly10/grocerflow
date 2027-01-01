# JavaScript standards

- ES modules, `const` and `let`, `async` and `await`. No jQuery and no global variables.
- Attach behaviour to `data-*` attributes, not to style classes.
- Use event delegation for content that changes.
- Call the server with `requestJson()` from `shared/http.js`. It adds the CSRF token and turns failures into messages you can show.
- Insert server data with `textContent`, never `innerHTML`.
- Calculate money in centavos as whole numbers. The server's result is final.

| You need | Use |
| --- | --- |
| A confirmation before a form is sent | `data-confirm="Question?"` and `data-confirm-button="Archive"` on the form. The dialog's button is red when the form was sent with a `btn-outline-danger` button |
| A table that stacks on a phone | `x-shared.table`; `shared/tables.js` adds the column names |
| A password field with a Show button | `x-shared.forms.input` with `type="password"` |
| A form that cannot be sent twice | Nothing; `shared/forms.js` disables the button and shows a spinner after sending |
| A print button | `data-print` |
| A button that prints only the shelf label | `data-print-label` |
| A short message after a redirect | `->with('success', '...')` or `->with('error', '...')` |
