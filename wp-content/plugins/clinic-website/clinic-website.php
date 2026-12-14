
<?php
/**
 * Plugin Name: Clinic Website
 * Plugin URI: https://clinic20ramezan.ir
 * Description: سیستم اختصاصی طراحی، مدیریت صفحات و محتوای وب‌سایت درمانگاه ۲۰ رمضان.
 * Version: 1.0.0
 * Author: Clinic Development Team
 * Text Domain: clinic-website
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * اطلاعات و مسیرهای اصلی افزونه
 */
define('CLINIC_WEBSITE_VERSION', '1.0.0');
define('CLINIC_WEBSITE_FILE', __FILE__);
define('CLINIC_WEBSITE_PATH', plugin_dir_path(__FILE__));
define('CLINIC_WEBSITE_URL', plugin_dir_url(__FILE__));

/**
 * بارگذاری فایل‌های اصلی افزونه
 */
$clinic_website_files = [
    'includes/helpers.php',
    'includes/language.php',
    'includes/page-translations.php',
    'includes/admin-menu.php',
    'includes/pages-manager.php',
    'includes/site-settings.php',
    'includes/theme-settings.php',
    'includes/header.php',
    'includes/footer.php',
];

foreach ($clinic_website_files as $file) {

    $file_path = CLINIC_WEBSITE_PATH . $file;

    if (file_exists($file_path)) {
        require_once $file_path;
    }
}

/**
 * اجرای اولیه افزونه
 */
function clinic_website_init()
{

    // آماده‌سازی ترجمه‌های افزونه
    load_plugin_textdomain(
        'clinic-website',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}

add_action('plugins_loaded', 'clinic_website_init');



/**
 * بارگذاری استایل‌های بخش کاربری
 */
function clinic_website_enqueue_frontend_styles()
{

    // استایل فوتر
    wp_enqueue_style(
        'clinic-website-footer',
        CLINIC_WEBSITE_URL . 'frontend/css/footer.css',
        [],
        CLINIC_WEBSITE_VERSION
    );

    // استایل آرشیو خدمات
    if (is_post_type_archive('clinic_service')) {
        wp_enqueue_style(
            'clinic-website-services',
            CLINIC_WEBSITE_URL . 'frontend/css/services.css',
            [],
            CLINIC_WEBSITE_VERSION
        );
    }


    // استایل صفحه جزئیات خدمت
    if (is_singular('clinic_service')) {
        wp_enqueue_style(
            'clinic-website-single-service',
            CLINIC_WEBSITE_URL . 'frontend/css/single-service.css',
            [],
            CLINIC_WEBSITE_VERSION
        );
    }


    // استایل صفحه پروفایل پزشک
    if (is_singular('clinic_doctor')) {
        wp_enqueue_style(
            'clinic-website-single-doctor',
            CLINIC_WEBSITE_URL . 'frontend/css/single-doctor.css',
            [],
            CLINIC_WEBSITE_VERSION
        );
    }


    // استایل آرشیو پزشکان
    if (is_post_type_archive('clinic_doctor')) {
        wp_enqueue_style(
            'clinic-website-doctors',
            CLINIC_WEBSITE_URL . 'frontend/css/doctors.css',
            [],
            CLINIC_WEBSITE_VERSION
        );
    }

}

add_action('wp_enqueue_scripts', 'clinic_website_enqueue_frontend_styles');




/**
 * بارگذاری استایل صفحه اصلی
 */
add_action('wp_enqueue_scripts', 'clinic_website_home_styles');

function clinic_website_home_styles()
{
    if (!is_front_page()) {
        return;
    }

    wp_enqueue_style(
        'clinic-website-home',
        CLINIC_WEBSITE_URL . 'frontend/css/home.css',
        [],
        CLINIC_WEBSITE_VERSION
    );
}


add_action('wp_enqueue_scripts', 'clinic_website_slider_scripts');

function clinic_website_slider_scripts()
{
    if (!is_front_page()) {
        return;
    }

    wp_enqueue_script(
        'clinic-website-slider',
        CLINIC_WEBSITE_URL . 'frontend/js/slider.js',
        [],
        CLINIC_WEBSITE_VERSION,
        true
    );
}


/**
 * تشخیص صفحه برنامه پزشکان
 */
function clinic_website_is_schedules_page() {

    if (!is_page()) {
        return false;
    }

    $page = get_queried_object();

    if (!$page) {
        return false;
    }

    $schedule_titles = [
        'برنامه پزشکان',
        'برنامه پزشکان درمانگاه',
        'Doctors Schedule',
        'Doctor Schedule',
    ];

    return in_array($page->post_title, $schedule_titles, true)
        || $page->post_name === 'schedules';
}

/**
 * بارگذاری قالب اختصاصی برنامه پزشکان
 */
function clinic_website_schedules_template($template) {

    if (!clinic_website_is_schedules_page()) {
        return $template;
    }

    $custom_template = CLINIC_WEBSITE_PATH . 'frontend/templates/schedules.php';

    if (file_exists($custom_template)) {
        return $custom_template;
    }

    return $template;
}

add_filter('template_include', 'clinic_website_schedules_template', 99);

/**
 * بارگذاری استایل برنامه پزشکان
 */
function clinic_website_schedules_styles() {

    if (!clinic_website_is_schedules_page()) {
        return;
    }

    wp_enqueue_style(
        'clinic-website-schedules',
        CLINIC_WEBSITE_URL . 'frontend/css/schedules.css',
        [],
        CLINIC_WEBSITE_VERSION
    );
}

add_action('wp_enqueue_scripts', 'clinic_website_schedules_styles');
