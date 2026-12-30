<?php
define('ABSPATH', __DIR__);
define('MINUTE_IN_SECONDS', 60);
define('DAY_IN_SECONDS', 86400);
define('HOUR_IN_SECONDS', 3600);
function add_action(...$args) {}
function get_option($key, $default) { return $GLOBALS['consent'] ?? $default; }
function get_transient($key) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient($key, $value, $ttl) { $GLOBALS['cache'][$key] = $value; }
function wp_safe_remote_get($url, $args) { $GLOBALS['calls']++; return $GLOBALS['response']; }
function is_wp_error($response) { return false; }
function wp_remote_retrieve_response_code($r) { return $r['status']; }
function wp_remote_retrieve_body($r) { return $r['body']; }
require dirname(__DIR__) . '/bitcoin-block.php';
function check($condition, $message) { if (!$condition) { throw new Exception($message); } }
$now = time();
check(bitcoin_block_parse_prices(null) === false, 'Invalid payload');
check(bitcoin_block_parse_prices(['time' => $now, 'USD' => -1]) === false, 'Negative price');
check(bitcoin_block_parse_prices(['time' => $now - 90000, 'USD' => 100]) === false, 'Too old');
check(bitcoin_block_parse_prices(['time' => $now, 'USD' => 100, 'EUR' => 'bad']) === ['time'=>$now,'USD'=>100.0], 'Valid partial');
$GLOBALS['calls'] = 0; $GLOBALS['cache'] = [];
check(bitcoin_block_prices() === false && $GLOBALS['calls'] === 0, 'No requests before consent');
$GLOBALS['consent'] = true;
$GLOBALS['response'] = ['status'=>200,'body'=>json_encode(['time'=>$now,'USD'=>100])];
check(bitcoin_block_prices()['USD'] === 100.0, 'Fetch valid');
check(bitcoin_block_prices()['USD'] === 100.0 && $GLOBALS['calls'] === 1, 'Cache reuse');
unset($GLOBALS['cache']['bitcoin_block_prices'], $GLOBALS['cache']['bitcoin_block_retry']);
$GLOBALS['response'] = ['status'=>429,'body'=>''];
check(bitcoin_block_prices()['USD'] === 100.0 && $GLOBALS['calls'] === 2, 'Fallback');
check(bitcoin_block_prices()['USD'] === 100.0 && $GLOBALS['calls'] === 2, 'Backoff');
$target = $now - DAY_IN_SECONDS;
check(bitcoin_block_parse_history(['prices'=>[['time'=>$target,'USD'=>0]]], 'USD', $target) === false, 'Reject zero historical price');
check(bitcoin_block_parse_history(['prices'=>[['time'=>$target-50000,'USD'=>100]]], 'USD', $target) === false, 'Reject excessively distant historical price');
check(bitcoin_block_parse_history(['prices'=>[['time'=>$target-1800,'USD'=>90],['time'=>$target,'USD'=>100]]], 'USD', $target) === ['time'=>$target,'price'=>100.0], 'Choose closest sample');
$GLOBALS['response'] = ['status'=>200,'body'=>json_encode(['prices'=>[['time'=>$target,'USD'=>100]]])];
check(bitcoin_block_change(['time'=>$now,'USD'=>110], 'USD') === ['percent'=>10.0,'hours'=>24], 'Positive change');
check(bitcoin_block_change(['time'=>$now,'USD'=>90], 'USD') === ['percent'=>-10.0,'hours'=>24], 'Negative change');
check(bitcoin_block_change(['time'=>$now,'USD'=>100], 'USD') === ['percent'=>0.0,'hours'=>24], 'Flat change');
check($GLOBALS['calls'] === 3, 'History cached for same quote');
$GLOBALS['response'] = ['status'=>200,'body'=>json_encode(['prices'=>[['time'=>$target-3600,'EUR'=>100]]])];
check(bitcoin_block_change(['time'=>$now,'EUR'=>105], 'EUR') === ['percent'=>5.0,'hours'=>25], 'Display actual observation period');
$GLOBALS['response'] = ['status'=>429,'body'=>''];
check(bitcoin_block_change(['time'=>$now,'GBP'=>100], 'GBP') === false, 'No fabricated change when data unavailable');
$calls = $GLOBALS['calls'];
check(bitcoin_block_change(['time'=>$now,'GBP'=>100], 'GBP') === false && $GLOBALS['calls'] === $calls, 'History failure cached');
$GLOBALS['consent'] = false;
check(bitcoin_block_prices() === false && bitcoin_block_change(['time'=>$now,'USD'=>100], 'USD') === false && $GLOBALS['calls'] === $calls, 'No requests or display after revocation');
echo "Price and movement tests passed\n";
