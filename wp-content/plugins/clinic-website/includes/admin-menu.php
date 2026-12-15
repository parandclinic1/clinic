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
        'مدیریت صفحات',
        'مدیریت صفحات',
        'manage_options',
        'clinic-website-pages',
        'clinic_website_render_pages'
    );

    add_submenu_page(
        'clinic-website',
        'تنظیمات عمومی',
        'تنظیمات عمومی',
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
                <p>از این بخش می‌توانید محتوای صفحات و تنظیمات اصلی وب‌سایت درمانگاه ۲۰ رمضان را مدیریت کنید.</p>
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
                    <div class="cws-dashboard-card-icon cws-icon-pages">
                        <span class="dashicons dashicons-admin-page"></span>
                    </div>
                    <span class="cws-dashboard-card-index">01</span>
                </div>
                <h3>مدیریت صفحات</h3>
                <p>مدیریت محتوای صفحات و بخش‌های مختلف وب‌سایت؛ ویرایش اطلاعات و به‌روزرسانی محتوای قابل نمایش.</p>
                <a class="cws-dashboard-card-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-pages')); ?>">
                    <span>ورود به مدیریت صفحات</span>
                    <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
                </a>
            </article>

            <article class="cws-dashboard-card">
                <div class="cws-dashboard-card-top">
                    <div class="cws-dashboard-card-icon cws-icon-settings">
                        <span class="dashicons dashicons-admin-appearance"></span>
                    </div>
                    <span class="cws-dashboard-card-index">02</span>
                </div>
                <h3>تنظیمات عمومی</h3>
                <p>مدیریت لوگوهای هدر و فوتر، فونت‌ها، رنگ‌بندی وب‌سایت، اطلاعات تماس و شبکه‌های اجتماعی.</p>
                <a class="cws-dashboard-card-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-settings')); ?>">
                    <span>ورود به تنظیمات عمومی</span>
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
    clinic_website_render_general_settings();
}
