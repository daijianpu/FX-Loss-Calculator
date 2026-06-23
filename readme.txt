=== FX Loss Calculator ===
Contributors: 840156
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 7.0
WC requires at least: 7.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Estimate target-currency payouts after payment fees, withdrawal costs and FX spread.

== Description ==

FX Loss Calculator is a lightweight admin-only tool for stores powered by WooCommerce. This plugin requires WooCommerce to calculate product and order payout estimates.

It does not change checkout prices, product prices, order totals, payment gateway behavior or frontend currency display.

The plugin downloads a public rate bundle through WP-Cron and stores it locally. Product pricing helpers, order estimates and dashboard reports use cached local data.

This plugin provides estimates only. It does not provide financial, accounting, tax or currency exchange advice. Actual payout may differ.

== Features ==

* Official rate service base-domain configuration.
* Hourly WP-Cron rate refresh and manual refresh.
* Strict rate bundle validation for 20 supported currencies.
* Editable payment profiles for PayPal, Stripe, Wise, bank transfer or custom methods.
* Product and variation payout estimates with target-currency reverse pricing.
* Order edit payout estimate using current cached rates.
* Cached dashboard sales and FX-loss estimates.
* Global admin bar summary for Live Rate and Net Rate.
* Rate Service page with large live-rate and estimated net-rate loss display.
* Dashboard setup status, default payout profile summary and cached report scope notes.
* HPOS compatibility declaration.

== Privacy ==

The plugin does not upload order, product, customer or administrator data. It only downloads a public exchange-rate bundle. It does not register public REST endpoints and does not add frontend advertising.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open FX Loss Calculator from the WordPress admin menu.
4. Refresh rates and configure your payment profiles.

== Changelog ==

= 1.2.9 =
* Fixed USD/CNY chart sync result handling so partial latest sync is no longer shown as full success.
* Cleared stale chart sync errors after fully successful chart synchronization.
* Improved USD/CNY chart labels, latest-rate display, and tooltip source details.
* Improved admin capability fallback when WooCommerce is inactive.
* Cleaned chart sync schedules and locks on uninstall/deactivation.

= 1.2.8 =
* Improved WordPress.org Plugin Check compliance for internationalization and output escaping.
* Added plugin license header metadata.
* Updated readme Tested up to value.
* Improved admin input sanitization where applicable.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.7 =
* Improved rate freshness checks by using a UTC timestamp instead of local time strings.
* Added clearer rate status labels such as Ready, Needs refresh, Stale and Not ready.
* Displayed zero net-rate values as 0.00 instead of 0.
* Kept Admin Bar Live Rate and Net Rate display unchanged.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.6 =
* Fixed Net Rate display when estimated payout is zero.
* Avoided misleading success notices when a rate refresh is already running.
* Aligned product editor rate formatting with the admin rate summary.
* Updated feature descriptions for Admin Bar and Rate Service rate summaries.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.5 =
* Cleared dashboard report cache whenever currency settings actually change, even if another rate setting fails to save.
* Improved Dashboard setup status wording for stale rate bundles.
* Kept Admin Bar Live Rate and Net Rate display unchanged.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.4 =
* Added clearer Dashboard setup status and default payout profile summaries.
* Added report-scope notes and skipped-order information to the Dashboard report.
* Added estimated rate loss and loss ratio details to the Rate Service page.
* Added Admin Bar hover guidance for Net Rate reference amount.
* Added Fill button hover guidance on WooCommerce product price helpers.
* Added a cache-cleared notice when currency settings change.
* Added a Payment Profiles note explaining how the default profile affects estimates.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.3 =
* Improved exchange-rate formatting for small currency rates.
* Kept Live Rate visible when Net Rate cannot be calculated.
* Made the Admin Bar rate summary available globally for authorized users.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.2 =
* Added a global admin bar rate summary with Live Rate and Net Rate.
* Added a large live-rate display to the Rate Service page.
* Fixed product editor live-rate note direction to show store currency to target currency.
* Added scoped Simple Product reverse-result alignment CSS.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.1 =
* Added clearer Payment Profiles instructions for adding, deleting and choosing defaults.
* Added a delete confirmation for Payment Profiles.
* Changed plugin money formatting to use ISO currency codes instead of currency symbols.
* Updated uninstall cleanup for target currency, dashboard report cache and report cron.
* Updated readme wording after removing the standalone calculator and reports pages.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.2.0 =
* Added configurable target currency for payout estimates and reverse pricing.
* Replaced hard-coded currency labels with dynamic ISO currency codes.
* Converted product and variation pricing helpers to use the selected target currency.
* Added cached dashboard sales and FX-loss estimates for recent periods.
* Moved report summaries into Dashboard and removed separate Calculator, Reports and Resources menus.
* Improved Payment Profiles table width on large admin screens.
* Kept Simple Product and Variation pricing layouts unchanged.

