<?php
/**
 * Theatre listings archive.
 */

get_header();
?>

<section class="shows-archive">
    <header class="shows-intro">
        <h1>London theatre shows</h1>
        <p>Explore what’s on and find your next night at the theatre.</p>
    </header>

    <?php if ( have_posts() ) : ?>
        <div class="shows-grid">
            <?php while ( have_posts() ) : ?>
                <?php
                the_post();

                $start = get_post_meta( get_the_ID(), '_olt_start_date', true );
                $end = get_post_meta( get_the_ID(), '_olt_end_date', true );
                $links = get_post_meta( get_the_ID(), '_olt_booking_links', true );
                $booking = is_array( $links ) ? ( $links[0] ?? '' ) : '';
                ?>

                <article <?php post_class( 'show-card' ); ?>>
                    <div class="show-card__art">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <?php the_post_thumbnail( 'medium_large' ); ?>
                        <?php else : ?>
                            <span>Artwork unavailable</span>
                        <?php endif; ?>
                    </div>

                    <div class="show-card__body">
                        <h2><a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>

                        <p class="show-card__dates">
                            <span><?php echo esc_html( $start && $start < current_time( 'Y-m-d' ) ? 'Opened' : 'Opens' ); ?>
                                <?php echo esc_html( farlo_show_display_date( $start ) ); ?></span>
                            <span>Ends <?php echo esc_html( farlo_show_display_date( $end ) ); ?></span>
                        </p>
                        <p class="show-card__price">Price unavailable</p>

                        <?php if ( $booking ) : ?>
                            <a class="show-button" href="<?php echo esc_url( $booking ); ?>">Book tickets</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>

        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <p>No shows are available right now.</p>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
