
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
 * دریافت فهرست یکپارچه شبکه‌های اجتماعی از تنظیمات عمومی سایت.
 * این داده در فوتر و سایر صفحات، از جمله درباره ما، مشترک استفاده می‌شود.
 */
function clinic_website_get_social_links() {
    $settings = clinic_website_get_settings();

    // اگر فهرست جدید ثبت شده باشد، همان فهرست (حتی در حالت خالی) ملاک است.
    if (array_key_exists('footer_socials', $settings) && is_array($settings['footer_socials'])) {
        $socials = [];
        foreach ($settings['footer_socials'] as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = sanitize_text_field($item['label'] ?? '');
            $url = esc_url($item['url'] ?? '');
            $logo_id = absint($item['logo_id'] ?? 0);
            if ($label === '' && $url === '') {
                continue;
            }
            $socials[(string) $index] = [
                'label' => $label,
                'url' => $url,
                'logo_id' => $logo_id,
            ];
        }
        return $socials;
    }

    // سازگاری با تنظیمات قدیمی ایتا، روبیکا و بله
    return [
        'eitaa' => [
            'label' => 'ایتا',
            'url' => $settings['footer_eitaa'] ?? '',
            'logo_id' => absint($settings['footer_eitaa_logo'] ?? 0),
        ],
        'rubika' => [
            'label' => 'روبیکا',
            'url' => $settings['footer_rubika'] ?? '',
            'logo_id' => absint($settings['footer_rubika_logo'] ?? 0),
        ],
        'bale' => [
            'label' => 'بله',
            'url' => $settings['footer_bale'] ?? '',
            'logo_id' => absint($settings['footer_bale_logo'] ?? 0),
        ],
    ];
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



/** Return translated service title, falling back to Persian. */
function clinic_website_get_service_title($service_id=0,$language=null) {
    $service_id=$service_id?absint($service_id):get_the_ID();
    if (!$service_id) return '';
    if ($language===null) $language=function_exists('clinic_website_get_current_language')?clinic_website_get_current_language():'fa';
    if ($language==='en') {
        $title=get_post_meta($service_id,'_clinic_service_title_en',true);
        if ($title) return $title;
    }
    return get_the_title($service_id);
}

/** Return translated service excerpt, falling back to Persian. */
function clinic_website_get_service_excerpt($service_id=0,$language=null) {
    $service_id=$service_id?absint($service_id):get_the_ID();
    if (!$service_id) return '';
    if ($language===null) $language=function_exists('clinic_website_get_current_language')?clinic_website_get_current_language():'fa';
    if ($language==='en') {
        $excerpt=get_post_meta($service_id,'_clinic_service_excerpt_en',true);
        if ($excerpt) return $excerpt;
    }
    $excerpt=get_post_field('post_excerpt',$service_id);
    if ($excerpt) return $excerpt;
    return wp_trim_words(wp_strip_all_tags(get_post_field('post_content',$service_id)),30);
}

/** Return translated service body, falling back to Persian. */
function clinic_website_get_service_content($service_id=0,$language=null) {
    $service_id=$service_id?absint($service_id):get_the_ID();
    if (!$service_id) return '';
    if ($language===null) $language=function_exists('clinic_website_get_current_language')?clinic_website_get_current_language():'fa';
    if ($language==='en') {
        $content=get_post_meta($service_id,'_clinic_service_content_en',true);
        if ($content) return apply_filters('the_content',$content);
    }
    return apply_filters('the_content',get_post_field('post_content',$service_id));
}

/** Return translated service category name, falling back to Persian. */
function clinic_website_get_service_category_name($category,$language=null) {
    if (is_numeric($category)) $category=get_term(absint($category),'clinic_service_category');
    if (!$category || is_wp_error($category)) return '';
    if ($language===null) $language=function_exists('clinic_website_get_current_language')?clinic_website_get_current_language():'fa';
    if ($language==='en') {
        $name=get_term_meta($category->term_id,'_clinic_service_category_name_en',true);
        if ($name) return $name;
    }
    return $category->name;
}

/** Return translated service category description, falling back to Persian. */
function clinic_website_get_service_category_description($category,$language=null) {
    if (is_numeric($category)) $category=get_term(absint($category),'clinic_service_category');
    if (!$category || is_wp_error($category)) return '';
    if ($language===null) $language=function_exists('clinic_website_get_current_language')?clinic_website_get_current_language():'fa';
    if ($language==='en') {
        $description=get_term_meta($category->term_id,'_clinic_service_category_description_en',true);
        if ($description) return $description;
    }
    return $category->description;
}

/**
 * دریافت آدرس آرشیو پزشکان یا خدمات در زبان موردنظر.
 */
function clinic_website_get_post_type_archive_url($post_type, $language = null) {

    if ($language === null) {
        $language = function_exists('clinic_website_get_current_language')
            ? clinic_website_get_current_language()
            : 'fa';
    }

    $archive_slugs = [
        'clinic_doctor'  => 'doctors',
        'clinic_service' => 'clinic-services',
    ];

    if (!isset($archive_slugs[$post_type])) {
        return '';
    }

    if ($language === 'en') {
        return home_url('/en/' . $archive_slugs[$post_type] . '/');
    }

    return home_url('/' . $archive_slugs[$post_type] . '/');
}

/**
 * دریافت آدرس پروفایل پزشک یا جزئیات خدمت در زبان موردنظر.
 */
function clinic_website_get_post_url($post_id, $language = null) {

    $post = get_post($post_id);

    if (!$post || !in_array($post->post_type, ['clinic_doctor', 'clinic_service'], true)) {
        return '';
    }

    if ($language === null) {
        $language = function_exists('clinic_website_get_current_language')
            ? clinic_website_get_current_language()
            : 'fa';
    }

    $archive_slugs = [
        'clinic_doctor'  => 'doctors',
        'clinic_service' => 'clinic-services',
    ];

    if ($language === 'en') {
        return home_url(
            '/en/' . $archive_slugs[$post->post_type] . '/' . $post->post_name . '/'
        );
    }

    return home_url(
        '/' . $archive_slugs[$post->post_type] . '/' . $post->post_name . '/'
    );
}

/**
 * تبدیل خودکار لینک‌های داخلی CPT به نسخه انگلیسی در صفحات انگلیسی.
 */
function clinic_website_filter_post_type_link($permalink, $post, $leavename, $sample) {

    if (
        is_admin() ||
        !function_exists('clinic_website_is_english') ||
        !clinic_website_is_english()
    ) {
        return $permalink;
    }

    if (in_array($post->post_type, ['clinic_doctor', 'clinic_service'], true)) {
        return clinic_website_get_post_url($post->ID, 'en');
    }

    return $permalink;
}
add_filter('post_type_link', 'clinic_website_filter_post_type_link', 10, 4);

/**
 * تبدیل خودکار لینک آرشیو CPT به نسخه انگلیسی.
 */
function clinic_website_filter_post_type_archive_link($link, $post_type) {

    if (
        !is_admin() &&
        function_exists('clinic_website_is_english') &&
        clinic_website_is_english() &&
        in_array($post_type, ['clinic_doctor', 'clinic_service'], true)
    ) {
        return clinic_website_get_post_type_archive_url($post_type, 'en');
    }

    return $link;
}
add_filter('post_type_archive_link', 'clinic_website_filter_post_type_archive_link', 10, 2);
