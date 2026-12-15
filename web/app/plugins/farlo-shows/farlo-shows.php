<?php
/**
 * Plugin Name: Farlo Shows
 * Description: Registers theatre listings for the Farlo technical test.
 */

defined( 'ABSPATH' ) || exit;

function farlo_register_show_post_type() {
    register_post_type(
        'show',
        array(
            'labels'       => array(
                'name'          => 'Shows',
                'singular_name' => 'Show',
                'add_new_item'  => 'Add New Show',
                'edit_item'     => 'Edit Show',
            ),
            'public'       => true,
            'show_in_rest' => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'shows' ),
            'supports'     => array( 'title', 'editor', 'thumbnail' ),
        )
    );
}

add_action( 'init', 'farlo_register_show_post_type' );

register_activation_hook( __FILE__, function () {
    farlo_register_show_post_type();
    flush_rewrite_rules();
} );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    require_once __DIR__ . '/import-command.php';
}
