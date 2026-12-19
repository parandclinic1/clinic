<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت منوی اصلی مدیریت وب‌سایت
 */
add_action('admin_menu', 'clinic_website_register_admin_menu');

function clinic_website_register_admin_menu() {

    add_menu_page(
        'تنظیمات وب‌سایت',
        'مدیریت وب‌سایت',
        'manage_options',
        'clinic-website-settings',
        'clinic_website_render_settings',
        'dashicons-admin-site-alt3',
        58
    );

    add_submenu_page(
        'clinic-website-settings',
        'اسلایدر تصاویر',
        'اسلایدر تصاویر',
        'manage_options',
        'clinic-website-showcase',
        'clinic_website_render_showcase_settings'
    );

    add_submenu_page(
        'clinic-website-settings',
        'تنظیمات وب‌سایت',
        'تنظیمات وب‌سایت',
        'manage_options',
        'clinic-website-settings',
        'clinic_website_render_settings'
    );
}

/**
 * صفحه تنظیمات عمومی
 */
function clinic_website_render_settings() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $sections = [
        'hero' => 'بنر اصلی',
        'intro' => 'معرفی درمانگاه',
        'slider' => 'اسلایدر',
        'logos' => 'لوگوهای وب‌سایت',
        'social' => 'شبکه‌های اجتماعی',
        'footer' => 'مدیریت فوتر',
        'theme' => 'رنگ‌بندی و فونت‌ها',
        'about' => 'صفحه درباره ما',
    ];

    $section = isset($_GET['section'])
        ? sanitize_key(wp_unslash($_GET['section']))
        : 'hero';

    if (!isset($sections[$section])) {
        $section = 'hero';
    }
    ?>
    <div class="wrap" dir="rtl">
        <h1>تنظیمات وب‌سایت</h1>
        <p>هر بخش را جداگانه انتخاب و ویرایش کنید. اطلاعات هر بخش مستقل ذخیره می‌شود.</p>
        <nav class="nav-tab-wrapper" aria-label="بخش‌های تنظیمات وب‌سایت">
            <?php foreach ($sections as $key => $label) :
                $url = add_query_arg(
                    ['page' => 'clinic-website-settings', 'section' => $key],
                    admin_url('admin.php')
                );
            ?>
                <a href="<?php echo esc_url($url); ?>" class="nav-tab <?php echo $section === $key ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php

    if (in_array($section, ['hero', 'intro', 'slider'], true)) {
        clinic_website_render_home_settings($section);
    } elseif (in_array($section, ['logos', 'social', 'footer', 'theme'], true)) {
        clinic_website_render_general_settings($section);
    } else {
        clinic_website_render_about_settings();
    }
}
