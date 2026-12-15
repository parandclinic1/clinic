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
        'مدیریت وب‌سایت',
        'مدیریت وب‌سایت',
        'manage_options',
        'clinic-website',
        'clinic_website_render_dashboard',
        'dashicons-admin-site-alt3',
        58
    );

    add_submenu_page(
        'clinic-website',
        'داشبورد',
        'داشبورد',
        'manage_options',
        'clinic-website',
        'clinic_website_render_dashboard'
    );

    add_submenu_page(
        'clinic-website',
        'تنظیمات وب‌سایت',
        'تنظیمات وب‌سایت',
        'manage_options',
        'clinic-website-settings',
        'clinic_website_render_settings'
    );
}

/**
 * داشبورد اصلی مدیریت وب‌سایت
 */
function clinic_website_render_dashboard() {

    if (!current_user_can('manage_options')) {
        return;
    }

    ?>
    <div class="wrap cws-dashboard" dir="rtl">

        <section class="cws-dashboard-hero">
            <div class="cws-dashboard-hero-content">
                <span class="cws-dashboard-eyebrow">CLINIC WEBSITE MANAGEMENT</span>
                <h1>مدیریت وب‌سایت درمانگاه</h1>
                <p>از این بخش می‌توانید محتوای صفحه اصلی و تنظیمات عمومی وب‌سایت درمانگاه ۲۰ رمضان را مدیریت کنید.</p>
            </div>
            <div class="cws-dashboard-hero-icon" aria-hidden="true">
                <span class="dashicons dashicons-admin-site-alt3"></span>
            </div>
        </section>

        <div class="cws-dashboard-section-heading">
            <div>
                <h2>دسترسی سریع</h2>
                <p>برای ورود به بخش موردنظر، یکی از گزینه‌های زیر را انتخاب کنید.</p>
            </div>
            <span class="cws-dashboard-section-mark"></span>
        </div>

        <div class="cws-dashboard-grid">

            <article class="cws-dashboard-card">
                <div class="cws-dashboard-card-top">
                    <div class="cws-dashboard-card-icon cws-icon-settings">
                        <span class="dashicons dashicons-admin-settings"></span>
                    </div>
                    <span class="cws-dashboard-card-index">01</span>
                </div>
                <h3>تنظیمات وب‌سایت</h3>
                <p>مدیریت مستقل محتوای صفحه اصلی، هویت بصری، شبکه‌های اجتماعی، فوتر و صفحه درباره ما.</p>
                <a class="cws-dashboard-card-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-settings')); ?>">
                    <span>ورود به تنظیمات وب‌سایت</span>
                    <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
                </a>
            </article>

        </div>

        <footer class="cws-dashboard-footer">
            <span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
            <span>سامانه مدیریت محتوای اختصاصی درمانگاه ۲۰ رمضان (شهید سلیمانی)</span>
        </footer>

    </div>
    <?php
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
