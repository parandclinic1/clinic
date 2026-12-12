
<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('clinic_website_get_current_language')
    ? clinic_website_get_current_language()
    : 'fa';

$is_rtl = ($lang !== 'en');

$page_title = ($lang === 'en') ? 'Our Services' : 'خدمات درمانگاه';
$page_description = ($lang === 'en')
    ? 'Explore the specialized medical services available at our clinic.'
    : 'با خدمات تخصصی و درمانی درمانگاه آشنا شوید.';

?>

<main class="cw-services-archive" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

    <section class="cw-services-archive-hero">
        <div class="cw-services-archive-inner">
            <span class="cw-services-archive-eyebrow">
                <?php echo esc_html($lang === 'en' ? 'CLINIC SERVICES' : 'درمانگاه ۲۰ رمضان'); ?>
            </span>

            <h1><?php echo esc_html($page_title); ?></h1>

            <p><?php echo esc_html($page_description); ?></p>
        </div>
    </section>

    <section class="cw-services-archive-content">
        <div class="cw-services-archive-inner">

            <?php if (have_posts()) : ?>

                <div class="cw-services-grid">

                    <?php while (have_posts()) : the_post(); ?>

                        <article class="cw-service-card">

                            <a class="cw-service-card-image"
                               href="<?php the_permalink(); ?>"
                               aria-label="<?php the_title_attribute(); ?>">

                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('large'); ?>
                                <?php else : ?>
                                    <div class="cw-service-no-image">
                                        <span>✚</span>
                                    </div>
                                <?php endif; ?>

                            </a>

                            <div class="cw-service-card-body">

                                <h2>
                                    <a href="<?php the_permalink(); ?>">
                                        <?php the_title(); ?>
                                    </a>
                                </h2>

                                <div class="cw-service-card-excerpt">
                                    <?php
                                    if (has_excerpt()) {
                                        the_excerpt();
                                    } else {
                                        echo esc_html(wp_trim_words(get_the_content(), 22));
                                    }
                                    ?>
                                </div>

                                <a class="cw-service-card-button"
                                   href="<?php the_permalink(); ?>">
                                    <?php echo esc_html($lang === 'en' ? 'View Details' : 'مشاهده جزئیات'); ?>
                                    <span aria-hidden="true">←</span>
                                </a>

                            </div>
                        </article>

                    <?php endwhile; ?>

                </div>

                <div class="cw-services-pagination">
                    <?php
                    the_posts_pagination([
                        'mid_size'  => 2,
                        'prev_text' => $lang === 'en' ? 'Previous' : 'قبلی',
                        'next_text' => $lang === 'en' ? 'Next' : 'بعدی',
                    ]);
                    ?>
                </div>

            <?php else : ?>

                <div class="cw-services-empty">
                    <h2><?php echo esc_html($lang === 'en' ? 'No services found' : 'خدمتی یافت نشد'); ?></h2>
                    <p><?php echo esc_html($lang === 'en' ? 'Please check back later.' : 'در حال حاضر خدمتی برای نمایش وجود ندارد.'); ?></p>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<?php get_footer(); ?>
