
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


/**
 * دریافت نام پزشک متناسب با زبان فعلی؛ در نبود ترجمه، نام فارسی نمایش داده می‌شود.
 */
function clinic_website_get_doctor_name($doctor_id = 0, $language = null) {

    $doctor_id = $doctor_id ? absint($doctor_id) : get_the_ID();

    if (!$doctor_id) {
        return '';
    }

    if ($language === null) {
        $language = function_exists('clinic_website_get_current_language')
            ? clinic_website_get_current_language()
            : 'fa';
    }

    $name = '';

    if ($language === 'en') {
        $name = get_post_meta($doctor_id, '_clinic_doctor_name_en', true);
    }

    return $name ?: get_the_title($doctor_id);
}

/**
 * دریافت عنوان تخصص متناسب با زبان فعلی؛ در نبود ترجمه، عنوان فارسی نمایش داده می‌شود.
 */
function clinic_website_get_specialty_name($specialty, $language = null) {

    if (is_numeric($specialty)) {
        $specialty = get_term(absint($specialty), 'doctor_specialty');
    }

    if (!$specialty || is_wp_error($specialty)) {
        return '';
    }

    if ($language === null) {
        $language = function_exists('clinic_website_get_current_language')
            ? clinic_website_get_current_language()
            : 'fa';
    }

    if ($language === 'en') {
        $name = get_term_meta($specialty->term_id, '_clinic_specialty_name_en', true);

        if ($name) {
            return $name;
        }
    }

    return $specialty->name;
}
