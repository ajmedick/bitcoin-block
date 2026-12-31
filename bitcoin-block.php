<?php
/**
 * Plugin Name: Bitcoin Block by Alex Medick
 * Description: A lightweight Bitcoin price ticker with daily price change.
 * Version: 1.1.4
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Alex Medick
 * Author URI: https://alexmedick.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bitcoin-block-by-alex-medick
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const BITCOIN_BLOCK_VERSION = '1.1.4';

function bitcoin_block_boot() {
    wp_register_script( 'bitcoin-block-editor', plugins_url( 'assets/editor.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), BITCOIN_BLOCK_VERSION, true );
    wp_register_style( 'bitcoin-block-style', plugins_url( 'assets/style.css', __FILE__ ), array(), BITCOIN_BLOCK_VERSION );
    register_block_type( __DIR__, array( 'render_callback' => 'bitcoin_block_render_block' ) );
    add_shortcode( 'bitcoin_block', 'bitcoin_block_shortcode' );
}
add_action( 'init', 'bitcoin_block_boot' );

function bitcoin_block_settings() {
    register_setting( 'bitcoin_block', 'bitcoin_block_consent', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => false ) );
    add_settings_section( 'bitcoin_block_service', __( 'Price data', 'bitcoin-block-by-alex-medick' ), function () {
        echo '<p>' . esc_html__( 'Enable requests from your WordPress server to mempool.space for Bitcoin prices. The service receives your server IP and ordinary HTTP request metadata, not visitor details. No requests are made until enabled.', 'bitcoin-block-by-alex-medick' ) . '</p>';
    }, 'bitcoin-block' );
    add_settings_field( 'bitcoin_block_consent', __( 'External price service', 'bitcoin-block-by-alex-medick' ), function () {
        echo '<label><input type="checkbox" name="bitcoin_block_consent" value="1" ' . checked( get_option( 'bitcoin_block_consent', false ), true, false ) . '> ' . esc_html__( 'Allow requests to mempool.space', 'bitcoin-block-by-alex-medick' ) . '</label>';
    }, 'bitcoin-block', 'bitcoin_block_service' );
}
add_action( 'admin_init', 'bitcoin_block_settings' );

function bitcoin_block_menu() {
    add_options_page( 'Bitcoin Block', 'Bitcoin Block', 'manage_options', 'bitcoin-block', function () {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>Bitcoin Block</h1><form method="post" action="options.php">';
        settings_fields( 'bitcoin_block' );
        do_settings_sections( 'bitcoin-block' );
        submit_button();
        echo '</form><p>' . esc_html__( 'Add the Bitcoin Block in the block editor, or use [bitcoin_block currency="USD" theme="dark"].', 'bitcoin-block-by-alex-medick' ) . '</p></div>';
    } );
}
add_action( 'admin_menu', 'bitcoin_block_menu' );

function bitcoin_block_parse_prices( $data ) {
    if ( ! is_array( $data ) || ! isset( $data['time'] ) || ! is_numeric( $data['time'] ) ) { return false; }
    $timestamp = (int) $data['time'];
    if ( $timestamp <= 0 || $timestamp > time() + 300 || $timestamp < time() - DAY_IN_SECONDS ) { return false; }
    $prices = array( 'time' => $timestamp );
    foreach ( array( 'USD', 'EUR', 'GBP' ) as $currency ) {
        if ( isset( $data[$currency] ) && is_numeric( $data[$currency] ) && is_finite( (float) $data[$currency] ) && (float) $data[$currency] > 0 ) {
            $prices[$currency] = (float) $data[$currency];
        }
    }
    return count( $prices ) > 1 ? $prices : false;
}

function bitcoin_block_prices() {
    if ( ! get_option( 'bitcoin_block_consent', false ) ) { return false; }
    $cached = get_transient( 'bitcoin_block_prices' );
    if ( is_array( $cached ) ) { return $cached; }
    $fallback = get_transient( 'bitcoin_block_last_good' );
    if ( get_transient( 'bitcoin_block_retry' ) ) { return $fallback; }
    set_transient( 'bitcoin_block_retry', 1, MINUTE_IN_SECONDS );
    $response = wp_safe_remote_get( 'https://mempool.space/api/v1/prices', array( 'timeout' => 4, 'user-agent' => 'Bitcoin Block/' . BITCOIN_BLOCK_VERSION, 'redirection' => 0, 'limit_response_size' => 16384 ) );
    if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
        $prices = bitcoin_block_parse_prices( json_decode( wp_remote_retrieve_body( $response ), true ) );
        if ( $prices ) {
            set_transient( 'bitcoin_block_prices', $prices, 5 * MINUTE_IN_SECONDS );
            set_transient( 'bitcoin_block_last_good', $prices, DAY_IN_SECONDS );
            return $prices;
        }
    }
    return $fallback;
}
/**
 * Find a trustworthy observation near 24 hours before the quoted price.
 * Historical observations can be hourly or daily; never invent a change value.
 */
