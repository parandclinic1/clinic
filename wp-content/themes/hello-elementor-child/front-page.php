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
    // اسلایدر نمایشی تصاویر، مستقل از اسلایدر بنر اصلی
    $showcase_image_ids = get_option('clinic_website_showcase_images', []);
    $showcase_images = [];

    if (is_array($showcase_image_ids)) {
        foreach ($showcase_image_ids as $attachment_id) {
            $attachment_id = absint($attachment_id);
            if ($attachment_id && wp_attachment_is_image($attachment_id)) {
                $image_url = wp_get_attachment_image_url($attachment_id, 'large');
                if ($image_url) {
                    $showcase_images[] = [
                        'id' => $attachment_id,
                        'url' => $image_url,
                        'alt' => get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
                    ];
                }
            }
        }
    }
    ?>

    <?php if (!empty($showcase_images)) : ?>
        <section class="cw-showcase" aria-label="<?php echo esc_attr($is_english ? 'Clinic image showcase' : 'گالری تصاویر درمانگاه'); ?>">
            <div class="cw-showcase-stage" data-cw-showcase-slider>
                <div class="cw-showcase-track">
                    <?php foreach ($showcase_images as $index => $image) : ?>
                        <button
                            type="button"
                            class="cw-showcase-slide<?php echo $index === 0 ? ' is-active' : ''; ?>"
                            data-showcase-index="<?php echo esc_attr($index); ?>"
                            aria-label="<?php echo esc_attr(($is_english ? 'Show image ' : 'نمایش تصویر شماره ') . ($index + 1)); ?>"
                            aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                            <img
                                src="<?php echo esc_url($image['url']); ?>"
                                alt="<?php echo esc_attr($image['alt']); ?>"
                                loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="cw-showcase-phone-frame" aria-hidden="true">
                    <span class="cw-showcase-phone-island"></span>
                </div>

                <?php if (count($showcase_images) > 1) : ?>
                    <div class="cw-showcase-dots" aria-label="<?php echo esc_attr($is_english ? 'Choose image' : 'انتخاب تصویر'); ?>">
                        <?php foreach ($showcase_images as $index => $image) : ?>
                            <button
                                type="button"
                                class="cw-showcase-dot<?php echo $index === 0 ? ' is-active' : ''; ?>"
                                data-showcase-dot="<?php echo esc_attr($index); ?>"
                                aria-label="<?php echo esc_attr(($is_english ? 'Image ' : 'تصویر ') . ($index + 1)); ?>"
                                aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php wp_reset_postdata(); ?>

</main>

<?php get_footer(); ?>