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
                <p>مدیریت صفحه اصلی، بنرها، اسلایدر، لوگوها، فونت‌ها، رنگ‌بندی و اطلاعات عمومی وب‌سایت.</p>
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

    $section = isset($_GET['section'])
        ? sanitize_key(wp_unslash($_GET['section']))
        : 'home';

    if (!in_array($section, ['home', 'general'], true)) {
        $section = 'home';
    }

    $home_url = add_query_arg(
        ['page' => 'clinic-website-settings', 'section' => 'home'],
        admin_url('admin.php')
    );

    $general_url = add_query_arg(
        ['page' => 'clinic-website-settings', 'section' => 'general'],
        admin_url('admin.php')
    );
    ?>
    <div class="wrap" dir="rtl">
        <h1>تنظیمات وب‌سایت</h1>
        <p>تنظیمات در دو بخش مستقل دسته‌بندی شده‌اند تا دسترسی و ویرایش آن‌ها ساده‌تر باشد.</p>
        <nav class="nav-tab-wrapper" aria-label="بخش‌های تنظیمات وب‌سایت">
            <a href="<?php echo esc_url($home_url); ?>" class="nav-tab <?php echo $section === 'home' ? 'nav-tab-active' : ''; ?>">صفحه اصلی</a>
            <a href="<?php echo esc_url($general_url); ?>" class="nav-tab <?php echo $section === 'general' ? 'nav-tab-active' : ''; ?>">تنظیمات عمومی</a>
        </nav>
    </div>
    <?php

    if ($section === 'general') {
        clinic_website_render_general_settings();
    } else {
        clinic_website_render_home_settings();
    }
}