function bitcoin_block_parse_history( $payload, $currency, $target ) {
    if ( ! is_array( $payload ) || ! isset( $payload['prices'] ) || ! is_array( $payload['prices'] ) ) { return false; }
    $best = false;
    $distance = 12 * HOUR_IN_SECONDS + 1;
    foreach ( $payload['prices'] as $point ) {
        if ( ! is_array( $point ) || ! isset( $point['time'], $point[$currency] ) || ! is_numeric( $point['time'] ) || ! is_numeric( $point[$currency] ) ) { continue; }
        $sample = (float) $point[$currency];
        $timestamp = (int) $point['time'];
        $delta = abs( $timestamp - $target );
        if ( ! is_finite( $sample ) || $sample <= 0 || $timestamp <= 0 || $delta >= $distance ) { continue; }
        $best = array( 'time' => $timestamp, 'price' => $sample );
        $distance = $delta;
    }
    return $best;
}

function bitcoin_block_change( $data, $currency ) {
    if ( ! get_option( 'bitcoin_block_consent', false ) || ! in_array( $currency, array( 'USD', 'EUR', 'GBP' ), true ) || ! isset( $data['time'], $data[$currency] ) || $data[$currency] <= 0 ) { return false; }
    $target = $data['time'] - DAY_IN_SECONDS;
    $key = 'bitcoin_block_history_' . strtolower( $currency );
    $cached = get_transient( $key );
    if ( is_array( $cached ) && isset( $cached['target'] ) && $target === $cached['target'] ) {
        $history = $cached['history'];
    } else {
        // Bound repeat requests, including failed requests, per currency.
        set_transient( $key, array( 'target' => $target, 'history' => false ), 5 * MINUTE_IN_SECONDS );
        $url = 'https://mempool.space/api/v1/historical-price?currency=' . rawurlencode( $currency ) . '&timestamp=' . (int) $target;
        $response = wp_safe_remote_get( $url, array( 'timeout' => 4, 'user-agent' => 'Bitcoin Block/' . BITCOIN_BLOCK_VERSION, 'redirection' => 0, 'limit_response_size' => 16384 ) );
        $history = false;
        if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $history = bitcoin_block_parse_history( json_decode( wp_remote_retrieve_body( $response ), true ), $currency, $target );
        }
        set_transient( $key, array( 'target' => $target, 'history' => $history ), $history ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
    }
    if ( ! $history ) { return false; }
    $period = ( $data['time'] - $history['time'] ) / HOUR_IN_SECONDS;
    $percent = ( $data[$currency] / $history['price'] - 1 ) * 100;
    if ( ! is_finite( $percent ) || $period <= 0 ) { return false; }
    return array( 'percent' => round( $percent, 2 ), 'hours' => max( 1, (int) round( $period ) ) );
}
function bitcoin_block_render_block( $attributes ) {
    return bitcoin_block_render( $attributes, true );
}
function bitcoin_block_shortcode( $attributes ) {
    return bitcoin_block_render( shortcode_atts( array( 'currency' => 'USD', 'theme' => 'dark' ), $attributes, 'bitcoin_block' ), false );
}
function bitcoin_block_render( $attributes, $is_block = false ) {
    $currency = isset( $attributes['currency'] ) && is_string( $attributes['currency'] ) ? strtoupper( $attributes['currency'] ) : 'USD';
    if ( ! in_array( $currency, array( 'USD', 'EUR', 'GBP' ), true ) ) { $currency = 'USD'; }
    $theme = isset( $attributes['theme'] ) && 'light' === $attributes['theme'] ? 'light' : 'dark';
    wp_enqueue_style( 'bitcoin-block-style' );
    $data = bitcoin_block_prices();
    $valid = is_array( $data ) && isset( $data[$currency] );
    $change = $valid ? bitcoin_block_change( $data, $currency ) : false;
    $classes = 'bitcoin-block bitcoin-block--' . $theme;
    $wrapper = $is_block ? get_block_wrapper_attributes( array( 'class' => $classes ) ) : 'class="' . esc_attr( $classes ) . '"';
    ob_start();
    ?>
    <div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by WordPress or escaped above. ?>>
        <div class="bitcoin-block__header"><span class="bitcoin-block__logo" aria-hidden="true">₿</span><span><strong><?php esc_html_e( 'Bitcoin', 'bitcoin-block-by-alex-medick' ); ?></strong><small><?php echo esc_html( 'BTC / ' . $currency ); ?></small></span></div>
        <?php if ( $valid ) : ?>
            <div class="bitcoin-block__quote">
                <div class="bitcoin-block__unit"><?php esc_html_e( '1 BTC =', 'bitcoin-block-by-alex-medick' ); ?></div>
                <div class="bitcoin-block__price"><?php echo esc_html( $currency . ' ' . number_format_i18n( $data[$currency], 2 ) ); ?></div>
                <?php if ( $change ) :
                    $percent = $change['percent'];
                    $direction = $percent > 0 ? 'up' : ( $percent < 0 ? 'down' : 'flat' );
                    $arrow = $percent > 0 ? '↗' : ( $percent < 0 ? '↘' : '→' );
                    $sign = $percent > 0 ? '+' : ( $percent < 0 ? '−' : '' );
                    ?>
                    <div class="bitcoin-block__movement bitcoin-block__movement--<?php echo esc_attr( $direction ); ?>">
                        <span><?php echo esc_html( $arrow . ' ' . $sign . number_format_i18n( abs( $percent ), 2 ) . '%' ); ?></span>
                        <small><?php
                        /* translators: %s: rounded number of hours between price observations. */
                        echo esc_html( sprintf( __( '%sh change', 'bitcoin-block-by-alex-medick' ), number_format_i18n( $change['hours'] ) ) ); ?></small>
                    </div>
                <?php else : ?><div class="bitcoin-block__meta"><?php esc_html_e( 'Daily change unavailable', 'bitcoin-block-by-alex-medick' ); ?></div><?php endif; ?>
            </div>
            <div class="bitcoin-block__meta"><?php
                /* translators: %s: UTC timestamp of the latest price observation. */
                echo esc_html( sprintf( __( 'As of %s UTC', 'bitcoin-block-by-alex-medick' ), gmdate( 'M j, H:i', $data['time'] ) ) ); ?></div>
            <?php if ( time() - $data['time'] > HOUR_IN_SECONDS ) : ?><div class="bitcoin-block__meta"><?php esc_html_e( 'Older price; current data may be unavailable.', 'bitcoin-block-by-alex-medick' ); ?></div><?php endif; ?>
        <?php else : ?><p class="bitcoin-block__meta"><?php esc_html_e( 'Bitcoin price currently unavailable.', 'bitcoin-block-by-alex-medick' ); ?></p><?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
