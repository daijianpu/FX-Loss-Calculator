=== FX Loss Calculator ===
Contributors: daijianpu
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.0
WC requires at least: 7.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Estimate WooCommerce payout amounts in a target currency after payment fees, withdrawal costs and FX spread.

== Description ==

FX Loss Calculator is an admin-only WooCommerce tool for cross-border store owners who want a clearer estimate of how much money may remain after payment processing fees, withdrawal fees and exchange-rate spread.

Many WooCommerce stores sell in one currency but review their final payout in another currency. For example, a store may price products in USD, JPY or EUR, while the business owner wants to estimate the final amount in CNY or another target currency. FX Loss Calculator helps administrators compare the live exchange rate, estimated net rate, payment profile fees and expected target-currency payout.

The plugin is designed for store administration and decision support. It does not change checkout prices, product prices, order totals, payment gateway behavior, tax calculations or frontend currency display.

Rates are downloaded from the configured rate service by WP-Cron and stored locally. Product helpers, order estimates, dashboard reports and exchange-rate charts use cached local data so the plugin does not need to request remote rate data on every admin page load.

This plugin provides estimates only. It does not provide financial, accounting, tax, legal or currency exchange advice. Actual payouts may differ because payment providers, banks and exchange services may use their own fees, rates, timing rules and settlement policies.

== Main Features ==

* Configure a rate service base domain and refresh exchange-rate data from the WordPress admin.
* Select a Calculation Currency for store prices, order amounts and fixed fees.
* Select a Target Currency for payout estimates, reverse pricing and dashboard reports.
* Store the rate bundle locally and refresh it by WP-Cron or manual refresh.
* Validate the rate bundle before it is used by product, order and dashboard estimates.
* Create editable payment profiles for PayPal, Stripe, Wise, bank transfer or custom payout methods.
* Set one default payment profile for estimates.
* Estimate product and variation payouts directly inside WooCommerce product editing screens.
* Use reverse pricing helpers to estimate the store price required for a target-currency payout amount.
* Show order payout estimates in the WooCommerce order edit screen using the current cached rates.
* Display dashboard summaries for recent sales, estimated payout and estimated FX/payment loss.
* Show a global admin bar summary for Live Rate and Net Rate for authorized administrators.
* Display live-rate and estimated net-rate loss information on the Rate Service page.
* Display USD/CNY exchange-rate charts for short-term and historical reference.
* Include HPOS compatibility declaration.

== How It Works ==

FX Loss Calculator uses four main settings:

1. Calculation Currency
   This is the currency used to interpret product prices, order amounts and fixed fees. In most stores, this should match the WooCommerce store currency.

2. Target Currency
   This is the currency used for payout estimates, reverse pricing, order estimates and dashboard reports.

3. Rate Service
   This is the base domain used to download the public exchange-rate bundle. The plugin stores the validated bundle locally.

4. Payment Profiles
   A payment profile describes the estimated cost of a payout channel, such as percentage fees, fixed fees, withdrawal fees or exchange-rate spread. The default profile is used by product helpers, order estimates and dashboard summaries unless another profile is selected in a supported admin screen.

The plugin then combines the cached exchange-rate data with the selected payment profile to estimate how much target currency may remain after fees and spread.

== Getting Started ==

After activation, open FX Loss Calculator in the WordPress admin menu and complete these steps:

1. Open Rate Service.
2. Enter the official rate service base domain.
3. Choose the Calculation Currency.
4. Choose the Target Currency.
5. Save the settings.
6. Refresh the rate bundle.
7. Open Payment Profiles.
8. Create or edit a payment profile for your payout channel.
9. Choose a default payment profile.
10. Open a WooCommerce product or order to review payout estimates.

The Rate Service settings area may be locked after saving to help prevent accidental changes. Use Unlock settings before editing the rate service domain or currency settings again.

== Product Price Helpers ==

On supported WooCommerce product edit screens, the plugin can display payout estimates beside product price fields. Administrators can use these estimates to understand how a product price may convert into a target-currency payout after payment profile costs.

