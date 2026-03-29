<?php
/**
 * Signalor Schema — renders JSON-LD stored in post meta via wp_head.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Signalor_Schema {

    /**
     * Hooked to wp_head — outputs JSON-LD if stored for current post.
     */
    public static function render() {
        if ( ! is_singular() ) return;

        $post_id = get_the_ID();
        if ( ! $post_id ) return;

        $schema = get_post_meta( $post_id, '_signalor_schema', true );
        if ( empty( $schema ) ) return;

        // Validate JSON
        $decoded = json_decode( $schema );
        if ( json_last_error() !== JSON_ERROR_NONE ) return;

        echo "\n<!-- Signalor GEO Schema -->\n";
        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        echo "\n</script>\n";
    }
}
