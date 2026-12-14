
<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('clinic_website_get_current_language')
    ? clinic_website_get_current_language()
    : 'fa';

$is_rtl = ($lang !== 'en');

$service_id = get_the_ID();

// دریافت شناسه پزشکان مرتبط با خدمت
$doctor_ids = get_post_meta(
    $service_id,
    '_clinic_service_doctors',
    true
);

if (!is_array($doctor_ids)) {
    $doctor_ids = [];
}

$doctor_ids = array_values(array_unique(array_filter(array_map('absint', $doctor_ids))));

// دریافت پزشکان منتشرشده
$related_doctors = [];

if (!empty($doctor_ids)) {
    $doctors_query = new WP_Query([
        'post_type'      => 'clinic_doctor',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'post__in'       => $doctor_ids,
        'orderby'        => 'post__in',
    ]);

    if ($doctors_query->have_posts()) {
        while ($doctors_query->have_posts()) {
            $doctors_query->the_post();

            $doctor_id = get_the_ID();

            $status = get_post_meta(
                $doctor_id,
                '_clinic_doctor_status',
                true
            );

            // وضعیت خالی به معنی فعال است.
            if (!$status || $status === 'active') {
                $related_doctors[] = get_post($doctor_id);
            }
        }
    }

    wp_reset_postdata();
}
?>

<main class="cw-single-service" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

    <?php while (have_posts()) : the_post(); ?>

        <section class="cw-single-service-hero">
            <div class="cw-single-service-container">

                <span class="cw-single-service-eyebrow">
                    <?php echo esc_html($lang === 'en' ? 'CLINIC SERVICES' : 'درمانگاه ۲۰ رمضان'); ?>
                </span>

                <h1><?php echo esc_html(clinic_website_get_service_title($service_id, $lang)); ?></h1>

                <p>
                    <?php echo esc_html(
                        $lang === 'en'
                            ? 'Learn more about this medical service.'
                            : 'با جزئیات این خدمت درمانی آشنا شوید.'
                    ); ?>
                </p>

            </div>
        </section>

        <section class="cw-single-service-content">
            <div class="cw-single-service-container">

                <article class="cw-service-detail">

                    <div class="cw-service-detail-image">

                        <?php if (has_post_thumbnail()) : ?>

                            <?php the_post_thumbnail('large', [
                                'alt' => get_the_title(),
                            ]); ?>

                        <?php else : ?>

                            <img
                                src="<?php echo esc_url(home_url('/wp-content/uploads/2026/12/default.png')); ?>"
                                alt="<?php echo esc_attr(get_the_title()); ?>"
                            >

                        <?php endif; ?>

                    </div>

                    <div class="cw-service-detail-body">

                        <h2>
                            <?php echo esc_html(
                                $lang === 'en' ? 'About This Service' : 'درباره این خدمت'
                            ); ?>
                        </h2>

                        <div class="cw-service-detail-description">
                            <?php echo clinic_website_get_service_content($service_id, $lang); ?>
                        </div>

                        <?php
                        $categories = get_the_terms(
                            $service_id,
                            'clinic_service_category'
                        );
                        ?>

                        <?php if ($categories && !is_wp_error($categories)) : ?>

                            <div class="cw-service-categories">

                                <span>
                                    <?php echo esc_html(
                                        $lang === 'en' ? 'Categories:' : 'دسته‌بندی:'
                                    ); ?>
                                </span>

                                <?php foreach ($categories as $category) : ?>

                                    <span class="cw-service-category">
                                        <?php echo esc_html(clinic_website_get_service_category_name($category, $lang)); ?>
                                    </span>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </article>

                <?php if (!empty($related_doctors)) : ?>

                    <section class="cw-related-doctors">

                        <div class="cw-related-doctors-heading">

                            <span>
                                <?php echo esc_html(
                                    $lang === 'en' ? 'OUR MEDICAL TEAM' : 'تیم پزشکی'
                                ); ?>
                            </span>

                            <h2>
                                <?php echo esc_html(
                                    $lang === 'en'
                                        ? 'Doctors Related to This Service'
                                        : 'پزشکان مرتبط با این خدمت'
                                ); ?>
                            </h2>

                        </div>

                        <div class="cw-related-doctors-grid">

                            <?php foreach ($related_doctors as $doctor) : ?>

                                <article class="cw-related-doctor-card">

                                    <a
                                        class="cw-related-doctor-image"
                                        href="<?php echo esc_url(get_permalink($doctor->ID)); ?>"
                                    >

                                        <?php if (has_post_thumbnail($doctor->ID)) : ?>

                                            <?php echo get_the_post_thumbnail(
                                                $doctor->ID,
                                                'medium',
                                                ['alt' => esc_attr($doctor->post_title)]
                                            ); ?>

                                        <?php else : ?>

                                            <div class="cw-doctor-no-image">
                                                <span>✚</span>
                                            </div>

                                        <?php endif; ?>

                                    </a>

                                    <div class="cw-related-doctor-info">

                                        <h3>
                                            <a href="<?php echo esc_url(get_permalink($doctor->ID)); ?>">
                                                <?php echo esc_html($doctor->post_title); ?>
                                            </a>
                                        </h3>

                                        <?php
                                        $license = get_post_meta(
                                            $doctor->ID,
                                            '_clinic_doctor_license',
                                            true
                                        );

                                        $phone = get_post_meta(
                                            $doctor->ID,
                                            '_clinic_doctor_phone',
                                            true
                                        );
                                        ?>

                                        <?php if ($license) : ?>
                                            <p>
                                                <?php echo esc_html(
                                                    $lang === 'en' ? 'Medical License:' : 'نظام پزشکی:'
                                                ); ?>
                                                <?php echo esc_html($license); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if ($phone) : ?>
                                            <p dir="ltr">
                                                <?php echo esc_html($phone); ?>
                                            </p>
                                        <?php endif; ?>

                                        <a
                                            class="cw-related-doctor-link"
                                            href="<?php echo esc_url(get_permalink($doctor->ID)); ?>"
                                        >
                                            <?php echo esc_html(
                                                $lang === 'en' ? 'View Profile' : 'مشاهده پروفایل'
                                            ); ?>
                                            <span aria-hidden="true">←</span>
                                        </a>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    </section>

                <?php endif; ?>

                <div class="cw-service-back">
                    <a href="<?php echo esc_url(get_post_type_archive_link('clinic_service')); ?>">
                        <?php echo esc_html(
                            $lang === 'en' ? 'Back to All Services' : 'بازگشت به همه خدمات'
                        ); ?>
                    </a>
                </div>

            </div>
        </section>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>
