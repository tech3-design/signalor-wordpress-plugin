<?php
/**
 * Signalor REST API — thin executor for GEO fixes.
 * All endpoints authenticated via X-Signalor-Key header.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Signalor_API {

    /**
     * Register all REST routes under /signalor/v1/
     */
    public static function register_routes() {
        $ns = 'signalor/v1';

        // Health check
        register_rest_route( $ns, '/status', [
            'methods'  => 'GET',
            'callback' => [ __CLASS__, 'status' ],
            'permission_callback' => [ __CLASS__, 'check_key' ],
        ] );

        // Fetch current page content (for preview diff)
        register_rest_route( $ns, '/get-content', [
            'methods'  => 'POST',
            'callback' => [ __CLASS__, 'get_content' ],
            'permission_callback' => [ __CLASS__, 'check_key' ],
        ] );

        // Apply an approved fix
        register_rest_route( $ns, '/apply-fix', [
            'methods'  => 'POST',
            'callback' => [ __CLASS__, 'apply_fix' ],
            'permission_callback' => [ __CLASS__, 'check_key' ],
        ] );

        // Connection — returns API key for initial handshake
        register_rest_route( $ns, '/connect', [
            'methods'  => 'GET',
            'callback' => [ __CLASS__, 'connect' ],
            'permission_callback' => '__return_true', // Public — returns key for setup
        ] );
    }

    /**
     * Validate X-Signalor-Key header
     */
    public static function check_key( $request ) {
        $key = $request->get_header( 'X-Signalor-Key' );
        $stored = get_option( 'signalor_api_key', '' );
        return $key && hash_equals( $stored, $key );
    }

    /**
     * GET /signalor/v1/status
     */
    public static function status() {
        return rest_ensure_response( [
            'plugin'  => 'signalor',
            'version' => SIGNALOR_VERSION,
            'site'    => get_bloginfo( 'url' ),
            'name'    => get_bloginfo( 'name' ),
            'ok'      => true,
        ] );
    }

    /**
     * GET /signalor/v1/connect — returns API key + site info
     */
    public static function connect() {
        return rest_ensure_response( [
            'api_key' => get_option( 'signalor_api_key' ),
            'site'    => get_bloginfo( 'url' ),
            'name'    => get_bloginfo( 'name' ),
            'version' => SIGNALOR_VERSION,
        ] );
    }

    /**
     * POST /signalor/v1/get-content
     * Body: { "url": "https://site.com/hello-world/" } or { "post_id": 123 }
     * Returns: { "post_id": 123, "title": "...", "content": "...", "url": "..." }
     */
    public static function get_content( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) {
            return $post;
        }

        return rest_ensure_response( [
            'post_id' => $post->ID,
            'title'   => $post->post_title,
            'content' => $post->post_content,
            'url'     => get_permalink( $post->ID ),
            'type'    => $post->post_type,
        ] );
    }

    /**
     * POST /signalor/v1/apply-fix
     * Body: {
     *   "post_id": 123,              (or "url": "...")
     *   "fix_type": "content",       (content | schema | meta | llms | faq)
     *   "content": "new html...",    (for content/faq fixes)
     *   "schema": "{...}",           (for schema fixes)
     *   "seo_title": "...",          (for meta fixes)
     *   "seo_description": "...",    (for meta fixes)
     *   "llms_content": "...",       (for llms fixes)
     * }
     */
    public static function apply_fix( $request ) {
        $fix_type = $request->get_param( 'fix_type' );

        switch ( $fix_type ) {
            case 'content':
            case 'faq':
                return self::fix_content( $request );
            case 'schema':
                return self::fix_schema( $request );
            case 'meta':
                return self::fix_meta( $request );
            case 'llms':
                return self::fix_llms( $request );
            case 'robots':
                return self::fix_robots( $request );
            case 'canonical':
                return self::fix_canonical( $request );
            case 'viewport':
                return self::fix_viewport( $request );
            case 'noindex':
                return self::fix_noindex( $request );
            default:
                return new WP_Error( 'invalid_fix_type', 'Unknown fix_type: ' . $fix_type, [ 'status' => 400 ] );
        }
    }

    // ── Fix Handlers ─────────────────────────────────────────────────

    private static function fix_content( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) return $post;

        $new_content = $request->get_param( 'content' );
        if ( empty( $new_content ) ) {
            return new WP_Error( 'empty_content', 'Content cannot be empty.', [ 'status' => 400 ] );
        }

        $result = wp_update_post( [
            'ID'           => $post->ID,
            'post_content' => $new_content,
        ], true );

        if ( is_wp_error( $result ) ) return $result;

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'Content updated: "' . $post->post_title . '"',
            'post_id' => $post->ID,
            'url'     => get_permalink( $post->ID ),
            'chars'   => strlen( $new_content ),
        ] );
    }

    private static function fix_schema( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) return $post;

        $schema = $request->get_param( 'schema' );
        if ( empty( $schema ) ) {
            return new WP_Error( 'empty_schema', 'Schema cannot be empty.', [ 'status' => 400 ] );
        }

        update_post_meta( $post->ID, '_signalor_schema', $schema );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'Schema injected for "' . $post->post_title . '"',
            'post_id' => $post->ID,
        ] );
    }

    private static function fix_meta( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) return $post;

        $title = $request->get_param( 'seo_title' );
        $desc  = $request->get_param( 'seo_description' );

        // Yoast SEO
        if ( $title ) update_post_meta( $post->ID, '_yoast_wpseo_title', $title );
        if ( $desc )  update_post_meta( $post->ID, '_yoast_wpseo_metadesc', $desc );

        // RankMath fallback
        if ( $title ) update_post_meta( $post->ID, 'rank_math_title', $title );
        if ( $desc )  update_post_meta( $post->ID, 'rank_math_description', $desc );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'SEO meta updated for "' . $post->post_title . '"',
            'post_id' => $post->ID,
        ] );
    }

    private static function fix_llms( $request ) {
        $content = $request->get_param( 'llms_content' );
        if ( empty( $content ) ) {
            return new WP_Error( 'empty_llms', 'llms.txt content cannot be empty.', [ 'status' => 400 ] );
        }

        update_option( 'signalor_llms_txt', $content );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'llms.txt updated (' . strlen( $content ) . ' chars)',
            'url'     => home_url( '/llms.txt' ),
        ] );
    }

    private static function fix_robots( $request ) {
        $content = $request->get_param( 'robots_content' );
        if ( empty( $content ) ) {
            return new WP_Error( 'empty_robots', 'robots.txt content cannot be empty.', [ 'status' => 400 ] );
        }

        update_option( 'signalor_robots_txt', $content );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'robots.txt updated (' . strlen( $content ) . ' chars)',
            'url'     => home_url( '/robots.txt' ),
        ] );
    }

    private static function fix_canonical( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) return $post;

        $canonical = $request->get_param( 'canonical_url' );
        if ( empty( $canonical ) ) {
            // Default: use the permalink
            $canonical = get_permalink( $post->ID );
        }

        update_post_meta( $post->ID, '_signalor_canonical', esc_url_raw( $canonical ) );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'Canonical tag set for "' . $post->post_title . '"',
            'post_id' => $post->ID,
            'canonical' => $canonical,
        ] );
    }

    private static function fix_viewport( $request ) {
        $viewport = $request->get_param( 'viewport' );
        if ( empty( $viewport ) ) {
            $viewport = 'width=device-width, initial-scale=1';
        }

        update_option( 'signalor_viewport', $viewport );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'Viewport meta tag set: ' . $viewport,
        ] );
    }

    private static function fix_noindex( $request ) {
        $post = self::find_post( $request );
        if ( is_wp_error( $post ) ) return $post;

        // Force index via our wp_head hook
        update_post_meta( $post->ID, '_signalor_force_index', 'yes' );

        // Also try to remove Yoast/RankMath noindex
        delete_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex' );
        update_post_meta( $post->ID, 'rank_math_robots', [ 'index' ] );

        return rest_ensure_response( [
            'status'  => 'success',
            'message' => 'Noindex removed for "' . $post->post_title . '" — page is now indexable',
            'post_id' => $post->ID,
        ] );
    }

    // ── Helpers ───────────────────────────────────────────────────────

    /**
     * Find WordPress post by post_id or url parameter.
     */
    private static function find_post( $request ) {
        // By ID
        $post_id = $request->get_param( 'post_id' );
        if ( $post_id ) {
            $post = get_post( intval( $post_id ) );
            if ( $post ) return $post;
        }

        // By URL
        $url = $request->get_param( 'url' );
        if ( $url ) {
            $post_id = url_to_postid( $url );
            if ( $post_id ) return get_post( $post_id );

            // Try by slug
            $path = wp_parse_url( $url, PHP_URL_PATH );
            $slug = trim( $path, '/' );
            $parts = explode( '/', $slug );
            $slug = end( $parts );

            if ( $slug ) {
                // Search posts then pages
                foreach ( [ 'post', 'page' ] as $type ) {
                    $found = get_posts( [
                        'name'        => $slug,
                        'post_type'   => $type,
                        'post_status' => 'publish',
                        'numberposts' => 1,
                    ] );
                    if ( $found ) return $found[0];
                }
            }
        }

        return new WP_Error( 'post_not_found', 'Could not find the target post/page.', [ 'status' => 404 ] );
    }
}
