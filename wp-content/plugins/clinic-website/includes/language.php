<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * تشخیص زبان فعلی صفحه
 */
function clinic_website_get_current_language() {

    // زبان مسیرهای اختصاصی انگلیسی (آرشیو و پروفایل پزشکان و خدمات)
    if (get_query_var('cw_lang') === 'en') {
        return 'en';
    }

    // زبان برگه‌های معمولی که زیر برگه والد en قرار دارند.
    if (is_page()) {

        $page_id = get_queried_object_id();

        if ($page_id) {

            $page_ids = array_merge(
                [$page_id],
                get_post_ancestors($page_id)
            );

            foreach ($page_ids as $current_page_id) {

                $slug = get_post_field('post_name', $current_page_id);

                if ($slug === 'en') {
                    return 'en';
                }
            }
        }
    }

    return 'fa';
}

/**
 * بررسی زبان انگلیسی
 */
function clinic_website_is_english() {
    return clinic_website_get_current_language() === 'en';
}

/**
 * بررسی زبان فارسی
 */
function clinic_website_is_persian() {
    return clinic_website_get_current_language() === 'fa';
}

/**
 * دریافت شناسه صفحه ترجمه‌شده
 */
function clinic_website_get_translated_page_id($page_id = 0) {

    if (!$page_id) {
        $page_id = get_queried_object_id();
    }

    if (!$page_id) {
        return 0;
    }

    return (int) get_post_meta(
        $page_id,
        '_cw_translated_page_id',
        true
    );
}

/**
 * دریافت آدرس صفحه اصلی هر زبان
 */
function clinic_website_get_language_home_url($language = 'fa') {

    if ($language === 'en') {

        $english_home = get_page_by_path('en/home', OBJECT, 'page');

        if ($english_home && $english_home->post_status === 'publish') {
            return get_permalink($english_home->ID);
        }

        $english_root = get_page_by_path('en', OBJECT, 'page');

        if ($english_root) {
            return get_permalink($english_root->ID);
        }

        return home_url('/en/');
    }

    $persian_home_id = (int) get_option('page_on_front');

    if ($persian_home_id) {
        return get_permalink($persian_home_id);
    }

    return home_url('/');
}

/**
 * دریافت آدرس مقصد هنگام تغییر زبان
 */
function clinic_website_get_language_switch_url($target_language = '') {

    $current_language = clinic_website_get_current_language();

    if (!$target_language) {
        $target_language = ($current_language === 'fa') ? 'en' : 'fa';
    }

    // حفظ صفحه فعلی هنگام جابه‌جایی زبان در آرشیو پزشکان و خدمات
    if (is_post_type_archive(['clinic_doctor', 'clinic_service'])) {
        $post_type = get_query_var('post_type');

        if (is_array($post_type)) {
            $post_type = reset($post_type);
        }

        if (function_exists('clinic_website_get_post_type_archive_url')) {
            return clinic_website_get_post_type_archive_url($post_type, $target_language);
        }
    }

    // حفظ پروفایل پزشک یا جزئیات خدمت هنگام تغییر زبان
    if (is_singular(['clinic_doctor', 'clinic_service'])) {
        $post_id = get_queried_object_id();

        if (function_exists('clinic_website_get_post_url')) {
            return clinic_website_get_post_url($post_id, $target_language);
        }
    }

    // صفحات عادی دارای شناسه ترجمه‌شده
    $page_id = get_queried_object_id();

    if ($page_id) {

        $translated_page_id = clinic_website_get_translated_page_id($page_id);

        if (
            $translated_page_id &&
            get_post_status($translated_page_id) === 'publish'
        ) {
            return get_permalink($translated_page_id);
        }
    }

    return clinic_website_get_language_home_url($target_language);
}

/**
 * تنظیم ویژگی زبان و جهت صفحه
 */
add_filter('language_attributes', 'clinic_website_language_attributes', 10, 2);

function clinic_website_language_attributes($output, $doctype) {

    if (clinic_website_is_english()) {
        return 'lang="en-US" dir="ltr"';
    }

    return 'lang="fa-IR" dir="rtl"';
}

/**
 * افزودن کلاس زبان به بدنه صفحه
 */
add_filter('body_class', 'clinic_website_language_body_class');

function clinic_website_language_body_class($classes) {

    if (clinic_website_is_english()) {
        $classes[] = 'cw-language-en';
    } else {
        $classes[] = 'cw-language-fa';
    }

    return $classes;
}