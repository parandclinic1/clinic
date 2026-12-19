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

// دریافت خدمات منتشرشده
$services_query = new WP_Query([
    'post_type'      => 'clinic_service',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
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

    <!-- معرفی درمانگاه -->
    <?php if ($about_title || $about_description || $about_image_url) : ?>

        <section class="cw-about">

            <div class="cw-about-container">

                <?php if ($about_image_url) : ?>
                    <div class="cw-about-image">
                        <img
                            src="<?php echo esc_url($about_image_url); ?>"
                            alt="<?php echo esc_attr($about_title); ?>">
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
    // دریافت اسلایدهای گالری؛ سازگاری با داده‌های قدیمیِ تصویرمحور
    $showcase_saved = get_option('clinic_website_showcase_images', []);
    $showcase_slides = [];
    $showcase_heading_saved = get_option('clinic_website_showcase_heading', []);
    $showcase_heading_saved = is_array($showcase_heading_saved) ? $showcase_heading_saved : [];
    $showcase_heading = [
        'eyebrow' => $showcase_heading_saved[$is_english ? 'eyebrow_en' : 'eyebrow_fa'] ?? '',
        'title' => $showcase_heading_saved[$is_english ? 'title_en' : 'title_fa'] ?? '',
        'description' => $showcase_heading_saved[$is_english ? 'description_en' : 'description_fa'] ?? '',
    ];

    if (is_array($showcase_saved)) {
        foreach ($showcase_saved as $saved_slide) {
            if (!is_array($saved_slide)) {
                $saved_slide = ['image' => absint($saved_slide)];
            }

            $attachment_id = absint($saved_slide['image'] ?? 0);
            if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
                continue;
            }

            $image_url = wp_get_attachment_image_url($attachment_id, 'full');
            if (!$image_url) {
                continue;
            }

            $showcase_slides[] = [
                'url' => $image_url,
                'alt' => get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
                'region' => $saved_slide[$is_english ? 'region_en' : 'region_fa'] ?? '',
                'title' => $saved_slide[$is_english ? 'title_en' : 'title_fa'] ?? '',
                'description' => $saved_slide[$is_english ? 'description_en' : 'description_fa'] ?? '',
            ];
        }
    }
    ?>

    <!-- گالری تمام‌عرض با اسلاید مرکزی و حرکت پیوسته -->
    <?php if (!empty($showcase_slides)) : ?>
        <section class="cw-showcase" aria-label="<?php echo esc_attr($is_english ? 'Clinic gallery' : 'گالری تصاویر درمانگاه'); ?>">
            <div class="cw-showcase-container">
                <?php if ($showcase_heading['eyebrow'] || $showcase_heading['title'] || $showcase_heading['description']) : ?>
                    <header class="cw-showcase-heading" dir="<?php echo $is_english ? 'ltr' : 'rtl'; ?>">
                        <?php if ($showcase_heading['eyebrow']) : ?><span class="cw-showcase-eyebrow"><?php echo esc_html($showcase_heading['eyebrow']); ?></span><?php endif; ?>
                        <?php if ($showcase_heading['title']) : ?><h2><?php echo esc_html($showcase_heading['title']); ?></h2><?php endif; ?>
                        <?php if ($showcase_heading['description']) : ?><p><?php echo esc_html($showcase_heading['description']); ?></p><?php endif; ?>
                    </header>
                <?php endif; ?>
            <div class="cw-showcase-stage" data-cw-showcase-slider tabindex="0">
                <div class="cw-showcase-track">
                    <?php foreach ($showcase_slides as $index => $slide) : ?>
                        <button
                            type="button"
                            class="cw-showcase-slide"
                            data-showcase-index="<?php echo esc_attr($index); ?>"
                            aria-label="<?php echo esc_attr(($slide['title'] ?: ($is_english ? 'Slide ' : 'اسلاید ')) . ' ' . ($index + 1)); ?>">
                            <span class="cw-showcase-caption" dir="<?php echo $is_english ? 'ltr' : 'rtl'; ?>">
                                <?php if ($slide['region']) : ?><span class="cw-showcase-caption-region"><?php echo esc_html($slide['region']); ?></span><?php endif; ?>
                                <?php if ($slide['title']) : ?><span class="cw-showcase-caption-title"><?php echo esc_html($slide['title']); ?></span><?php endif; ?>
                                <?php if ($slide['description']) : ?><span class="cw-showcase-caption-description"><?php echo esc_html($slide['description']); ?></span><?php endif; ?>
                            </span>
                            <img
                                src="<?php echo esc_url($slide['url']); ?>"
                                alt="<?php echo esc_attr($slide['alt'] ?: $slide['title']); ?>"
                                loading="<?php echo $index < 2 ? 'eager' : 'lazy'; ?>">
                            <?php if (false) : ?>
                                <span class="cw-showcase-caption" dir="<?php echo $is_english ? 'ltr' : 'rtl'; ?>">
                                    <?php if ($slide['title']) : ?>
                                        <span class="cw-showcase-caption-title"><?php echo esc_html($slide['title']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($slide['description']) : ?>
                                        <span class="cw-showcase-caption-description"><?php echo esc_html($slide['description']); ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="cw-showcase-controls" aria-label="<?php echo esc_attr($is_english ? 'Slider navigation' : 'پیمایش اسلایدر'); ?>">
                    <button type="button" class="cw-showcase-arrow cw-showcase-prev" data-showcase-prev aria-label="<?php echo esc_attr($is_english ? 'Previous slide' : 'اسلاید قبلی'); ?>">&#8592;</button>
                    <button type="button" class="cw-showcase-arrow cw-showcase-next" data-showcase-next aria-label="<?php echo esc_attr($is_english ? 'Next slide' : 'اسلاید بعدی'); ?>">&#8594;</button>
                </div>

                <div class="cw-showcase-pagination" aria-live="polite">
                    <span class="cw-showcase-pagination-current">01</span>
                    <span class="cw-showcase-pagination-separator">/</span>
                    <span class="cw-showcase-pagination-total"><?php echo esc_html(str_pad((string) count($showcase_slides), 2, '0', STR_PAD_LEFT)); ?></span>
                </div>
            </div>
            </div>
        </section>
    <?php endif; ?>

    <?php wp_reset_postdata(); ?>

</main>

<?php get_footer(); ?>