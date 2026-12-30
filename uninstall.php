<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
delete_option( 'bitcoin_block_consent' );
foreach ( array( 'bitcoin_block_prices', 'bitcoin_block_last_good', 'bitcoin_block_retry' ) as $key ) {
    delete_transient( $key );
}
