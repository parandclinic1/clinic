<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$settings = get_option('clinic_website_home_settings', []);

$is_english = clinic_website_is_english();
$lang = $is_english ? 'en' : 'fa';

$hero = $settings[$lang] ?? [];

// اطلاعات بنر
$title = $hero['title'] ?? '';
$description = $hero['description'] ?? '';
$button_text = $hero['button_text'] ?? '';
$button_url = $hero['button_url'] ?? '';

$image_id = absint($settings['hero_image'] ?? 0);
$image_url = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
// اطلاعات بخش معرفی
$about_title = $hero['about_title'] ?? '';
$about_description = $hero['about_description'] ?? '';

$about_image_id = absint($settings['about_image'] ?? 0);
$about_image_url = $about_image_id
    ? wp_get_attachment_image_url($about_image_id, 'large')
    : '';
$about_video_id = absint($settings['about_video'] ?? 0);
$about_video_url = $about_video_id ? wp_get_attachment_url($about_video_id) : '';
$about_video_mime = $about_video_id ? get_post_mime_type($about_video_id) : '';
if (!$about_video_url || !is_string($about_video_mime) || strpos($about_video_mime, 'video/') !== 0) {
    $about_video_url = '';
}

// دریافت خدمات منتشرشده
$services_query = new WP_Query([
    'post_type'      => 'clinic_service',
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);
?>

<main id="primary" class="cw-homepage" dir="<?php echo $is_english ? 'ltr' : 'rtl'; ?>">

    <!-- بنر اصلی -->
    <section class="cw-hero">

        <?php if ($image_url) : ?>
            <div class="cw-hero-background">
                <img
                    src="<?php echo esc_url($image_url); ?>"
                    alt="<?php echo esc_attr($title); ?>">
            </div>
        <?php endif; ?>

        <div class="cw-hero-content">

            <?php if ($title) : ?>
                <h1><?php echo esc_html($title); ?></h1>
            <?php endif; ?>

            <?php if ($description) : ?>
                <p><?php echo esc_html($description); ?></p>
            <?php endif; ?>

            <?php if ($button_text && $button_url) : ?>
                <a class="cw-hero-button"
                    href="<?php echo esc_url($button_url); ?>">
                    <?php echo esc_html($button_text); ?>
                </a>
            <?php endif; ?>

        </div>

    </section>

    <script>
    (function () {
        var hero = document.querySelector('.cw-homepage .cw-hero');
        if (!hero || window.innerWidth <= 768) return;

        var panel = hero.querySelector('.cw-hero-content');
        var image = hero.querySelector('.cw-hero-background img');
        if (!panel || !image) return;

        var frame = 0;
        var lastX = 0;
        var lastY = 0;
        var active = false;
        var isLtr = document.querySelector('.cw-homepage').getAttribute('dir') === 'ltr';

        function resetHeroMotion() {
            active = false;
            if (frame) {
                window.cancelAnimationFrame(frame);
                frame = 0;
            }
            panel.style.transform = '';
            image.style.transform = '';
        }

        document.addEventListener('mousemove', function (event) {
            var rect = hero.getBoundingClientRect();
            var inside = event.clientX >= rect.left && event.clientX <= rect.right &&
                         event.clientY >= rect.top && event.clientY <= rect.bottom;

            if (!inside) {
                if (active) resetHeroMotion();
                return;
            }

            active = true;
            lastX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width) * 2 - 1));
            lastY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height) * 2 - 1));

            if (frame) window.cancelAnimationFrame(frame);
            frame = window.requestAnimationFrame(function () {
                var baseYaw = isLtr ? 4 : -4;
                panel.style.transform =
                    'perspective(1300px) rotateX(' + (-lastY * 7).toFixed(2) +
                    'deg) rotateY(' + (baseYaw + lastX * 8).toFixed(2) +
                    'deg) translate3d(' + (lastX * 22).toFixed(1) +
                    'px,' + (lastY * 16).toFixed(1) + 'px,48px)';

                image.style.transform =
                    'scale(1.10) translate3d(' + (-lastX * 28).toFixed(1) +
                    'px,' + (-lastY * 20).toFixed(1) + 'px,0)';
                frame = 0;
            });
        }, { passive: true });

        window.addEventListener('blur', resetHeroMotion);
    })();
    </script>

    <!-- معرفی درمانگاه -->
    <?php if ($about_title || $about_description || $about_image_url || $about_video_url) : ?>

        <section class="cw-about">

            <div class="cw-about-container">

                <?php if ($about_video_url || $about_image_url) : ?>
                    <div class="cw-about-image">
                        <?php if ($about_video_url) : ?>
                            <video
                                class="cw-about-video"
                                controls
                                playsinline
                                preload="metadata"
                                <?php if ($about_image_url) : ?>poster="<?php echo esc_url($about_image_url); ?>"<?php endif; ?>>
                                <source src="<?php echo esc_url($about_video_url); ?>" type="<?php echo esc_attr($about_video_mime); ?>">
                            </video>
                        <?php else : ?>
                            <img
                                src="<?php echo esc_url($about_image_url); ?>"
                                alt="<?php echo esc_attr($about_title); ?>">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="cw-about-content">

                    <?php if ($about_title) : ?>
                        <h2><?php echo esc_html($about_title); ?></h2>
                    <?php endif; ?>

                    <?php if ($about_description) : ?>
                        <div class="cw-about-description">
                            <?php echo wpautop(esc_html($about_description)); ?>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>

    <?php
    // دریافت اسلایدهای فعال و دارای تصویر
    $home_slides = $settings['slides'] ?? [];

    $active_slides = [];

    foreach ($home_slides as $slide) {

        if (
            !empty($slide['enabled']) &&
            !empty($slide['image']) &&
            wp_attachment_is_image(absint($slide['image']))
        ) {
            $active_slides[] = $slide;
        }
    }
    ?>

    <!-- اسلایدر تصاویر درمانگاه -->
    <?php if (!empty($active_slides)) : ?>

        <section class="cw-slider" aria-label="<?php echo $is_english ? 'Clinic gallery' : 'تصاویر درمانگاه'; ?>">

            <div class="cw-slider-container">

                <div class="cw-slider-track">

                    <?php foreach ($active_slides as $index => $slide) :

                        $slide_content = $slide[$lang] ?? [];

                        $slide_title = $slide_content['title'] ?? '';
                        $slide_description = $slide_content['description'] ?? '';
                        $slide_button_text = $slide_content['button_text'] ?? '';
                        $slide_button_url = $slide_content['button_url'] ?? '';

                        $slide_image_url = wp_get_attachment_image_url(
                            absint($slide['image']),
                            'full'
                        );

                    ?>

                        <div class="cw-slide <?php echo $index === 0 ? 'is-active' : ''; ?>"
                            data-slide="<?php echo esc_attr($index); ?>">

                            <img
                                class="cw-slide-image"
                                src="<?php echo esc_url($slide_image_url); ?>"
                                alt="<?php echo esc_attr($slide_title); ?>">

                            <?php if ($slide_title || $slide_description || ($slide_button_text && $slide_button_url)) : ?>

                                <div class="cw-slide-content">

                                    <?php if ($slide_title) : ?>
                                        <h2><?php echo esc_html($slide_title); ?></h2>
                                    <?php endif; ?>

                                    <?php if ($slide_description) : ?>
                                        <p><?php echo esc_html($slide_description); ?></p>
                                    <?php endif; ?>

                                    <?php if ($slide_button_text && $slide_button_url) : ?>
                                        <a href="<?php echo esc_url($slide_button_url); ?>"
                                            class="cw-slide-button">
                                            <?php echo esc_html($slide_button_text); ?>
                                        </a>
                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if (count($active_slides) > 1) : ?><div class="cw-slider-dots">
                        <?php foreach ($active_slides as $index => $slide) : ?>
                            <button
                                type="button"
                                class="cw-slider-dot <?php echo $index === 0 ? 'is-active' : ''; ?>"
                                data-slide-to="<?php echo esc_attr($index); ?>"
                                aria-label="<?php echo esc_attr(($is_english ? 'Slide ' : 'اسلاید شماره ') . ($index + 1)); ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- خدمات درمانگاه -->
    <?php if ($services_query->have_posts()) : ?>

        <section class="cw-services">

            <div class="cw-services-container">

                <div class="cw-services-header">
                    <h2>
                        <?php echo $is_english ? 'Our Services' : 'خدمات درمانگاه'; ?>
                    </h2>

                    <p>
                        <?php
                        echo $is_english
                            ? 'Explore our diagnostic and medical services.'
                            : 'با خدمات تشخیصی، درمانی و تخصصی درمانگاه آشنا شوید.';
                        ?>
                    </p>
                </div>

                <div class="cw-services-grid">

                    <?php while ($services_query->have_posts()) : $services_query->the_post(); ?>

                        <article class="cw-service-card">


                            <a
                                class="cw-service-image"
                                href="<?php the_permalink(); ?>">
                                <?php if (has_post_thumbnail()) : ?>

                                    <?php
                                    the_post_thumbnail('medium_large', [
                                        'alt' => clinic_website_get_service_title(get_the_ID(), $lang),
                                    ]);
                                    ?>

                                <?php else : ?>

                                    <img
                                        src="<?php echo esc_url(home_url('/wp-content/uploads/2026/12/default.png')); ?>"
                                        alt="<?php echo esc_attr(clinic_website_get_service_title(get_the_ID(), $lang)); ?>"
                                        loading="lazy">

                                <?php endif; ?>
                            </a>


                            <div class="cw-service-content">

                                <h3>
                                    <a href="<?php the_permalink(); ?>">
                                        <?php echo esc_html(clinic_website_get_service_title(get_the_ID(), $lang)); ?>
                                    </a>
                                </h3>

                                <div class="cw-service-description">
                                    <?php
                                    echo esc_html(
                                        wp_trim_words(
                                            clinic_website_get_service_excerpt(get_the_ID(), $lang),
                                            20,
                                            '...'
                                        )
                                    );
                                    ?>
                                </div>

                                <a
                                    class="cw-service-link"
                                    href="<?php the_permalink(); ?>">
                                    <?php echo $is_english ? 'View Details' : 'مشاهده جزئیات'; ?>
                                    <span aria-hidden="true">&larr;</span>
                                </a>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

                <div class="cw-services-footer">
                    <a href="<?php echo esc_url(get_post_type_archive_link('clinic_service')); ?>">
                        <?php echo $is_english ? 'View All Services' : 'مشاهده همه خدمات'; ?>
                    </a>
                </div>

            </div>

        </section>

    <?php endif; ?>

    <?php
    // پزشکان فعال برای بخش معرفی در صفحه اصلی
    $home_doctors_query = new WP_Query([
        'post_type' => 'clinic_doctor',
        'post_status' => 'publish',
        'posts_per_page' => 6,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'],
        'meta_query' => [
            'relation' => 'OR',
            ['key' => '_clinic_doctor_status', 'value' => 'active', 'compare' => '='],
            ['key' => '_clinic_doctor_status', 'compare' => 'NOT EXISTS'],
            ['key' => '_clinic_doctor_status', 'value' => '', 'compare' => '='],
        ],
    ]);
    ?>

    <!-- معرفی پزشکان درمانگاه -->
    <?php if ($home_doctors_query->have_posts()) : ?>
        <section class="cw-home-doctors" aria-labelledby="cw-home-doctors-title">
            <div class="cw-home-doctors-inner">
                <header class="cw-home-doctors-heading">
                    <span class="cw-home-doctors-eyebrow">
                        <?php echo esc_html($is_english ? 'OUR MEDICAL TEAM' : 'پزشکان درمانگاه ۲۰ رمضان'); ?>
                    </span>
                    <h2 id="cw-home-doctors-title">
                        <?php echo esc_html($is_english ? 'Meet Our Doctors' : 'پزشکان متخصص و مجرب'); ?>
                    </h2>
                    <p>
                        <?php echo esc_html($is_english
                            ? 'Experienced physicians and specialists, committed to your health.'
                            : 'با پزشکان متخصص و باتجربه درمانگاه آشنا شوید.'); ?>
                    </p>
                </header>

                <div class="cw-home-doctors-grid">
                    <?php while ($home_doctors_query->have_posts()) : $home_doctors_query->the_post(); ?>
                        <?php
                        $home_doctor_id = get_the_ID();
                        $home_doctor_name = clinic_website_get_doctor_name($home_doctor_id, $lang);
                        $home_doctor_terms = get_the_terms($home_doctor_id, 'doctor_specialty');
                        $home_doctor_specialties = [];

                        if ($home_doctor_terms && !is_wp_error($home_doctor_terms)) {
                            foreach ($home_doctor_terms as $home_doctor_term) {
                                $home_doctor_specialties[] = clinic_website_get_specialty_name($home_doctor_term, $lang);
                            }
                        }

                        $home_doctor_profile = clinic_website_get_post_url($home_doctor_id, $lang);
                        ?>
                        <article class="cw-home-doctor-card">
                            <a class="cw-home-doctor-photo" href="<?php echo esc_url($home_doctor_profile); ?>"
                               aria-label="<?php echo esc_attr($home_doctor_name); ?>">
                                <?php if (has_post_thumbnail($home_doctor_id)) : ?>
                                    <?php echo get_the_post_thumbnail($home_doctor_id, 'thumbnail', [
                                        'alt' => $home_doctor_name,
                                        'loading' => 'lazy',
                                    ]); ?>
                                <?php else : ?>
                                    <span class="cw-home-doctor-placeholder" aria-hidden="true">✚</span>
                                <?php endif; ?>
                            </a>
                            <div class="cw-home-doctor-info">
                                <h3><a href="<?php echo esc_url($home_doctor_profile); ?>"><?php echo esc_html($home_doctor_name); ?></a></h3>
                                <p><?php echo esc_html(!empty($home_doctor_specialties)
                                    ? implode('، ', $home_doctor_specialties)
                                    : ($is_english ? 'Medical specialist' : 'پزشک')); ?></p>
                                <a class="cw-home-doctor-link" href="<?php echo esc_url($home_doctor_profile); ?>">
                                    <?php echo esc_html($is_english ? 'View profile' : 'مشاهده پروفایل'); ?>
                                    <span aria-hidden="true">←</span>
                                </a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>

                <div class="cw-home-doctors-footer">
                    <a href="<?php echo esc_url(clinic_website_get_post_type_archive_url('clinic_doctor', $lang)); ?>">
                        <?php echo esc_html($is_english ? 'View all doctors' : 'مشاهده همه پزشکان'); ?>
                        <span aria-hidden="true">←</span>
                    </a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php wp_reset_postdata(); ?>

</main>

<?php get_footer(); ?>