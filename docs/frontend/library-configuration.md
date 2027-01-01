# Library configuration

| File | Sets up |
| --- | --- |
| `resources/js/bootstrap.js` | Which Bootstrap plugins are included |
| `resources/js/libraries/sweetalert.js` | Dialog buttons, `confirmAction()` and `showError()` |
| `resources/js/libraries/chart.js` | Registered chart types, colours and money format |
| `resources/js/shared/barcode.js` | Barcode format (CODE128) |

Chart.js includes only the parts it registers. To add a line chart, register `LineController`, `LineElement` and `PointElement`.
