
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

    <?php $doctor_specialty_terms = get_terms(['taxonomy' => 'doctor_specialty', 'hide_empty' => true]); ?>
    <section class="cw-doctors-archive-content">
        <div class="cw-doctors-archive-inner">

            <div class="cw-archive-filters">
                <label class="cw-archive-search-label"><span><?php echo esc_html($lang === 'en' ? 'Search doctors' : 'جست‌وجوی پزشک'); ?></span><input type="search" class="cw-archive-search" data-filter-search="doctor" placeholder="<?php echo esc_attr($lang === 'en' ? 'Doctor name or specialty...' : 'نام پزشک یا تخصص را وارد کنید...'); ?>" autocomplete="off"></label>
                <label class="cw-archive-select-label"><span><?php echo esc_html($lang === 'en' ? 'Specialty' : 'تخصص'); ?></span><select class="cw-archive-select" data-filter-category="doctor"><option value=""><?php echo esc_html($lang === 'en' ? 'All specialties' : 'همه تخصص‌ها'); ?></option><?php if (!is_wp_error($doctor_specialty_terms) && !empty($doctor_specialty_terms)) : foreach ($doctor_specialty_terms as $term) : ?><option value="<?php echo esc_attr($term->term_id); ?>"><?php echo esc_html(function_exists('clinic_website_get_specialty_name') ? clinic_website_get_specialty_name($term, $lang) : $term->name); ?></option><?php endforeach; endif; ?></select></label>
                <button type="button" class="cw-archive-reset" data-filter-reset="doctor"><?php echo esc_html($lang === 'en' ? 'Clear filters' : 'پاک کردن فیلترها'); ?></button><span class="cw-archive-count" data-filter-count="doctor" aria-live="polite"></span>
            </div>
            <?php if ($doctors_query->have_posts()) : ?>
                <div class="cw-doctors-grid" data-filter-grid="doctor">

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

                        <?php $doctor_specialty_search_names = [];
                        if ($specialties && !is_wp_error($specialties)) {
                            foreach ($specialties as $specialty_item) {
                                $doctor_specialty_search_names[] = function_exists('clinic_website_get_specialty_name')
                                    ? clinic_website_get_specialty_name($specialty_item, $lang)
                                    : $specialty_item->name;
                            }
                        }
                        $doctor_search_text = $doctor_name . ' ' . implode(' ', $doctor_specialty_search_names); $doctor_specialty_ids = ($specialties && !is_wp_error($specialties)) ? wp_list_pluck($specialties, 'term_id') : []; ?>
                        <article class="cw-doctor-card" data-filter-item data-search-text="<?php echo esc_attr($doctor_search_text); ?>" data-category-ids="<?php echo esc_attr(implode(',', array_map('absint', $doctor_specialty_ids))); ?>">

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
<script>
document.addEventListener('DOMContentLoaded', function () {
 const root=document.querySelector('.cw-doctors-archive'); if(!root)return;
 const search=root.querySelector('[data-filter-search="doctor"]'), select=root.querySelector('[data-filter-category="doctor"]'), reset=root.querySelector('[data-filter-reset="doctor"]'), count=root.querySelector('[data-filter-count="doctor"]'), grid=root.querySelector('[data-filter-grid="doctor"]');
 const cards=Array.from(grid.querySelectorAll('[data-filter-item]'));
 const emptyText=<?php echo wp_json_encode($lang === 'en' ? 'No doctors match your filters.' : 'پزشکی با این مشخصات پیدا نشد.'); ?>;
 function apply(){const term=(search.value||'').trim().toLocaleLowerCase(), category=select.value;let visible=0;cards.forEach(card=>{const text=(card.dataset.searchText||'').toLocaleLowerCase(), ids=(card.dataset.categoryIds||'').split(',');const ok=(!term||text.includes(term))&&(!category||ids.includes(category));card.hidden=!ok;if(ok)visible++;});count.textContent=visible+' / '+cards.length;let empty=root.querySelector('.cw-filter-empty');if(!visible&&cards.length){if(!empty){empty=document.createElement('p');empty.className='cw-filter-empty';grid.after(empty);}empty.textContent=emptyText;}else if(empty)empty.remove();}
 search.addEventListener('input',apply);select.addEventListener('change',apply);reset.addEventListener('click',()=>{search.value='';select.value='';apply();});apply();
});
</script>

<?php
wp_reset_postdata();
get_footer();
?>
