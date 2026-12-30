<?php
/**
 * Plugin Name: Bitcoin Block
 * Description: A lightweight Bitcoin price block and satoshi converter.
 * Version: 1.0.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Alex Medick
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bitcoin-block
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const BITCOIN_BLOCK_VERSION = '1.0.0';

function bitcoin_block_boot() {
    wp_register_script( 'bitcoin-block-editor', plugins_url( 'assets/editor.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), BITCOIN_BLOCK_VERSION, true );
    wp_register_script( 'bitcoin-block-view', plugins_url( 'assets/view.js', __FILE__ ), array(), BITCOIN_BLOCK_VERSION, true );
    wp_register_style( 'bitcoin-block-style', plugins_url( 'assets/style.css', __FILE__ ), array(), BITCOIN_BLOCK_VERSION );
    register_block_type( __DIR__, array( 'render_callback' => 'bitcoin_block_render_block' ) );
    add_shortcode( 'bitcoin_block', 'bitcoin_block_shortcode' );
}
add_action( 'init', 'bitcoin_block_boot' );

function bitcoin_block_settings() {
    register_setting( 'bitcoin_block', 'bitcoin_block_consent', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => false ) );
    add_settings_section( 'bitcoin_block_service', __( 'Price data', 'bitcoin-block' ), function () {
        echo '<p>' . esc_html__( 'Enable requests from your WordPress server to mempool.space for Bitcoin prices. The service receives your server IP and ordinary HTTP request metadata, not visitor details. No requests are made until enabled.', 'bitcoin-block' ) . '</p>';
    }, 'bitcoin-block' );
    add_settings_field( 'bitcoin_block_consent', __( 'External price service', 'bitcoin-block' ), function () {
        echo '<label><input type="checkbox" name="bitcoin_block_consent" value="1" ' . checked( get_option( 'bitcoin_block_consent', false ), true, false ) . '> ' . esc_html__( 'Allow requests to mempool.space', 'bitcoin-block' ) . '</label>';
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
        echo '</form><p>' . esc_html__( 'Add the Bitcoin Block in the block editor, or use [bitcoin_block currency="USD" theme="dark" converter="true"].', 'bitcoin-block' ) . '</p></div>';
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
function bitcoin_block_render_block( $attributes ) {
    return bitcoin_block_render( $attributes, true );
}
function bitcoin_block_shortcode( $attributes ) {
    return bitcoin_block_render( shortcode_atts( array( 'currency' => 'USD', 'theme' => 'dark', 'converter' => 'true' ), $attributes, 'bitcoin_block' ), false );
}
function bitcoin_block_render( $attributes, $is_block = false ) {
    $currency = isset( $attributes['currency'] ) && is_string( $attributes['currency'] ) ? strtoupper( $attributes['currency'] ) : 'USD';
    if ( ! in_array( $currency, array( 'USD', 'EUR', 'GBP' ), true ) ) { $currency = 'USD'; }
    $theme = isset( $attributes['theme'] ) && 'light' === $attributes['theme'] ? 'light' : 'dark';
    $converter = ! isset( $attributes['converter'] ) || in_array( $attributes['converter'], array( true, 'true', '1' ), true );
    wp_enqueue_style( 'bitcoin-block-style' );
    $data = bitcoin_block_prices();
    $valid = is_array( $data ) && isset( $data[$currency] );
    $classes = 'bitcoin-block bitcoin-block--' . $theme;
    $wrapper = $is_block ? get_block_wrapper_attributes( array( 'class' => $classes ) ) : 'class="' . esc_attr( $classes ) . '"';
    ob_start();
    ?>
    <div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by WordPress or escaped above. ?>>
        <div class="bitcoin-block__header"><span class="bitcoin-block__logo" aria-hidden="true">₿</span><span><strong><?php esc_html_e( 'Bitcoin', 'bitcoin-block' ); ?></strong><small>BTC / <?php echo esc_html( $currency ); ?></small></span></div>
        <?php if ( $valid ) : ?>
            <div class="bitcoin-block__price"><?php echo esc_html( $currency . ' ' . number_format_i18n( $data[$currency], 2 ) ); ?></div>
            <div class="bitcoin-block__meta"><?php echo esc_html( sprintf( __( 'Price as of %s UTC', 'bitcoin-block' ), gmdate( 'M j, H:i', $data['time'] ) ) ); ?> · mempool.space</div>
            <?php if ( time() - $data['time'] > 3600 ) : ?><p class="bitcoin-block__meta"><?php esc_html_e( 'Older price; current data may be unavailable.', 'bitcoin-block' ); ?></p><?php endif; ?>
            <?php if ( $converter ) : wp_enqueue_script( 'bitcoin-block-view' ); ?>
            <div class="bitcoin-block__converter" data-price="<?php echo esc_attr( $data[$currency] ); ?>" data-currency="<?php echo esc_attr( $currency ); ?>">
                <label><?php esc_html_e( 'Satoshis', 'bitcoin-block' ); ?><input type="number" min="0" max="2100000000000000" step="1" value="100000" inputmode="numeric"></label>
                <output aria-live="polite"><?php echo esc_html( $currency . ' ' . number_format_i18n( $data[$currency] / 1000, 2 ) ); ?></output>
            </div>
            <?php endif; ?>
        <?php else : ?><p class="bitcoin-block__meta"><?php esc_html_e( 'Bitcoin price currently unavailable.', 'bitcoin-block' ); ?></p><?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
