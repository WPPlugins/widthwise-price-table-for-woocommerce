=== Widthwise – Width × Height Price Table for WooCommerce ===
Contributors: rovexo
Tags: woocommerce, made to measure, price table, custom size, product options
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sell made-to-measure products. Paste a width and height price table; customers enter their size and see the price.

== Description ==

Blinds, glass, shelves, fabric, frames: if your supplier gives you a price table with widths across the top and heights down the side, Widthwise puts it to work in your shop.

Paste the table from your spreadsheet into the product. On the product page, customers enter their width and height and see the price right away. That price goes into the cart and the order.

= What it does =

* **Reads your spreadsheet.** Copy the cells and paste them. Tabs, semicolons and pipes work, and so do prices such as 1,234.50 or 1.234,50.
* **Charges the next larger size.** A size between two columns costs what the larger one costs, as is usual for made-to-measure goods.
* **Leaves gaps where you want them.** Leave a cell empty if you do not make that size.
* **Checks sizes.** Smallest sizes, largest sizes and the precision you can make are checked in the browser and again on the server.
* **Keeps the size with the order.** It shows in the cart, at checkout, in emails and in the order, and it comes along with "Order again".
* **Shows a "From" price** in product lists, so sorting and filtering by price keep working.
* Millimetres, centimetres, metres, inches and feet.
* Respects your tax settings. Works with the cart and checkout blocks and with High-Performance Order Storage.

= What it does not do =

One table per simple product. Variable products, several tables per product and formulas are not part of this plugin.

= Made by the CBX team =

Widthwise is free and complete; there is no paid version. We make [CBX, a product configurator](https://www.cbx-configurator.com) for products with options that depend on each other, rules and price formulas. More about Widthwise is in the [documentation](https://www.cbx-configurator.com/en/free-plugins/size-price-table-woocommerce).

== Installation ==

1. Install and activate the plugin. WooCommerce has to be active.
2. Open a simple product and choose the tab **Size prices**.
3. Tick **Price by size**, choose the unit and paste your price table.
4. Update the product. The stored prices appear below the field, so you can check them.

== Frequently Asked Questions ==

= What does the table have to look like? =

Widths in the first row, heights in the first column, prices in between. The first cell stays empty:

`;60;80;100
60;49;59;69
80;55;66;78`

= What does a size between two columns cost? =

The price of the next larger width and height. With the table above, 70 × 75 costs 66.

= Are the prices with or without tax? =

They are treated like any other product price: your WooCommerce tax settings decide.

= Can I use it with variable products? =

No, only with simple products.

= Does it send data anywhere? =

No. The plugin contacts no other server and stores nothing about your customers beyond the size in their cart and order.

== Screenshots ==

1. Customers enter their size and see the price at once.
2. The size and its price in the cart.
3. Paste the price table from your spreadsheet. The stored prices appear below.

== Changelog ==

= 1.0.0 =
* First release.
