
<?php
/**
 * Custom header for Hello Elementor Child
 */

if (!defined('ABSPATH')) {
    exit;
}

$viewport_content = apply_filters(
    'hello_elementor_viewport_content',
    'width=device-width, initial-scale=1'
);

$enable_skip_link = apply_filters(
    'hello_elementor_enable_skip_link',
    true
);

$skip_link_url = apply_filters(
    'hello_elementor_skip_link_url',
    '#content'
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="<?php echo esc_attr($viewport_content); ?>">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php wp_body_open(); ?>

<?php if ($enable_skip_link) : ?>
    <a class="skip-link screen-reader-text"
       href="<?php echo esc_url($skip_link_url); ?>">
        <?php echo esc_html__('Skip to content', 'hello-elementor'); ?>
    </a>
<?php endif; ?>

<?php
/**
 * نمایش هدر اختصاصی افزونه Clinic Website
 */
if (function_exists('clinic_website_render_header')) {
    clinic_website_render_header();
}
?>