The reverse pricing helper can also estimate the store price required to reach a desired target-currency payout amount. This is only an estimate and does not automatically change the product price unless an administrator chooses to copy or fill a calculated value.

== Order Estimates ==

On WooCommerce order edit screens, the plugin can estimate target-currency payout values using current cached rates and the selected or default payment profile. These estimates are for administrative reference and do not change the order total, order currency, payment status or accounting records.

If an order currency is different from the selected Calculation Currency, the plugin may skip or label the estimate to avoid misleading results.

== Dashboard Reports ==

The Dashboard summarizes recent store activity and estimated payout loss using cached local data. Reports are designed to help administrators review patterns and possible FX/payment loss, not to replace accounting reports.

Dashboard data may be cached for performance. If currency settings or payment profiles change, the plugin clears relevant report cache where needed.

== Exchange-Rate Charts ==

The plugin stores selected exchange-rate history locally and can show short-term and historical chart views for reference. Historical rates are for reference only. They may not match the exact rate used by a payment provider, card network, bank or payout service at settlement time.

== Important Notes ==

* FX Loss Calculator is an admin-only tool.
* It does not add frontend checkout currency conversion.
* It does not modify WooCommerce product prices automatically.
* It does not modify WooCommerce order totals.
* It does not replace payment gateway reports.
* It does not guarantee actual payout amounts.
* It does not provide financial, accounting, legal, tax or currency exchange advice.

== Privacy ==

FX Loss Calculator does not upload order, product, customer or administrator data.

The plugin downloads a public exchange-rate bundle from the configured rate service and stores validated rate data locally. It does not register public REST endpoints for customer data, does not add frontend advertising and does not send WooCommerce order data to the rate service.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`, or install it from the WordPress admin if distributed through WordPress.org.
2. Activate the plugin.
3. Make sure WooCommerce is installed and active.
4. Open FX Loss Calculator from the WordPress admin menu.
5. Configure Rate Service settings.
6. Refresh the rate bundle.
7. Configure Payment Profiles.
8. Review product, order and dashboard estimates from the admin screens.

== Frequently Asked Questions ==

= Does this plugin change checkout prices? =

No. The plugin does not change checkout prices, product prices, cart totals, order totals, payment gateway behavior or frontend currency display.

= Does this plugin convert currencies for customers? =

No. FX Loss Calculator is an admin-only estimation tool. It is not a frontend currency switcher or multi-currency checkout plugin.

= Does this plugin provide exact payout amounts? =

No. It provides estimates based on cached rates and payment profile settings. Actual payouts may differ because payment providers, banks and exchange services may apply their own rates, fees and settlement timing.

= What is the Calculation Currency? =

The Calculation Currency is the currency used to interpret product prices, order amounts and fixed fees. In most cases it should match the WooCommerce store currency.

= What is the Target Currency? =

The Target Currency is the currency used for payout estimates, reverse pricing, order estimates and dashboard reports.

= What are Payment Profiles? =

Payment Profiles are editable fee models for payout methods such as PayPal, Stripe, Wise, bank transfer or a custom method. A profile can include estimated percentage fees, fixed fees, withdrawal costs and exchange-rate spread.

= Does the plugin upload my store data? =

No. The plugin does not upload order, product, customer or administrator data. It only downloads a public exchange-rate bundle from the configured rate service.

= Can I use this for accounting or tax filing? =

No. The plugin provides estimates for store administration and pricing reference only. Use official payment provider reports, bank statements and professional advice for accounting or tax decisions.

== Changelog ==

= 1.3.0 =
* Added Rate Service setting lock state to reduce accidental changes after saving.
* Added target-currency based recommended resource language switching in admin screens.
* Improved WordPress.org Plugin Check compatibility for custom exchange-rate table queries.
* Improved exchange-rate repository caching for local chart and status queries.
* Updated minimum WordPress requirement to 6.5 for modern database placeholder support.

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
