<?php

defined( 'ABSPATH' ) || exit;

/**
 * Check that the Official London Theatre feed is reachable.
 */
function farlo_check_shows_feed() {
    $url = 'https://officiallondontheatre.com/wp-json/wp/v2/show?per_page=1&_fields=id,title';

    $response = wp_safe_remote_get( $url, array( 'timeout' => 15 ) );

    if ( is_wp_error( $response ) ) {
        WP_CLI::error( $response->get_error_message() );
    }

    $status = wp_remote_retrieve_response_code( $response );

    if ( 200 !== $status ) {
        WP_CLI::error( sprintf( 'The theatre feed returned HTTP %d.', $status ) );
    }

    $shows = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! is_array( $shows ) || ! array_is_list( $shows ) ) {
        WP_CLI::error( 'The theatre feed did not return a list of shows.' );
    }

    $total = wp_remote_retrieve_header( $response, 'x-wp-total' );

    if ( is_numeric( $total ) ) {
        WP_CLI::success( sprintf( 'The theatre feed reports %d shows.', (int) $total ) );
        return;
    }

    WP_CLI::success( sprintf( 'The theatre feed returned %d show(s) in the sample.', count( $shows ) ) );
}

WP_CLI::add_command( 'farlo shows check', 'farlo_check_shows_feed' );

/**
 * Import one show to verify the field mapping and repeat runs.
 */
function farlo_import_sample_show() {
    $url = 'https://officiallondontheatre.com/wp-json/wp/v2/show/111480008';
    $response = wp_safe_remote_get( $url, array( 'timeout' => 15 ) );

    if ( is_wp_error( $response ) ) {
        WP_CLI::error( $response->get_error_message() );
    }

    $status = wp_remote_retrieve_response_code( $response );
    if ( 200 !== $status ) {
        WP_CLI::error( sprintf( 'The theatre feed returned HTTP %d.', $status ) );
    }

    $show = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $show ) || empty( $show['id'] ) || empty( $show['title']['rendered'] ) ) {
        WP_CLI::error( 'The feed did not return a show with an ID and title.' );
    }

    $remote_id = (int) $show['id'];
    $fields    = is_array( $show['acf'] ?? null ) ? $show['acf'] : array();
    $start     = $fields['show_opening_night'] ?? '';
    $end       = ( $fields['show_booking_until'] ?? '' ) ?: ( $fields['show_closing_night'] ?? '' );

    $existing_ids = get_posts(
        array(
            'post_type'      => 'show',
            'post_status'    => array_values( get_post_stati() ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_olt_show_id',
            'meta_value'     => $remote_id,
        )
    );

    $post = array(
        'post_type'    => 'show',
        'post_status'  => 'publish',
        'post_title'   => wp_strip_all_tags( wp_specialchars_decode( $show['title']['rendered'], ENT_QUOTES ) ),
        'post_content' => wp_kses_post( $show['content']['rendered'] ?? '' ),
        'meta_input'   => array(
            '_olt_show_id'    => $remote_id,
            '_olt_start_date' => $start,
            '_olt_end_date'   => $end,
        ),
    );

    if ( $existing_ids ) {
        $post['ID'] = $existing_ids[0];
    }

    $post_id = wp_insert_post( wp_slash( $post ), true );
    if ( is_wp_error( $post_id ) ) {
        WP_CLI::error( $post_id->get_error_message() );
    }

    WP_CLI::success( sprintf( '%s WordPress show #%d.', $existing_ids ? 'Updated' : 'Created', $post_id ) );
}

WP_CLI::add_command( 'farlo shows sample', 'farlo_import_sample_show' );
