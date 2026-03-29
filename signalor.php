<?php
/**
 * Plugin Name: Signalor GEO
 * Plugin URI:  https://signalor.ai
 * Description: Receive and apply GEO optimization fixes from Signalor.ai — schema, content, SEO meta, and llms.txt.
 * Version:     1.0.0
 * Author:      Signalor
 * Author URI:  https://signalor.ai
 * License:     GPL-2.0-or-later
 * Text Domain: signalor
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SIGNALOR_VERSION', '1.0.0' );
define( 'SIGNALOR_PATH', plugin_dir_path( __FILE__ ) );

// Core classes
require_once SIGNALOR_PATH . 'includes/class-api.php';
require_once SIGNALOR_PATH . 'includes/class-schema.php';
require_once SIGNALOR_PATH . 'includes/class-llms.php';

// Boot
add_action( 'rest_api_init',     [ 'Signalor_API', 'register_routes' ] );
add_action( 'wp_head',           [ 'Signalor_Schema', 'render' ] );
add_action( 'init',              [ 'Signalor_LLMS', 'register_rewrite' ] );
add_action( 'template_redirect', [ 'Signalor_LLMS', 'serve' ] );

// robots.txt filter — allow AI bots
add_filter( 'robots_txt', function ( $output, $public ) {
    $custom = get_option( 'signalor_robots_txt', '' );
    if ( ! empty( $custom ) ) return $custom;

    // Default: ensure AI bots are allowed
    $ai_bots = [ 'GPTBot', 'Google-Extended', 'anthropic-ai', 'ClaudeBot', 'PerplexityBot', 'ChatGPT-User', 'CCBot' ];
    $additions = "\n# Signalor GEO — Allow AI crawlers\n";
    foreach ( $ai_bots as $bot ) {
        // Only add if not already mentioned
        if ( stripos( $output, $bot ) === false ) {
            $additions .= "User-agent: {$bot}\nAllow: /\n\n";
        }
    }
    return $output . $additions;
}, 10, 2 );

// On activation: generate API key + flush rewrite rules
register_activation_hook( __FILE__, function () {
    if ( ! get_option( 'signalor_api_key' ) ) {
        update_option( 'signalor_api_key', wp_generate_password( 40, false ) );
    }
    Signalor_LLMS::register_rewrite();
    flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
    flush_rewrite_rules();
} );
