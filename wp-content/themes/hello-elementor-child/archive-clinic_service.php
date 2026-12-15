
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
$service_categories = get_terms(['taxonomy' => 'clinic_service_category', 'hide_empty' => true]);
$services_query = new WP_Query(['post_type' => 'clinic_service', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC']);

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

            <div class="cw-archive-filters">
                <label class="cw-archive-search-label"><span><?php echo esc_html($lang === 'en' ? 'Search services' : 'جست‌وجوی خدمت'); ?></span><input type="search" class="cw-archive-search" data-filter-search="service" placeholder="<?php echo esc_attr($lang === 'en' ? 'Service title...' : 'عنوان خدمت را وارد کنید...'); ?>" autocomplete="off"></label>
                <label class="cw-archive-select-label"><span><?php echo esc_html($lang === 'en' ? 'Category' : 'دسته‌بندی'); ?></span><select class="cw-archive-select" data-filter-category="service"><option value=""><?php echo esc_html($lang === 'en' ? 'All categories' : 'همه دسته‌بندی‌ها'); ?></option><?php if (!is_wp_error($service_categories) && !empty($service_categories)) : foreach ($service_categories as $term) : $label = $lang === 'en' ? get_term_meta($term->term_id, '_clinic_service_category_name_en', true) : ''; if (!$label) $label = $term->name; ?><option value="<?php echo esc_attr($term->term_id); ?>"><?php echo esc_html($label); ?></option><?php endforeach; endif; ?></select></label>
                <button type="button" class="cw-archive-reset" data-filter-reset="service"><?php echo esc_html($lang === 'en' ? 'Clear filters' : 'پاک کردن فیلترها'); ?></button><span class="cw-archive-count" data-filter-count="service" aria-live="polite"></span>
            </div>
            <?php if ($services_query->have_posts()) : ?>
                <div class="cw-services-grid" data-filter-grid="service">
                    <?php while ($services_query->have_posts()) : $services_query->the_post(); ?>

                        <?php $service_id=get_the_ID(); $service_terms=get_the_terms($service_id,'clinic_service_category'); $service_term_ids=($service_terms&&!is_wp_error($service_terms))?wp_list_pluck($service_terms,'term_id'):[]; $service_search_text=clinic_website_get_service_title($service_id,$lang).' '.clinic_website_get_service_excerpt($service_id,$lang); ?>
                        <article class="cw-service-card" data-filter-item data-search-text="<?php echo esc_attr($service_search_text); ?>" data-category-ids="<?php echo esc_attr(implode(',', array_map('absint', $service_term_ids))); ?>">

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
                                        <?php echo esc_html(clinic_website_get_service_title(get_the_ID(), $lang)); ?>
                                    </a>
                                </h2>

                                <div class="cw-service-card-excerpt">
                                    <?php
                                    echo esc_html(wp_trim_words(clinic_website_get_service_excerpt(get_the_ID(), $lang), 22));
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


            <?php else : ?>

                <div class="cw-services-empty">
                    <h2><?php echo esc_html($lang === 'en' ? 'No services found' : 'خدمتی یافت نشد'); ?></h2>
                    <p><?php echo esc_html($lang === 'en' ? 'Please check back later.' : 'در حال حاضر خدمتی برای نمایش وجود ندارد.'); ?></p>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
 const root=document.querySelector('.cw-services-archive'); if(!root)return;
 const search=root.querySelector('[data-filter-search="service"]'), select=root.querySelector('[data-filter-category="service"]'), reset=root.querySelector('[data-filter-reset="service"]'), count=root.querySelector('[data-filter-count="service"]'), grid=root.querySelector('[data-filter-grid="service"]');
 const cards=Array.from(grid.querySelectorAll('[data-filter-item]'));
 const emptyText=<?php echo wp_json_encode($lang === 'en' ? 'No services match your filters.' : 'خدمتی با این مشخصات پیدا نشد.'); ?>;
 function apply(){const term=(search.value||'').trim().toLocaleLowerCase(), category=select.value;let visible=0;cards.forEach(card=>{const text=(card.dataset.searchText||'').toLocaleLowerCase(), ids=(card.dataset.categoryIds||'').split(',');const ok=(!term||text.includes(term))&&(!category||ids.includes(category));card.hidden=!ok;if(ok)visible++;});count.textContent=visible+' / '+cards.length;let empty=root.querySelector('.cw-filter-empty');if(!visible&&cards.length){if(!empty){empty=document.createElement('p');empty.className='cw-filter-empty';grid.after(empty);}empty.textContent=emptyText;}else if(empty)empty.remove();}
 search.addEventListener('input',apply);select.addEventListener('change',apply);reset.addEventListener('click',()=>{search.value='';select.value='';apply();});apply();
});
</script>
<?php wp_reset_postdata(); get_footer(); ?>