= 1.1.3 =
* Fixed variation calculated result colors for CNY and store-currency values.
* Added CSS fallback values for variation result color variables.
* Kept user-entered values black and calculated values deep red.
* Kept simple product and variation pricing behavior unchanged.

= 1.1.2 =
* Refined the WooCommerce variation price assistant into a compact vertical layout.
* Displayed reverse-calculated store prices beside the target CNY input.
* Moved the target currency label below the target CNY input.
* Made variation Fill buttons compact and aligned with the target input.
* Improved spacing in variation CNY and store-currency results.
* Kept the simple product inline assistant unchanged.

= 1.1.1 =
* Hardened variation assistant DOM insertion to avoid block elements inside variation form rows.
* Reduced unnecessary variation rescans by ignoring FX Loss Calculator helper mutations.
* Refreshed reverse price results when assistants are re-initialized.
* Placed the variation live-rate note inside the variable product panel.
* Improved variation Fill button spacing.
* Kept simple product inline pricing behavior unchanged.

= 1.1.0 =
* Added inline JPY-to-CNY payout estimates for WooCommerce variation regular and sale price fields.
* Added target-CNY reverse price fill controls for each variation price field.
* Refactored product price assistant JavaScript to use independent per-field keys.
* Added dynamic attachment for loaded, added and expanded variation rows.
* Preserved the simple product inline assistant layout and behavior.

= 1.0.7 =
* Compressed horizontal whitespace in the WooCommerce simple product pricing rows.
* Limited the main price input column width so reverse pricing controls move left.
* Tightened target-CNY input and Fill button spacing.
* Improved medium-width responsiveness to prevent right-side controls from being clipped.
* Preserved CNY/JPY result alignment, black user-entered values and deep-red calculated results.

= 1.0.6 =
* Reduced wasted left-side space in the WooCommerce simple product pricing rows.
* Moved the inline price assistant layout left by tightening the assisted field grid and label column.
* Improved horizontal space for the reverse target-CNY controls on smaller screens.
* Preserved CNY/JPY result alignment, black user-entered values and deep-red calculated results.

= 1.0.5 =
* Fine-tuned the simple product inline price assistant alignment.
* Aligned reverse calculated store-price results under the target CNY input column.
* Aligned reverse currency labels under the target currency label column.
* Improved horizontal alignment between left CNY estimates and right store-currency results.
* Kept black user-entered values and deep-red calculated results.

= 1.0.4 =
* Reworked the simple product inline pricing assistant into a two-row, two-column layout.
* Displayed reverse calculated store prices as prominent text instead of readonly inputs.
* Unified color semantics: user-entered values stay black, calculated results use deep red.
* Aligned forward CNY estimates and reverse store-currency results on the same result row.
* Kept the live rate footer, compact CNY display and no-auto-save behavior.

= 1.0.3 =
* Refined the product price inline assistant layout for WooCommerce simple products.
* Stabilized the target-CNY reverse pricing controls into fixed horizontal columns.
* Improved spacing between currency labels, required store price and Fill buttons.
* Kept CNY payout estimates below the Regular and Sale price fields.
* Kept the shared live-rate footer note and compact CNY display.

= 1.0.2 =
* Moved CNY payout results below the WooCommerce Regular and Sale price fields.
* Removed duplicate Estimated payout text from the reverse pricing controls.
* Aligned target-CNY reverse pricing controls on one horizontal row.
* Moved rate source and updated time into one shared bottom note.
* Added compact CNY display formatting for product price estimates.
* Cleaned release package artifacts such as nested ZIP and hidden tool directories.

= 1.0.1 =
* Added an inline WooCommerce product price conversion assistant for simple products.
* Added live calculation-currency to CNY payout estimates below Regular and Sale price fields.
* Added independent target-CNY reverse price and fill controls for Regular and Sale price.
* Removed the duplicate product-side calculator box.
* Kept the standalone calculator page and order estimator unchanged.

= 1.0.0 =
Initial MVP.
