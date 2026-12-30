<?php
define('ABSPATH', __DIR__);
define('MINUTE_IN_SECONDS', 60);
define('DAY_IN_SECONDS', 86400);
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
echo "Price tests passed\n";
