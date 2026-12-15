<?php
/**
 * Farlo theme functions.
 */

declare(strict_types=1);

add_action('wp_enqueue_scripts', function (): void {
    $theme_uri  = get_stylesheet_directory_uri();
    $theme_path = get_stylesheet_directory();

    $css_rel = '/dist/theme.css';
    $js_rel  = '/dist/theme.js';

    if (file_exists($theme_path . $css_rel)) {
        wp_enqueue_style('farlo-theme', $theme_uri . $css_rel, [], filemtime($theme_path . $css_rel));
    } else {
        // Fallback so theme still renders without a build step
        wp_enqueue_style('farlo-theme', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
    }

    if (file_exists($theme_path . $js_rel)) {
        wp_enqueue_script('farlo-theme', $theme_uri . $js_rel, [], filemtime($theme_path . $js_rel), true);
    }
});
/**
 * Display an imported date in the site's timezone.
 */
function farlo_show_display_date( string $value ): string {
    $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );

    if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
        return 'To be announced';
    }

    return wp_date( 'j M Y', $date->getTimestamp() );
}

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
    if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( 'show' ) ) {
        $query->set( 'posts_per_page', 12 );
    }
} );
