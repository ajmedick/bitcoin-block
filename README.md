# Bitcoin Block by Alex Medick

A free, GPL-2.0-or-later WordPress plugin for Bitcoin price and daily market movement. No build step, paid API key, external scripts, or custom hosting. See readme.txt for installation and external-service information.

## Development
PHP 7.4+, WordPress 6.3+. Run PHP lint on all PHP files, Node syntax checks on the block editor script, and test the plugin in a real WordPress site with Plugin Check before public release. Confirm the data provider's terms permit use on third-party sites. Confirm the WordPress.org contributor username and plugin slug availability before submitting. The GitHub Actions integration workflow installs a fresh WordPress site, evaluates block and shortcode rendering, checks the live price service, and runs Plugin Check.

[Try a disposable WordPress Playground demo](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2Fajmedick%2Fbitcoin-block%2Fmain%2Fdemo%2Fblueprint.json). This local browser sandbox enables public price requests.

## License
GPL-2.0-or-later: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
