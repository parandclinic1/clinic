<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * داشبورد اختصاصی مدیریت درمانگاه
 */
function clinic_core_render_dashboard_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $doctor_counts = wp_count_posts('clinic_doctor');
    $doctor_count = isset($doctor_counts->publish) ? (int) $doctor_counts->publish : 0;

    $service_counts = wp_count_posts('clinic_service');
    $service_count = isset($service_counts->publish) ? (int) $service_counts->publish : 0;

    $scheduled_query = new WP_Query([
        'post_type'      => 'clinic_doctor',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_clinic_doctor_weekly_schedule',
            'compare' => 'EXISTS',
        ]],
        'no_found_rows' => true,
    ]);
    $scheduled_count = count($scheduled_query->posts);
    wp_reset_postdata();

    $changes = get_option('clinic_core_doctor_changes', []);
    $change_count = is_array($changes) ? count($changes) : 0;

    $hours = get_option('clinic_core_clinic_hours', []);
    $hours_saved = is_array($hours) && !empty($hours);

    $cards = [
        ['title' => 'پزشکان', 'count' => $doctor_count, 'desc' => 'پزشک منتشرشده', 'icon' => 'dashicons-id-alt', 'url' => admin_url('edit.php?post_type=clinic_doctor'), 'color' => '#2271b1'],
        ['title' => 'خدمات درمانگاه', 'count' => $service_count, 'desc' => 'خدمت منتشرشده', 'icon' => 'dashicons-heart', 'url' => admin_url('edit.php?post_type=clinic_service'), 'color' => '#16856b'],
        ['title' => 'برنامه هفتگی پزشکان', 'count' => $scheduled_count, 'desc' => 'پزشک دارای برنامه هفتگی', 'icon' => 'dashicons-calendar-alt', 'url' => admin_url('admin.php?page=clinic-core-schedules'), 'color' => '#8a62b5'],
        ['title' => 'تغییرات برنامه پزشکان', 'count' => $change_count, 'desc' => 'تغییر ثبت‌شده', 'icon' => 'dashicons-update', 'url' => admin_url('admin.php?page=clinic-core-doctor-changes'), 'color' => '#c47b27'],
    ];
    ?>
    <div class="wrap clinic-core-dashboard" dir="rtl">
        <style>
            .clinic-core-dashboard{max-width:1250px}
            .clinic-core-dashboard-header{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:22px 0 25px;padding:25px 28px;background:#fff;border:1px solid #e2e8f0;border-radius:12px}
            .clinic-core-dashboard-header h1{margin:0 0 8px;color:#172b4d;font-size:24px}
            .clinic-core-dashboard-header p{margin:0;color:#64748b;font-size:13px}
            .clinic-core-dashboard-version{color:#64748b;font-size:12px;white-space:nowrap}
            .clinic-core-dashboard-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:20px 0 30px}
            .clinic-core-stat-card{display:flex;flex-direction:column;min-height:145px;padding:20px;background:#fff;border:1px solid #e2e8f0;border-radius:11px;text-decoration:none;transition:transform .15s,box-shadow .15s}
            .clinic-core-stat-card:hover{transform:translateY(-2px);box-shadow:0 5px 18px rgba(15,23,42,.07)}
            .clinic-core-stat-top{display:flex;align-items:center;justify-content:space-between;gap:10px}
            .clinic-core-stat-title{color:#475569;font-size:13px;font-weight:600}
            .clinic-core-stat-icon{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:9px;background:#f1f5f9;font-size:20px}
            .clinic-core-stat-number{margin-top:15px;color:#172b4d;font-size:29px;line-height:1.2;font-weight:700}
            .clinic-core-stat-description{margin-top:7px;color:#94a3b8;font-size:11px}
            .clinic-core-dashboard-section{margin:25px 0;padding:22px;background:#fff;border:1px solid #e2e8f0;border-radius:11px}
            .clinic-core-dashboard-section h2{margin:0 0 17px;color:#172b4d;font-size:16px}
            .clinic-core-quick-links{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
            .clinic-core-quick-link{display:flex;align-items:center;gap:12px;min-height:58px;padding:12px 14px;color:#334155;text-decoration:none;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px}
            .clinic-core-quick-link:hover{color:#135e96;background:#f0f7fc;border-color:#b8d5ea}
            .clinic-core-quick-link .dashicons{color:#64748b;font-size:20px}
            .clinic-core-status-row{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:13px 0;border-bottom:1px solid #f1f5f9}
            .clinic-core-status-row:last-child{border-bottom:0}
            .clinic-core-status-label{color:#475569;font-size:13px}
            .clinic-core-status-value{font-size:12px;font-weight:600}
            .clinic-core-status-ok{color:#16856b}
            .clinic-core-status-pending{color:#b7791f}
            @media(max-width:1100px){.clinic-core-dashboard-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.clinic-core-quick-links{grid-template-columns:repeat(2,minmax(0,1fr))}}
            @media(max-width:600px){.clinic-core-dashboard-header{align-items:flex-start;flex-direction:column}.clinic-core-dashboard-grid,.clinic-core-quick-links{grid-template-columns:1fr}}
        </style>

        <div class="clinic-core-dashboard-header">
            <div>
                <h1>مدیریت درمانگاه</h1>
                <p>داشبورد مرکزی مدیریت پزشکان، خدمات و برنامه‌ریزی درمانگاه</p>
            </div>
            <div class="clinic-core-dashboard-version">Clinic Core نسخه <?php echo esc_html(CLINIC_CORE_VERSION); ?></div>
        </div>

        <h2>نمای کلی درمانگاه</h2>
        <div class="clinic-core-dashboard-grid">
            <?php foreach ($cards as $card) : ?>
                <a class="clinic-core-stat-card" href="<?php echo esc_url($card['url']); ?>">
                    <div class="clinic-core-stat-top">
                        <span class="clinic-core-stat-title"><?php echo esc_html($card['title']); ?></span>
                        <span class="clinic-core-stat-icon" style="color:<?php echo esc_attr($card['color']); ?>">
                            <span class="dashicons <?php echo esc_attr($card['icon']); ?>"></span>
                        </span>
                    </div>
                    <span class="clinic-core-stat-number"><?php echo esc_html(number_format_i18n($card['count'])); ?></span>
                    <span class="clinic-core-stat-description"><?php echo esc_html($card['desc']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="clinic-core-dashboard-section">
            <h2>دسترسی سریع</h2>
            <div class="clinic-core-quick-links">
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('post-new.php?post_type=clinic_doctor')); ?>"><span class="dashicons dashicons-plus-alt2"></span><span>افزودن پزشک جدید</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('edit.php?post_type=clinic_doctor')); ?>"><span class="dashicons dashicons-id-alt"></span><span>فهرست پزشکان</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('post-new.php?post_type=clinic_service')); ?>"><span class="dashicons dashicons-plus-alt2"></span><span>افزودن خدمت جدید</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('edit.php?post_type=clinic_service')); ?>"><span class="dashicons dashicons-heart"></span><span>فهرست خدمات</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-core-schedules')); ?>"><span class="dashicons dashicons-calendar-alt"></span><span>برنامه هفتگی پزشکان</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-core-doctor-changes')); ?>"><span class="dashicons dashicons-update"></span><span>تغییرات برنامه پزشکان</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('admin.php?page=clinic-core-hours')); ?>"><span class="dashicons dashicons-clock"></span><span>ساعات فعالیت درمانگاه</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=doctor_specialty&post_type=clinic_doctor')); ?>"><span class="dashicons dashicons-tag"></span><span>مدیریت تخصص‌ها</span></a>
                <a class="clinic-core-quick-link" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=clinic_service_category&post_type=clinic_service')); ?>"><span class="dashicons dashicons-category"></span><span>دسته‌بندی خدمات</span></a>
            </div>
        </div>

        <div class="clinic-core-dashboard-section">
            <h2>وضعیت تنظیمات</h2>
            <div class="clinic-core-status-row">
                <span class="clinic-core-status-label">ساعات فعالیت درمانگاه</span>
                <span class="clinic-core-status-value <?php echo $hours_saved ? 'clinic-core-status-ok' : 'clinic-core-status-pending'; ?>">
                    <?php echo $hours_saved ? 'اطلاعات ثبت شده است' : 'هنوز اطلاعاتی ثبت نشده است'; ?>
                </span>
            </div>
            <div class="clinic-core-status-row">
                <span class="clinic-core-status-label">برنامه هفتگی پزشکان</span>
                <span class="clinic-core-status-value <?php echo $scheduled_count > 0 ? 'clinic-core-status-ok' : 'clinic-core-status-pending'; ?>">
                    <?php echo $scheduled_count > 0 ? 'برای پزشکان برنامه ثبت شده است' : 'هنوز برنامه‌ای ثبت نشده است'; ?>
                </span>
            </div>
        </div>
    </div>
    <?php
}
