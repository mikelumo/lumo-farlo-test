<?php
/**
 * Individual theatre listing.
 */

get_header();

while ( have_posts() ) :
    the_post();

    $post_id = get_the_ID();
    $start   = get_post_meta( $post_id, '_olt_start_date', true );
    $end     = get_post_meta( $post_id, '_olt_end_date', true );
    $links   = get_post_meta( $post_id, '_olt_booking_links', true );
    ?>

    <article <?php post_class( 'show-detail' ); ?>>
        <a class="show-detail__back" href="<?php echo esc_url( get_post_type_archive_link( 'show' ) ); ?>">
            &larr; All shows
        </a>

        <header class="show-detail__header">
            <h1><?php echo esc_html( get_the_title() ); ?></h1>
            <dl class="show-detail__dates">
                <div><dt><?php echo esc_html( $start && $start < current_time( 'Y-m-d' ) ? 'Opened' : 'Opens' ); ?></dt><dd><?php echo esc_html( farlo_show_display_date( $start ) ); ?></dd></div>
                <div><dt>Ends</dt><dd><?php echo esc_html( farlo_show_display_date( $end ) ); ?></dd></div>
            </dl>
        </header>

        <div class="show-detail__art">
            <?php if ( has_post_thumbnail() ) : ?>
                <?php the_post_thumbnail( 'large' ); ?>
            <?php else : ?>
                <span>Artwork unavailable</span>
            <?php endif; ?>
        </div>

        <div class="show-detail__description">
            <?php the_content(); ?>
        </div>

        <?php if ( is_array( $links ) && $links ) : ?>
            <section class="show-detail__booking" aria-label="Booking options">
                <ul>
                    <?php foreach ( array_values( $links ) as $index => $link ) : ?>
                        <li>
                            <a class="show-button" href="<?php echo esc_url( $link ); ?>">
                                <?php echo esc_html( count( $links ) === 1 ? 'Book tickets' : sprintf( 'Booking option %d', $index + 1 ) ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </article>

<?php endwhile; ?>

<?php get_footer(); ?>
