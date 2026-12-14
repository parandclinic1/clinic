
<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('clinic_website_get_current_language')
    ? clinic_website_get_current_language()
    : 'fa';

$is_rtl = ($lang !== 'en');

$doctor_id = get_the_ID();
$doctor_name = function_exists('clinic_website_get_doctor_name')
    ? clinic_website_get_doctor_name($doctor_id, $lang)
    : get_the_title($doctor_id);

// اطلاعات پزشک
$license = get_post_meta($doctor_id, '_clinic_doctor_license', true);
$phone   = get_post_meta($doctor_id, '_clinic_doctor_phone', true);
$status  = get_post_meta($doctor_id, '_clinic_doctor_status', true);

if (!$status) {
    $status = 'active';
}

// تخصص‌های پزشک
$specialties = get_the_terms($doctor_id, 'doctor_specialty');

// برنامه هفتگی پزشک
$weekly_schedule = get_post_meta(
    $doctor_id,
    '_clinic_doctor_weekly_schedule',
    true
);

if (!is_array($weekly_schedule)) {
    $weekly_schedule = [];
}

// ترتیب روزهای هفته
$days = function_exists('clinic_core_schedule_days')
    ? clinic_core_schedule_days()
    : [
        'saturday'  => 'شنبه',
        'sunday'    => 'یکشنبه',
        'monday'    => 'دوشنبه',
        'tuesday'   => 'سه‌شنبه',
        'wednesday' => 'چهارشنبه',
        'thursday'  => 'پنجشنبه',
        'friday'    => 'جمعه',
    ];

$english_days = [
    'saturday'  => 'Saturday',
    'sunday'    => 'Sunday',
    'monday'    => 'Monday',
    'tuesday'   => 'Tuesday',
    'wednesday' => 'Wednesday',
    'thursday'  => 'Thursday',
    'friday'    => 'Friday',
];

// گروه‌بندی بازه‌های زمانی بر اساس روز
$grouped_schedule = [];

foreach ($weekly_schedule as $row) {
    $day = $row['day'] ?? '';

    if (
        !isset($days[$day]) ||
        empty($row['start']) ||
        empty($row['end'])
    ) {
        continue;
    }

    $grouped_schedule[$day][] = [
        'start' => $row['start'],
        'end'   => $row['end'],
    ];
}

// خدمات مرتبط با پزشک
$service_ids = get_post_meta(
    $doctor_id,
    '_clinic_doctor_services',
    true
);

if (!is_array($service_ids)) {
    $service_ids = [];
}

$service_ids = array_values(
    array_unique(
        array_filter(array_map('absint', $service_ids))
    )
);

$related_services = [];

if (!empty($service_ids)) {
    $services_query = new WP_Query([
        'post_type'      => 'clinic_service',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'post__in'       => $service_ids,
        'orderby'        => 'post__in',
    ]);

    if ($services_query->have_posts()) {
        while ($services_query->have_posts()) {
            $services_query->the_post();
            $related_services[] = get_post();
        }
    }

    wp_reset_postdata();
}
?>

