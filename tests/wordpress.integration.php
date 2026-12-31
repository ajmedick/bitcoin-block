<?php
/**
 * Run on a disposable, fully booted WordPress installation via wp eval-file.
 * No real user data. No changes to production.
 */
function bb_test($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
    echo "PASS: $message\n";
}
function bb_reset() {
    foreach (['bitcoin_block_prices','bitcoin_block_last_good','bitcoin_block_retry','bitcoin_block_history_usd','bitcoin_block_history_eur','bitcoin_block_history_gbp'] as $key) {
        delete_transient($key);
    }
}
$now = time();
$calls = 0;
$price = 110000;
$fixture = function($pre, $args, $url) use (&$calls, &$price, $now) {
    if (strpos($url, 'https://mempool.space/api/v1/') !== 0) { return $pre; }
    $calls++;
    $data = strpos($url, 'historical-price') !== false
        ? ['prices'=>[['time'=>$now-86400,'USD'=>100000,'EUR'=>90000,'GBP'=>80000]]]
        : ['time'=>$now,'USD'=>$price,'EUR'=>99000,'GBP'=>88000];
    return ['headers'=>[], 'body'=>wp_json_encode($data), 'response'=>['code'=>200,'message'=>'OK'], 'cookies'=>[],'filename'=>null];
};
add_filter('pre_http_request', $fixture, 10, 3);
bb_test(WP_Block_Type_Registry::get_instance()->is_registered('bitcoin-block/price'), 'Native block registered');
bb_test(shortcode_exists('bitcoin_block'), 'Shortcode registered');
bb_reset();
update_option('bitcoin_block_consent', false);
bb_test(strpos(do_shortcode('[bitcoin_block]'),'currently unavailable') !== false && $calls === 0, 'Disabled consent blocks all external requests');
update_option('bitcoin_block_consent', true);
$html = do_blocks('<!-- wp:bitcoin-block/price {"currency":"USD","theme":"dark"} /-->');
bb_test(strpos($html,'USD 110,000.00') !== false && strpos($html,'+10.00%') !== false && strpos($html,'24h change') !== false, 'Dynamic block renders price and gain');
bb_test(strpos($html,'bitcoin-block__movement--up') !== false && strpos($html,'bitcoin-block--dark') !== false, 'Positive state and dark theme');
bb_test(strpos($html,'<input') === false && strpos($html,'<script') === false, 'Passive visitor markup');
$before = $calls;
do_shortcode('[bitcoin_block]');
bb_test($calls === $before, 'Repeated render uses cache');
$html = do_shortcode('[bitcoin_block currency="EUR" theme="light"]');
bb_test(strpos($html,'EUR 99,000.00') !== false && strpos($html,'bitcoin-block--light') !== false, 'EUR shortcode and light theme');
$html = do_shortcode('[bitcoin_block currency="GBP"]');
bb_test(strpos($html,'GBP 88,000.00') !== false, 'GBP shortcode');
bb_reset();
$price = 90000;
$html = do_shortcode('[bitcoin_block]');
bb_test(strpos($html,'−10.00%') !== false && strpos($html,'bitcoin-block__movement--down') !== false, 'Negative state');
bb_reset();
$price = 100000;
$html = do_shortcode('[bitcoin_block]');
bb_test(strpos($html,'0.00%') !== false && strpos($html,'bitcoin-block__movement--flat') !== false, 'Flat state');
bb_test(wp_style_is('bitcoin-block-style','enqueued'), 'Styles enqueued');
remove_filter('pre_http_request', $fixture, 10);
bb_reset();
$real = bitcoin_block_prices();
bb_test(is_array($real) && isset($real['USD']) && $real['USD'] > 0, 'Live price endpoint through WordPress HTTP API');
$change = bitcoin_block_change($real,'USD');
bb_test(is_array($change) && isset($change['percent'], $change['hours']), 'Live historical endpoint and change calculation');
$html = do_shortcode('[bitcoin_block]');
bb_test(strpos($html,'bitcoin-block__movement') !== false && strpos($html,'mempool.space') === false && strpos($html,'As of') !== false, 'Live ticker renders timestamp without provider branding');
bb_reset();
update_option('bitcoin_block_consent', false);
