<?php

defined( 'ABSPATH' ) || exit;

const FARLO_OLT_API = 'https://officiallondontheatre.com/wp-json/wp/v2/';

/**
 * Fetch JSON and retain the response headers for pagination.
 */
function farlo_olt_request( $path, $query = array() ) {
    $url = add_query_arg( $query, FARLO_OLT_API . $path );
    $response = wp_safe_remote_get( $url, array( 'timeout' => 20 ) );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status = wp_remote_retrieve_response_code( $response );
    if ( 200 !== $status ) {
        return new WP_Error( 'farlo_http_error', "The theatre API returned HTTP {$status} for {$path}." );
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $data ) ) {
        return new WP_Error( 'farlo_invalid_json', "The theatre API returned invalid data for {$path}." );
    }

    return array(
        'data'  => $data,
        'pages' => max( 1, (int) wp_remote_retrieve_header( $response, 'x-wp-totalpages' ) ),
    );
}

/**
 * Validate the source date and store it in YYYY-MM-DD format.
 */
function farlo_show_date( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^\d{8}$/D', $value ) ) {
        return '';
    }

    $date = DateTimeImmutable::createFromFormat( '!Ymd', $value );

    return $date && $date->format( 'Ymd' ) === $value ? $date->format( 'Y-m-d' ) : '';
}

/**
 * Find valid URLs in the feed's booking entries.
 */
function farlo_show_booking_links( $entries ) {
    $urls = array();

    foreach ( (array) $entries as $entry ) {
        if ( is_array( $entry ) ) {
            $urls = array_merge( $urls, farlo_show_booking_links( $entry ) );
        } elseif ( is_string( $entry ) && filter_var( $entry, FILTER_VALIDATE_URL ) ) {
            $url = esc_url_raw( $entry, array( 'http', 'https' ) );
            if ( $url ) {
                $urls[] = $url;
            }
        }
    }

    return array_values( array_unique( $urls ) );
}

/**
 * Import an image once per remote media ID and reuse it on repeat runs.
 */
function farlo_show_image( $post_id, $media_id ) {
    if ( $media_id < 1 ) {
        delete_post_thumbnail( $post_id );
        return true;
    }

    $current = get_post_thumbnail_id( $post_id );
    if ( $current && (int) get_post_meta( $current, '_olt_media_id', true ) === $media_id ) {
        return true;
    }

    $attachments = get_posts(
        array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_olt_media_id',
            'meta_value'     => $media_id,
        )
    );

    $attachment_id = $attachments[0] ?? 0;

    if ( ! $attachment_id ) {
        $result = farlo_olt_request( 'media/' . $media_id, array( '_fields' => 'source_url,alt_text' ) );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $image = $result['data'];
        $url = $image['source_url'] ?? '';
        if ( ! is_string( $url ) || 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
            return new WP_Error( 'farlo_invalid_image', "Media {$media_id} has no valid HTTPS URL." );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_sideload_image( $url, $post_id, null, 'id' );
        if ( is_wp_error( $attachment_id ) ) {
            return $attachment_id;
        }

        update_post_meta( $attachment_id, '_olt_media_id', $media_id );
        update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $image['alt_text'] ?? '' ) );
    }

    if ( ! set_post_thumbnail( $post_id, $attachment_id ) ) {
        return new WP_Error( 'farlo_thumbnail_failed', "Could not set the featured image for show {$post_id}." );
    }

    return true;
}

/**
 * Import shows from Official London Theatre.
 *
 * ## OPTIONS
 *
 * [--limit=<number>]
 * : Stop after processing this many shows.
 */
function farlo_import_shows( $args, $options ) {
    $limit = isset( $options['limit'] ) ? filter_var(
        $options['limit'],
        FILTER_VALIDATE_INT,
        array( 'options' => array( 'min_range' => 1 ) )
    ) : null;

    if ( false === $limit ) {
        WP_CLI::error( 'The limit must be a positive whole number.' );
    }

    $processed = 0;
    $created   = 0;
    $updated   = 0;
    $show_failures = 0;
    $image_warnings = 0;
    $page_size = $limit === null ? 25 : min( 25, $limit );

    for ( $page = 1, $total_pages = 1; $page <= $total_pages; ++$page ) {
        $result = farlo_olt_request(
            'show',
            array(
                'page'     => $page,
                'per_page' => $page_size,
                'orderby'  => 'id',
                'order'    => 'desc',
                '_fields'  => 'id,title,content,acf,featured_media',
            )
        );

        if ( is_wp_error( $result ) ) {
            WP_CLI::error( "Page {$page} failed after processing {$processed} shows. " . $result->get_error_message() );
        }

        if ( ! array_is_list( $result['data'] ) ) {
            WP_CLI::error( "Page {$page} did not contain a list of shows." );
        }

        $total_pages = $result['pages'];

        foreach ( $result['data'] as $show ) {
            if ( $limit !== null && $processed >= $limit ) {
                break 2;
            }
            ++$processed;

            $remote_id = (int) ( $show['id'] ?? 0 );
            $title     = $show['title']['rendered'] ?? '';
            if ( $remote_id < 1 || ! is_string( $title ) || trim( $title ) === '' ) {
                WP_CLI::warning( "Skipped a row without a valid ID or title on page {$page}." );
                ++$show_failures;
                continue;
            }

            $fields = is_array( $show['acf'] ?? null ) ? $show['acf'] : array();
            $links  = farlo_show_booking_links( $fields['show_ticket_urls'] ?? array() );

            if ( ! $links ) {
                $links = farlo_show_booking_links( $fields['alternative_ticketing_url'] ?? '' );
            }

            $existing = get_posts(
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
                'post_title'   => wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
                'post_content' => wp_kses_post( $show['content']['rendered'] ?? '' ),
                'meta_input'   => array(
                    '_olt_show_id'       => $remote_id,
                    '_olt_start_date'    => farlo_show_date( $fields['show_opening_night'] ?? '' ),
                    '_olt_end_date'      => farlo_show_date( $fields['show_booking_until'] ?? '' )
                        ?: farlo_show_date( $fields['show_closing_night'] ?? '' ),
                    '_olt_booking_links' => $links,
                ),
            );

            if ( $existing ) {
                $post['ID']          = $existing[0];
                $post['post_status'] = get_post_status( $existing[0] );
            } else {
                $post['post_status'] = 'publish';
            }

            $post_id = wp_insert_post( wp_slash( $post ), true );
            if ( is_wp_error( $post_id ) ) {
                WP_CLI::warning( "Show {$remote_id}: " . $post_id->get_error_message() );
                ++$show_failures;
                continue;
            }

            if ( $existing ) {
                ++$updated;
            } else {
                ++$created;
            }

            $image = farlo_show_image( $post_id, (int) ( $show['featured_media'] ?? 0 ) );
            if ( is_wp_error( $image ) ) {
                WP_CLI::warning( "Show {$remote_id}: " . $image->get_error_message() );
                ++$image_warnings;
            }

            WP_CLI::log( sprintf( '%s #%d — %s', $existing ? 'Updated' : 'Created', $post_id, $post['post_title'] ) );
        }
    }

    $summary = "Processed {$processed}. Created {$created}, updated {$updated}, show failures {$show_failures}, image warnings {$image_warnings}.";
    if ( $show_failures ) {
        WP_CLI::error( $summary );
    }

    WP_CLI::success( $summary );
}

WP_CLI::add_command( 'farlo shows import', 'farlo_import_shows' );
