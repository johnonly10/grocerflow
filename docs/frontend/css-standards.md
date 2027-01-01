# CSS standards

- Colours, radii and transitions are `--gf-*` variables in `base/variables.css`. Do not write hex colours elsewhere, except white, the barcode, and the in-between tints of a hover or border.
- Theme Bootstrap by setting its `--bs-*` variables, not by overriding its rules.
- Prefix custom classes with `gf-`.
- Put styles for one page in that role's folder and load them only on that page.
- Use `gf-number` on money and quantities, so digits line up.
- `!important` is allowed only for the print and reduced-motion rules, and to replace a Bootstrap rule that uses it.
- Buttons and fields are `--gf-control-height` high: 40 px with a mouse, 44 px on a touch screen. The Sell page always uses 44 px.
- Text has a contrast of at least 4.5 to 1. `--gf-accent` and `--gf-warning` are too light for text; use `--gf-primary` and `--gf-warning-dark`.
- White leads. Green marks the main action, the current page and good news. Use `--gf-primary-dark` for page titles, and as a background only for the member card, the aisle sign and the sign-in panel.
- Limit the width of a form with `gf-form-width` and of a receipt with `gf-receipt-width`.
- Animate only to show a change, in 0.25 seconds or less. `base.css` switches motion off for people who ask for that.
