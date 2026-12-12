
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * دریافت تنظیمات عمومی سایت
 */
function clinic_website_get_settings() {

    $settings = get_option('clinic_website_settings', []);

    return is_array($settings) ? $settings : [];
}

/**
 * دریافت مقدار یک تنظیم
 */
function clinic_website_get_setting($key, $default = '') {

    $settings = clinic_website_get_settings();

    return isset($settings[$key])
        ? $settings[$key]
        : $default;
}

/**
 * بررسی فعال بودن افزونه Clinic Core
 */
function clinic_website_is_core_active() {

    return post_type_exists('clinic_doctor')
        && post_type_exists('clinic_service');
}
