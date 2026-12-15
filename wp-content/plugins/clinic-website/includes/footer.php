
<?php
/**
 * Clinic Website - Custom Footer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'clinic_website_render_footer' ) ) {

    function clinic_website_render_footer() {

        $settings = get_option( 'clinic_website_settings', [] );

        $is_english = function_exists( 'clinic_website_is_english' )
            ? clinic_website_is_english()
            : false;

        // اطلاعات عمومی
        $title = $is_english
            ? ( $settings['footer_title_en'] ?? 'Shahid Soleimani Clinic' )
            : ( $settings['footer_title_fa'] ?? 'درمانگاه شهید سلیمانی' );

        $description = $is_english
            ? ( $settings['footer_description_en'] ?? '' )
            : ( $settings['footer_description_fa'] ?? '' );


        // ساعات فعالیت ثبت‌شده در افزونه مدیریت درمانگاه
        $clinic_hours = get_option('clinic_core_clinic_hours', []);
        $clinic_hours_days = function_exists('clinic_core_hours_days')
            ? clinic_core_hours_days()
            : [
                'saturday' => 'شنبه', 'sunday' => 'یکشنبه', 'monday' => 'دوشنبه',
                'tuesday' => 'سه‌شنبه', 'wednesday' => 'چهارشنبه',
                'thursday' => 'پنجشنبه', 'friday' => 'جمعه',
            ];
        $has_clinic_hours = is_array($clinic_hours) && !empty($clinic_hours);
        $english_day_names = [
            'saturday' => 'Saturday', 'sunday' => 'Sunday', 'monday' => 'Monday',
            'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday',
            'thursday' => 'Thursday', 'friday' => 'Friday',
        ];

        $copyright = $is_english
            ? ( $settings['footer_copyright_en'] ?? '' )
            : ( $settings['footer_copyright_fa'] ?? '' );

        // لوگوی فوتر
        $logo_id = absint( $settings['footer_logo'] ?? 0 );


        // شبکه‌های اجتماعی از منبع مشترک تنظیمات عمومی سایت
        $socials = function_exists( 'clinic_website_get_social_links' )
            ? clinic_website_get_social_links()
            : [];

        // لینک‌های سریع مستقل برای هر زبان
        $links_key = $is_english ? 'footer_links_en' : 'footer_links_fa';
        $quick_links = $settings[$links_key] ?? [];
        if (!is_array($quick_links)) {
            $quick_links = [];
        }

        $direction = $is_english ? 'ltr' : 'rtl';
        ?>

        <footer class="cw-footer" dir="<?php echo esc_attr( $direction ); ?>">

            <div class="cw-footer-container">

                <div class="cw-footer-main">

                    <!-- معرفی درمانگاه -->
                    <div class="cw-footer-about">

                        <?php if ( $logo_id ) : ?>
                            <div class="cw-footer-logo">
                                <?php
                                echo wp_get_attachment_image(
                                    $logo_id,
                                    'medium',
                                    false,
                                    [
                                        'alt' => esc_attr( $title ),
                                    ]
                                );
                                ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( $title ) : ?>
                            <h3 class="cw-footer-title">
                                <?php echo esc_html( $title ); ?>
                            </h3>
                        <?php endif; ?>

                        <?php if ( $description ) : ?>
                            <p class="cw-footer-description">
                                <?php echo nl2br( esc_html( $description ) ); ?>
                            </p>
                        <?php endif; ?>

                    </div>

                    <!-- لینک‌های سریع -->
                    <?php if ( ! empty( $quick_links ) ) : ?>
                        <div class="cw-footer-links">
                            <h3 class="cw-footer-heading">
                                <?php echo $is_english ? 'Quick Links' : 'دسترسی سریع'; ?>
                            </h3>
                            <ul>
                                <?php foreach ( $quick_links as $quick_link ) :
                                    $link_label = sanitize_text_field($quick_link['label'] ?? '');
                                    $link_url = esc_url($quick_link['url'] ?? '');
                                    if (!$link_label || !$link_url) {
                                        continue;
                                    }
                                    ?>
                                    <li><a href="<?php echo $link_url; ?>"><?php echo esc_html($link_label); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- شبکه‌های اجتماعی -->
                    <div class="cw-footer-social">

                        <h3 class="cw-footer-heading">
                            <?php echo $is_english ? 'Follow Us' : 'ما را دنبال کنید'; ?>
                        </h3>

                        <div class="cw-footer-social-list">

                            <?php foreach ( $socials as $social ) :

                                if ( empty( $social['url'] ) ) {
                                    continue;
                                }
                                ?>

                                <a
                                    class="cw-footer-social-item"
                                    href="<?php echo esc_url( $social['url'] ); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="<?php echo esc_attr( $social['label'] ); ?>"
                                >

                                    <?php if ( ! empty( $social['logo_id'] ) ) : ?>

                                        <?php
                                        echo wp_get_attachment_image(
                                            $social['logo_id'],
                                            'thumbnail',
                                            false,
                                            [
                                                'class' => 'cw-footer-social-logo',
                                                'alt'   => esc_attr( $social['label'] ),
                                            ]
                                        );
                                        ?>

                                    <?php endif; ?>

                                    <span>
                                        <?php echo esc_html( $social['label'] ); ?>
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </div>

                                    <!-- ساعات فعالیت درمانگاه -->
                    <?php if ( $has_clinic_hours ) : ?>
                        <div class="cw-footer-hours">
                            <h3 class="cw-footer-heading">
                                <?php echo $is_english ? 'Working Hours' : 'ساعات فعالیت'; ?>
                            </h3>
                            <ul class="cw-footer-hours-list">
                                <?php foreach ( $clinic_hours_days as $day_key => $day_label ) :
                                    $day_data = $clinic_hours[$day_key] ?? [];
                                    $is_closed = !empty($day_data['closed']);
                                    $intervals = isset($day_data['intervals']) && is_array($day_data['intervals'])
                                        ? $day_data['intervals']
                                        : [];
                                    $valid_intervals = [];
                                    foreach ($intervals as $interval) {
                                        if (!empty($interval['start']) && !empty($interval['end'])) {
                                            $valid_intervals[] = $interval['start'] . ' – ' . $interval['end'];
                                        }
                                    }
                                    $display_day = $is_english
                                        ? ($english_day_names[$day_key] ?? $day_label)
                                        : $day_label;
                                    ?>
                                    <li>
                                        <span class="cw-footer-hours-day"><?php echo esc_html($display_day); ?></span>
                                        <span class="cw-footer-hours-time">
                                            <?php
                                            if ($is_closed) {
                                                echo esc_html($is_english ? 'Closed' : 'تعطیل');
                                            } elseif (!empty($valid_intervals)) {
                                                echo esc_html(implode($is_english ? ', ' : '، ', $valid_intervals));
                                            } else {
                                                echo esc_html($is_english ? 'Not set' : 'ثبت نشده');
                                            }
                                            ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>


                <!-- کپی‌رایت -->
                <div class="cw-footer-bottom">
                    <p>
                        <?php
                        echo esc_html(
                            $copyright ?: (
                                $is_english
                                    ? 'All rights reserved.'
                                    : 'تمامی حقوق این وب‌سایت محفوظ است.'
                            )
                        );
                        ?>
                    </p>
                </div>

            </div>

        </footer>

        <?php
    }
}
