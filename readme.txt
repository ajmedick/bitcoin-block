=== Mojave Bitcoin Tracker ===
Contributors: alexmedick
Tags: bitcoin, cryptocurrency, block, price, ticker
Requires at least: 6.3
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.1.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display the Bitcoin price and daily market change with a lightweight block or shortcode.

== Description ==
Mojave Bitcoin Tracker displays the latest available Bitcoin price in USD, EUR or GBP, with a price-change indicator and a choice of dark and light themes. No visitor-side JavaScript or calculator. No account, API key, bundled external scripts, advertising, or extra server is required.

== Installation ==
1. Upload the plugin ZIP via Plugins > Add New > Upload Plugin and activate it.
2. Under Settings > Mojave Bitcoin Tracker, read the external service disclosure and enable price requests.
3. Insert Mojave Bitcoin Tracker from the block editor or use [bitcoin_block currency="USD" theme="dark"].

== External service ==
When enabled by a site administrator, the WordPress server requests Bitcoin prices from https://mempool.space/api/v1/prices and a historical observation near one day earlier from https://mempool.space/api/v1/historical-price. The service receives ordinary server request metadata such as the server IP address. No visitor tracking or personal inputs are sent. See https://mempool.space/docs/api/rest for API details and rate limits, and https://mempool.space/terms-of-service for service terms, and https://mempool.space/privacy-policy for the provider privacy policy. Prices are cached for five minutes; failed requests may display older data with its timestamp. Historical lookups are cached per currency. The displayed change period reflects the actual hours between available observations, rounded to the nearest hour; change is unavailable when no sufficiently recent comparison exists. Prices are indicative, not execution quotes. The editor uses illustrative values and does not call the service.

== Changelog ==
= 1.1.5 =
* Renamed the plugin to Mojave Bitcoin Tracker; existing block and shortcode identifiers remain compatible.
= 1.1.4 =
* Updated the directory name and text domain for a distinctive listing.
= 1.1.3 =
* Added verified WordPress.org contributor metadata and prepared the directory submission.
= 1.1.2 =
* Removed the public-facing data-provider label; source disclosure remains in settings and documentation.
= 1.1.1 =
* Added translation placeholder comments and verified compatibility with WordPress 7.2.
* Fixed uninstall variable naming.
= 1.1.0 =
* Replaced the converter with a compact market ticker and daily price movement.
* Removed all visitor-side JavaScript.
= 1.0.0 =
* Initial release: native block, shortcode, three currencies, two themes, and local satoshi converter.
