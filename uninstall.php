<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
delete_option( 'bitcoin_block_consent' );
foreach ( array( 'bitcoin_block_prices', 'bitcoin_block_last_good', 'bitcoin_block_retry', 'bitcoin_block_history_usd', 'bitcoin_block_history_eur', 'bitcoin_block_history_gbp' ) as $key ) {
    delete_transient( $key );
}
