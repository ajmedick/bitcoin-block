=== Bitcoin Block ===
Tags: bitcoin, cryptocurrency, block, price, satoshi
Requires at least: 6.3
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display Bitcoin prices and a satoshi converter with a lightweight block or shortcode.

== Description ==
Bitcoin Block displays the latest available Bitcoin price in USD, EUR or GBP, with a choice of dark and light themes and an optional satoshi converter. No account, API key, bundled external scripts, advertising, or extra server is required.

== Installation ==
1. Upload the plugin ZIP via Plugins > Add New > Upload Plugin and activate it.
2. Under Settings > Bitcoin Block, read the external service disclosure and enable price requests.
3. Insert Bitcoin Block from the block editor or use [bitcoin_block currency="USD" theme="dark" converter="true"].

== External service ==
When enabled by a site administrator, the WordPress server requests Bitcoin prices from https://mempool.space/api/v1/prices. The service receives ordinary server request metadata such as the server IP address. No visitor tracking, personal inputs or converter values are sent. See https://mempool.space/docs/api/rest for API details and rate limits, and https://mempool.space/terms-of-service for service terms. Prices are cached for five minutes; failed requests may display older data with its timestamp. Prices are indicative, not execution quotes. The editor uses illustrative values and does not call the service.

== Changelog ==
= 1.0.0 =
* Initial release: native block, shortcode, three currencies, two themes, and local satoshi converter.
