# Frontend library inventory

## Installed

| Library | Used for | Loaded |
| --- | --- | --- |
| Bootstrap, with Popper | Interface | Every page |
| Bootstrap Icons | Icons | Every page |
| SweetAlert2 | Confirmations and checkout errors | The Sell page, or when a confirmation opens |
| Chart.js | Sales charts | Pages with a chart |
| JsBarcode | Barcodes | Member card, vouchers and product pages |

## Evaluated and not installed

| Library | Reason | Install when |
| --- | --- | --- |
| DataTables | Lists are searched and paginated by the server | A table needs sorting on many columns or export |
| Flatpickr | The browser's own date field covers the current forms | A page needs a range picker |
| Tom Select | Selects are short, except the product lists | Those lists become slow to use, at roughly 500 products |
| Inputmask | Number fields and server validation are enough | A strict input format is required |
| FilePond | Plain file fields cover product, banner and incident images | Many files at once need progress bars |
| html5-qrcode | USB and Bluetooth scanners type into the search field | Scanning with a camera is required |
| ApexCharts | Chart.js covers every chart | Chart.js cannot draw a required chart |
| Lucide, Font Awesome | Bootstrap Icons is the one icon set | An essential icon is missing |
| Tailwind CSS | Removed; it conflicts with the Bootstrap standard | Never |