<main class="cw-single-doctor" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

    <?php while (have_posts()) : the_post(); ?>

        <!-- معرفی پزشک -->
        <section class="cw-doctor-hero">
            <div class="cw-doctor-container">

                <div class="cw-doctor-profile">

                    <div class="cw-doctor-profile-image">
                        <?php if (has_post_thumbnail()) : ?>

                            <?php the_post_thumbnail('large', [
                                'alt' => $doctor_name,
                            ]); ?>

                        <?php else : ?>

                            <div class="cw-doctor-image-placeholder">
                                <span>✚</span>
                            </div>

                        <?php endif; ?>
                    </div>

                    <div class="cw-doctor-profile-info">

                        <span class="cw-doctor-eyebrow">
                            <?php echo esc_html(
                                $lang === 'en'
                                    ? 'MEDICAL TEAM'
                                    : 'تیم پزشکی درمانگاه ۲۰ رمضان'
                            ); ?>
                        </span>

                        <h1><?php echo esc_html($doctor_name); ?></h1>

                        <?php if ($specialties && !is_wp_error($specialties)) : ?>

                            <div class="cw-doctor-specialties">

                                <?php foreach ($specialties as $specialty) : ?>

                                    <span class="cw-doctor-specialty">
                                        <?php echo esc_html(
                                            function_exists('clinic_website_get_specialty_name')
                                                ? clinic_website_get_specialty_name($specialty, $lang)
                                                : $specialty->name
                                        ); ?>
                                    </span>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <span class="cw-doctor-status <?php echo $status === 'active' ? 'is-active' : 'is-inactive'; ?>">
                            <?php
                            echo esc_html(
                                $status === 'active'
                                    ? ($lang === 'en' ? 'Active' : 'فعال')
                                    : ($lang === 'en' ? 'Inactive' : 'غیرفعال')
                            );
                            ?>
                        </span>

                        <div class="cw-doctor-contact">

                            <?php if ($license) : ?>
                                <div class="cw-doctor-contact-item">
                                    <span>
                                        <?php echo esc_html(
                                            $lang === 'en'
                                                ? 'Medical License'
                                                : 'شماره نظام پزشکی'
                                        ); ?>
                                    </span>
                                    <strong><?php echo esc_html($license); ?></strong>
                                </div>
                            <?php endif; ?>

                            <?php if ($phone) : ?>
                                <div class="cw-doctor-contact-item">
                                    <span>
                                        <?php echo esc_html(
                                            $lang === 'en'
                                                ? 'Contact Number'
                                                : 'شماره تماس'
                                        ); ?>
                                    </span>
                                    <strong dir="ltr">
                                        <?php echo esc_html($phone); ?>
                                    </strong>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>
        </section>

        <!-- معرفی و توضیحات پزشک -->
        <section class="cw-doctor-content">
            <div class="cw-doctor-container">

                <article class="cw-doctor-description">

                    <div class="cw-doctor-section-heading">
                        <span>
                            <?php echo esc_html(
                                $lang === 'en' ? 'ABOUT THE DOCTOR' : 'معرفی پزشک'
                            ); ?>
                        </span>

                        <h2>
                            <?php echo esc_html(
                                $lang === 'en' ? 'Professional Profile' : 'درباره پزشک'
                            ); ?>
                        </h2>
                    </div>

                    <div class="cw-doctor-description-text">
                        <?php the_content(); ?>
                    </div>

                </article>

                <!-- برنامه هفتگی -->
                <section class="cw-doctor-schedule">

                    <div class="cw-doctor-section-heading">
                        <span>
                            <?php echo esc_html(
                                $lang === 'en' ? 'WORKING HOURS' : 'زمان‌بندی حضور'
                            ); ?>
                        </span>

                        <h2>
                            <?php echo esc_html(
                                $lang === 'en'
                                    ? 'Weekly Schedule'
                                    : 'برنامه حضور هفتگی پزشک'
                            ); ?>
                        </h2>
                    </div>

                    <?php if (!empty($grouped_schedule)) : ?>

                        <div class="cw-doctor-schedule-grid">

                            <?php foreach ($days as $day_key => $day_label) : ?>

                                <?php if (empty($grouped_schedule[$day_key])) {
                                    continue;
                                } ?>

                                <div class="cw-doctor-schedule-day">

                                    <h3>
                                        <?php echo esc_html(
                                            $lang === 'en'
                                                ? $english_days[$day_key]
                                                : $day_label
                                        ); ?>
                                    </h3>

                                    <div class="cw-doctor-schedule-times">

                                        <?php foreach ($grouped_schedule[$day_key] as $time) : ?>

                                            <div class="cw-doctor-time">
                                                <span dir="ltr">
                                                    <?php echo esc_html($time['start']); ?>
                                                </span>

                                                <span class="cw-doctor-time-separator">—</span>

                                                <span dir="ltr">
                                                    <?php echo esc_html($time['end']); ?>
                                                </span>
                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else : ?>

                        <div class="cw-doctor-empty">
                            <?php echo esc_html(
                                $lang === 'en'
                                    ? 'No weekly schedule has been registered.'
                                    : 'برنامه حضور هفتگی برای این پزشک ثبت نشده است.'
                            ); ?>
                        </div>

                    <?php endif; ?>

                </section>

                <!-- خدمات قابل ارائه -->
                <section class="cw-doctor-services">

                    <div class="cw-doctor-section-heading">
                        <span>
                            <?php echo esc_html(
                                $lang === 'en' ? 'MEDICAL SERVICES' : 'خدمات درمانی'
                            ); ?>
                        </span>

                        <h2>
                            <?php echo esc_html(
                                $lang === 'en'
                                    ? 'Services Provided'
                                    : 'خدمات قابل ارائه توسط پزشک'
                            ); ?>
                        </h2>
                    </div>

                    <?php if (!empty($related_services)) : ?>

                        <div class="cw-doctor-services-grid">

                            <?php foreach ($related_services as $service) : ?>

                                <article class="cw-doctor-service-card">

                                    <a
                                        class="cw-doctor-service-image"
                                        href="<?php echo esc_url(get_permalink($service->ID)); ?>"
                                    >

                                        <?php if (has_post_thumbnail($service->ID)) : ?>

                                            <?php echo get_the_post_thumbnail(
                                                $service->ID,
                                                'medium_large',
                                                ['alt' => esc_attr($service->post_title)]
                                            ); ?>

                                        <?php else : ?>

                                            <div class="cw-doctor-service-placeholder">
                                                <span>✚</span>
                                            </div>

                                        <?php endif; ?>

                                    </a>

                                    <div class="cw-doctor-service-info">

                                        <h3>
                                            <a href="<?php echo esc_url(get_permalink($service->ID)); ?>">
                                                <?php echo esc_html($service->post_title); ?>
                                            </a>
                                        </h3>

                                        <a
                                            class="cw-doctor-service-link"
                                            href="<?php echo esc_url(get_permalink($service->ID)); ?>"
                                        >
                                            <?php echo esc_html(
                                                $lang === 'en'
                                                    ? 'View Details'
                                                    : 'مشاهده جزئیات'
                                            ); ?>
                                            <span aria-hidden="true">←</span>
                                        </a>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php else : ?>

                        <div class="cw-doctor-empty">
                            <?php echo esc_html(
                                $lang === 'en'
                                    ? 'No services have been registered for this doctor.'
                                    : 'خدمتی برای این پزشک ثبت نشده است.'
                            ); ?>
                        </div>

                    <?php endif; ?>

                </section>

                <!-- بازگشت -->
                <div class="cw-doctor-back">
                    <a href="<?php echo esc_url(get_post_type_archive_link('clinic_doctor')); ?>">
                        <?php echo esc_html(
                            $lang === 'en'
                                ? 'Back to All Doctors'
                                : 'بازگشت به فهرست پزشکان'
                        ); ?>
                    </a>
                </div>

            </div>
        </section>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>
