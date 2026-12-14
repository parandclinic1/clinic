
<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('clinic_website_get_current_language')
    ? clinic_website_get_current_language()
    : 'fa';

$is_rtl = ($lang !== 'en');

$page_title = ($lang === 'en') ? 'Our Doctors' : 'پزشکان درمانگاه';

$page_description = ($lang === 'en')
    ? 'Meet our medical team and explore their specialties and professional profiles.'
    : 'با پزشکان متخصص درمانگاه ۲۰ رمضان آشنا شوید و اطلاعات و تخصص هر پزشک را مشاهده کنید.';

// شماره صفحه جاری
$paged = max(1, get_query_var('paged'));

// دریافت پزشکان منتشرشده و فعال
$doctors_query = new WP_Query([
    'post_type'      => 'clinic_doctor',
    'post_status'    => 'publish',
    'posts_per_page' => 9,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => [
        'relation' => 'OR',
        [
            'key'     => '_clinic_doctor_status',
            'value'   => 'active',
            'compare' => '=',
        ],
        [
            'key'     => '_clinic_doctor_status',
            'compare' => 'NOT EXISTS',
        ],
        [
            'key'     => '_clinic_doctor_status',
            'value'   => '',
            'compare' => '=',
        ],
    ],
]);
?>

<main class="cw-doctors-archive" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

    <!-- سربرگ صفحه -->
    <section class="cw-doctors-archive-hero">
        <div class="cw-doctors-archive-inner">

            <span class="cw-doctors-archive-eyebrow">
                <?php echo esc_html(
                    $lang === 'en'
                        ? 'MEDICAL TEAM'
                        : 'درمانگاه ۲۰ رمضان'
                ); ?>
            </span>

            <h1><?php echo esc_html($page_title); ?></h1>

            <p><?php echo esc_html($page_description); ?></p>

        </div>
    </section>

    <!-- فهرست پزشکان -->
    <section class="cw-doctors-archive-content">
        <div class="cw-doctors-archive-inner">

            <?php if ($doctors_query->have_posts()) : ?>

                <div class="cw-doctors-grid">

                    <?php while ($doctors_query->have_posts()) : $doctors_query->the_post(); ?>

                        <?php
                        $doctor_id = get_the_ID();

                        $doctor_name = function_exists('clinic_website_get_doctor_name')
                            ? clinic_website_get_doctor_name($doctor_id, $lang)
                            : get_the_title($doctor_id);

                        $specialties = get_the_terms(
                            $doctor_id,
                            'doctor_specialty'
                        );

                        $excerpt = has_excerpt()
                            ? get_the_excerpt()
                            : wp_trim_words(
                                wp_strip_all_tags(get_the_content()),
                                22
                            );
                        ?>

                        <article class="cw-doctor-card">

                            <!-- تصویر پزشک -->
                            <a
                                class="cw-doctor-card-image"
                                href="<?php the_permalink(); ?>"
                                aria-label="<?php the_title_attribute(); ?>"
                            >

                                <?php if (has_post_thumbnail()) : ?>

                                    <?php the_post_thumbnail('large', [
                                        'alt' => $doctor_name,
                                    ]); ?>

                                <?php else : ?>

                                    <div class="cw-doctor-card-no-image">
                                        <span>✚</span>
                                    </div>

                                <?php endif; ?>

                            </a>

                            <!-- اطلاعات پزشک -->
                            <div class="cw-doctor-card-body">

                                <h2>
                                    <a href="<?php the_permalink(); ?>">
                                        <?php echo esc_html($doctor_name); ?>
                                    </a>
                                </h2>

                                <?php if ($specialties && !is_wp_error($specialties)) : ?>

                                    <div class="cw-doctor-card-specialties">

                                        <?php foreach ($specialties as $specialty) : ?>

                                            <span>
                                                <?php echo esc_html(
                                                    function_exists('clinic_website_get_specialty_name')
                                                        ? clinic_website_get_specialty_name($specialty, $lang)
                                                        : $specialty->name
                                                ); ?>
                                            </span>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                                <?php if (!empty($excerpt)) : ?>

                                    <div class="cw-doctor-card-excerpt">
                                        <?php echo esc_html($excerpt); ?>
                                    </div>

                                <?php endif; ?>

                                <a
                                    class="cw-doctor-card-button"
                                    href="<?php the_permalink(); ?>"
                                >
                                    <?php echo esc_html(
                                        $lang === 'en'
                                            ? 'View Profile'
                                            : 'مشاهده پروفایل'
                                    ); ?>

                                    <span aria-hidden="true">←</span>
                                </a>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

                <!-- صفحه‌بندی -->
                <?php if ($doctors_query->max_num_pages > 1) : ?>

                    <div class="cw-doctors-pagination">

                        <?php
                        echo paginate_links([
                            'base'      => str_replace(
                                999999999,
                                '%#%',
                                esc_url(get_pagenum_link(999999999))
                            ),
                            'format'    => '?paged=%#%',
                            'current'   => $paged,
                            'total'     => $doctors_query->max_num_pages,
                            'mid_size'  => 2,
                            'prev_text' => $lang === 'en' ? 'Previous' : 'قبلی',
                            'next_text' => $lang === 'en' ? 'Next' : 'بعدی',
                        ]);
                        ?>

                    </div>

                <?php endif; ?>

            <?php else : ?>

                <div class="cw-doctors-empty">

                    <h2>
                        <?php echo esc_html(
                            $lang === 'en'
                                ? 'No doctors found'
                                : 'پزشکی یافت نشد'
                        ); ?>
                    </h2>

                    <p>
                        <?php echo esc_html(
                            $lang === 'en'
                                ? 'There are currently no doctors available for display.'
                                : 'در حال حاضر پزشکی برای نمایش وجود ندارد.'
                        ); ?>
                    </p>

                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<?php
wp_reset_postdata();
get_footer();
?>
