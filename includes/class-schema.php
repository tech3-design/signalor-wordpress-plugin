<?php
/**
 * Signalor Schema + Meta — renders JSON-LD, canonical, viewport, and meta tags via wp_head.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Signalor_Schema {

    /**
     * Hooked to wp_head — outputs JSON-LD + meta tags for current post.
     */
    public static function render() {
        // ── JSON-LD Schema ───────────────────────────────────────────
        if ( is_singular() ) {
            $post_id = get_the_ID();
            if ( $post_id ) {
                $schema = get_post_meta( $post_id, '_signalor_schema', true );
                if ( ! empty( $schema ) ) {
                    $decoded = json_decode( $schema );
                    if ( json_last_error() === JSON_ERROR_NONE ) {
                        echo "\n<!-- Signalor GEO Schema -->\n";
                        echo '<script type="application/ld+json">' . "\n";
                        echo wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
                        echo "\n</script>\n";
                    }
                }

                // ── Canonical tag ────────────────────────────────────
                $canonical = get_post_meta( $post_id, '_signalor_canonical', true );
                if ( ! empty( $canonical ) ) {
                    echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
                }

                // ── Noindex removal — force index ────────────────────
                $force_index = get_post_meta( $post_id, '_signalor_force_index', true );
                if ( $force_index === 'yes' ) {
                    echo '<meta name="robots" content="index, follow" />' . "\n";
                }
            }
        }

        // ── Site-wide meta tags ──────────────────────────────────────
        // Viewport (if not already present from theme)
        $viewport = get_option( 'signalor_viewport', '' );
        if ( ! empty( $viewport ) ) {
            echo '<meta name="viewport" content="' . esc_attr( $viewport ) . '" />' . "\n";
        }
    }
}
