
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

        $address = $is_english
            ? ( $settings['footer_address_en'] ?? '' )
            : ( $settings['footer_address_fa'] ?? 'پرند، فاز ۵، روبروی شهرک آفتاب' );

        $phone = $settings['footer_phone'] ?? '02191693053';
        $website = $settings['footer_website'] ?? 'clinic20ramezan.ir';

        $copyright = $is_english
            ? ( $settings['footer_copyright_en'] ?? '' )
            : ( $settings['footer_copyright_fa'] ?? '' );

        // لوگوی فوتر
        $logo_id = absint( $settings['footer_logo'] ?? 0 );

        // لینک تلفن
        $phone_link = preg_replace( '/[^0-9+]/', '', $phone );

        // آدرس وب‌سایت
        if ( ! empty( $website ) && ! preg_match( '#^https?://#i', $website ) ) {
            $website = 'https://' . $website;
        }

        // شبکه‌های اجتماعی همراه با لوگو
        $socials = [
            'eitaa' => [
                'label'   => 'ایتا',
                'url'     => $settings['footer_eitaa'] ?? '',
                'logo_id' => absint( $settings['footer_eitaa_logo'] ?? 0 ),
            ],
            'rubika' => [
                'label'   => 'روبیکا',
                'url'     => $settings['footer_rubika'] ?? '',
                'logo_id' => absint( $settings['footer_rubika_logo'] ?? 0 ),
            ],
            'bale' => [
                'label'   => 'بله',
                'url'     => $settings['footer_bale'] ?? '',
                'logo_id' => absint( $settings['footer_bale_logo'] ?? 0 ),
            ],
        ];

        // لینک‌های سریع
        $links_key = $is_english ? 'footer_links_en' : 'footer_links_fa';
        $page_ids = $settings[ $links_key ] ?? [];

        if ( ! is_array( $page_ids ) ) {
            $page_ids = [];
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

                    <!-- اطلاعات تماس -->
                    <div class="cw-footer-contact">

                        <h3 class="cw-footer-heading">
                            <?php echo $is_english ? 'Contact Us' : 'اطلاعات تماس'; ?>
                        </h3>

                        <?php if ( $phone ) : ?>
                            <div class="cw-footer-info">
                                <span class="cw-footer-info-label">
                                    <?php echo $is_english ? 'Phone:' : 'تلفن:'; ?>
                                </span>

                                <a href="<?php echo esc_attr( 'tel:' . $phone_link ); ?>">
                                    <?php echo esc_html( $phone ); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ( $address ) : ?>
                            <div class="cw-footer-info">
                                <span class="cw-footer-info-label">
                                    <?php echo $is_english ? 'Address:' : 'آدرس:'; ?>
                                </span>

                                <span><?php echo esc_html( $address ); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ( $website ) : ?>
                            <div class="cw-footer-info">
                                <span class="cw-footer-info-label">
                                    <?php echo $is_english ? 'Website:' : 'وب‌سایت:'; ?>
                                </span>

                                <a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo esc_html( preg_replace( '#^https?://#i', '', $website ) ); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                    </div>

                    <!-- لینک‌های سریع -->
                    <?php if ( ! empty( $page_ids ) ) : ?>
                        <div class="cw-footer-links">

                            <h3 class="cw-footer-heading">
                                <?php echo $is_english ? 'Quick Links' : 'دسترسی سریع'; ?>
                            </h3>

                            <ul>
                                <?php foreach ( $page_ids as $page_id ) :

                                    $page_id = absint( $page_id );

                                    if ( ! $page_id || get_post_status( $page_id ) !== 'publish' ) {
                                        continue;
                                    }
                                    ?>

                                    <li>
                                        <a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>">
                                            <?php echo esc_html( get_the_title( $page_id ) ); ?>
                                        </a>
                                    </li>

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
