# Frontend testing

There is no automated browser suite. Check by hand after changing CSS, JavaScript or a layout:

- [ ] `npm run build` finishes.
- [ ] The console shows no errors.
- [ ] Nothing scrolls sideways at 375 px, the menu opens and closes, and the bottom bar of the Cashier and Customer areas covers nothing.
- [ ] Every control works with the keyboard and shows its focus.
- [ ] Sell page: scan or type a code and press Enter, scan again after pressing another button, change a quantity, type too little cash, pay by cash and by card, enter an unknown member number.
- [ ] Voucher: enter a valid and a wrong code, change a quantity, and check that a wrong code stops the sale and shows the reason above the total.
- [ ] Wholesale price: reach the quantity in the cart, go below it again, and try it with a senior citizen discount and with a voucher.
- [ ] Senior citizen or PWD discount: try missing details, then a full set, and check the receipt.
- [ ] Purchase order: add and remove product rows.
- [ ] Member card: a real scanner reads the barcode from a phone screen.
- [ ] Charts draw on the Admin and Super Admin home pages.
- [ ] A receipt and a shelf label print without the menu.

Check in Chrome, Edge, Firefox and Safari before a release.
