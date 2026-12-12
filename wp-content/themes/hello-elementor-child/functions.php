
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * بارگذاری استایل قالب اصلی و فرزند
 */
add_action('wp_enqueue_scripts', 'clinic_child_enqueue_styles');

function clinic_child_enqueue_styles() {

    wp_enqueue_style(
        'hello-elementor-parent',
        get_template_directory_uri() . '/style.css',
        [],
        wp_get_theme(get_template())->get('Version')
    );

    wp_enqueue_style(
        'hello-elementor-child',
        get_stylesheet_uri(),
        ['hello-elementor-parent'],
        wp_get_theme()->get('Version')
    );
}
