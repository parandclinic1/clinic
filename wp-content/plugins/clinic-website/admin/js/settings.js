
jQuery(function ($) {

    $(document).on('click', '.cws-select-image', function (e) {

        e.preventDefault();

        const target = $(this).data('target');

        const frame = wp.media({
            title: 'انتخاب تصویر',
            button: {
                text: 'استفاده از این تصویر'
            },
            multiple: false,
            library: {
                type: 'image'
            }
        });

        frame.on('select', function () {

            const attachment = frame.state()
                .get('selection')
                .first()
                .toJSON();

            const imageUrl = attachment.url;

            $('#' + target).val(attachment.id);

            $('#' + target + '_preview').html(
                $('<img>', {
                    src: imageUrl,
                    alt: 'لوگوی انتخاب شده'
                })
            );
        });

        frame.open();
    });

    // انتخاب ویدئوی بنر اصلی از کتابخانه رسانه وردپرس
    $(document).on('click', '.cws-select-video', function (e) {
        e.preventDefault();
        const target = $(this).data('target');
        const frame = wp.media({
            title: 'انتخاب ویدئوی بنر',
            button: { text: 'استفاده از این ویدئو' },
            multiple: false,
            library: { type: 'video' }
        });
        frame.on('select', function () {
            const attachment = frame.state().get('selection').first().toJSON();
            if (!attachment.mime || attachment.mime.indexOf('video/') !== 0) {
                window.alert('لطفاً یک فایل ویدئویی معتبر انتخاب کنید.');
                return;
            }
            const previousVideoId = $('#' + target).val();
            const preview = $('<video>', {
                controls: true,
                muted: true,
                playsinline: true,
                preload: 'metadata',
                css: { maxWidth: '100%', height: 'auto' }
            });

            preview.on('loadedmetadata', function () {
                const duration = this.duration;
                if (!Number.isFinite(duration) || duration < 60 || duration > 300) {
                    $('#' + target).val(previousVideoId);
                    if (!previousVideoId) {
                        $('#' + target + '_preview').empty().append(
                            $('<span>').text('مدت ویدئو باید بین ۱ تا ۵ دقیقه باشد. لطفاً فایل دیگری انتخاب کنید.')
                        );
                    }
                    window.alert('مدت ویدئوی انتخابی باید حداقل ۱ دقیقه و حداکثر ۵ دقیقه باشد.');
                    return;
                }

                $('#' + target).val(attachment.id);
                $('#' + target + '_preview').empty().append(preview);
            });

            preview.on('error', function () {
                $('#' + target).val(previousVideoId);
                window.alert('مدت ویدئو قابل تشخیص نیست. لطفاً فایل ویدئویی دیگری انتخاب کنید.');
            });

            preview.attr('src', attachment.url);
        });
        frame.open();
    });

    $(document).on('click', '.cws-remove-video', function (e) {
        e.preventDefault();
        const target = $(this).data('target');
        $('#' + target).val('');
        $('#' + target + '_preview').empty().append(
            $('<span>').text('هنوز ویدئویی انتخاب نشده است')
        );
    });

    $(document).on('click', '.cws-remove-image', function (e) {

        e.preventDefault();

        const target = $(this).data('target');

        $('#' + target).val('');

        $('#' + target + '_preview').html(
            $('<span>').text('هنوز تصویری انتخاب نشده است')
        );
    });

    // باز و بسته کردن فرم ویرایش هر اسلاید صفحه اصلی
    $(document).on('click', '.cws-slide-toggle', function (e) {
        e.preventDefault();
        const button = $(this);
        const editorId = button.attr('aria-controls');
        const editor = $('#' + editorId);
        if (!editor.length) return;

        const isExpanded = button.attr('aria-expanded') === 'true';
        button.attr('aria-expanded', isExpanded ? 'false' : 'true');
        editor.prop('hidden', isExpanded);
        button.find('.cws-slide-toggle-action').html(
            isExpanded ? 'ویرایش <span aria-hidden="true">⌄</span>' : 'بستن <span aria-hidden="true">⌃</span>'
        );
    });

    // افزودن و حذف شبکه‌های اجتماعی دلخواه
    $(document).on('click', '.cws-add-social', function (e) {
        e.preventDefault();
        const index = 'new_' + Date.now();
        const imageId = 'clinic_social_logo_' + index;
        const row = $('<div class="cws-social-setting-card"></div>');
        row.append(
            $('<label>').text('نام شبکه اجتماعی').append(
                $('<input type="text" class="regular-text">')
                    .attr('name', 'clinic_website_settings[footer_socials][' + index + '][label]')
                    .attr('placeholder', 'مثلاً اینستاگرام')
            )
        );
        row.append(
            $('<label>').text('لینک صفحه').append(
                $('<input type="url" class="regular-text" dir="ltr">')
                    .attr('name', 'clinic_website_settings[footer_socials][' + index + '][url]')
                    .attr('placeholder', 'https://...')
            )
        );
        row.append(
            $('<input type="hidden">')
                .attr('id', imageId)
                .attr('name', 'clinic_website_settings[footer_socials][' + index + '][logo_id]')
                .val('0')
        );
        row.append(
            $('<div class="cws-image-preview"></div>')
                .attr('id', imageId + '_preview')
                .append($('<span>').text('بدون لوگو'))
        );
        row.append(
            $('<button type="button" class="button button-primary cws-select-image">انتخاب لوگو</button>')
                .attr('data-target', imageId)
        );
        row.append(
            $('<button type="button" class="button cws-remove-image">حذف لوگو</button>')
                .attr('data-target', imageId)
        );
        row.append($('<button type="button" class="button cws-remove-social">حذف شبکه</button>'));
        $('#cws-social-settings-list').append(row);
    });

    $(document).on('click', '.cws-remove-social', function (e) {
        e.preventDefault();
        $(this).closest('.cws-social-setting-card').remove();
    });

    // مدیریت ردیف‌های لینک سریع فارسی و انگلیسی
    $(document).on('click', '.cws-add-footer-link', function () {
        const editor = $(this).closest('.cws-footer-links-editor');
        const rows = editor.find('.cws-footer-link-rows');
        const language = editor.data('language');
        const index = rows.find('.cws-footer-link-row').length
            ? Math.max.apply(null, rows.find('.cws-footer-link-row').map(function () {
                const match = ($(this).find('input').first().attr('name') || '').match(/\\[(\\d+)\\]/);
                return match ? parseInt(match[1], 10) : -1;
            }).get()) + 1
            : 0;
        const isEnglish = language === 'en';
        const titlePlaceholder = isEnglish ? 'English title' : 'عنوان فارسی';
        const urlPlaceholder = isEnglish ? 'https://clinic20ramezan.ir/en/...' : 'https://clinic20ramezan.ir/...';
        const removeLabel = isEnglish ? 'Remove' : 'حذف';
        const prefix = 'clinic_website_settings[footer_links_' + language + '][' + index + ']';
        const row = $('<div class="cws-footer-link-row"></div>');
        row.append($('<input type="text">').attr('name', prefix + '[label]').attr('placeholder', titlePlaceholder).attr('dir', isEnglish ? 'ltr' : 'rtl'));
        row.append($('<input type="url" dir="ltr">').attr('name', prefix + '[url]').attr('placeholder', urlPlaceholder));
        row.append($('<button type="button" class="button cws-remove-footer-link"></button>').text(removeLabel));
        rows.append(row);
    });

    $(document).on('click', '.cws-remove-footer-link', function () {
        $(this).closest('.cws-footer-link-row').remove();
    });


    // مدیریت اسلایدهای گالری صفحه اصلی
    function updateShowcaseRowNumbers() {
        $('.cws-showcase-image-row').each(function (index) {
            $(this).find('.cws-showcase-row-number').text('اسلاید ' + (index + 1));
        });
    }

    $(document).on('click', '.cws-showcase-add-row', function () {
        const list = $('.cws-showcase-image-list');
        const id = 'clinic_showcase_image_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        const row = $('<div class="cws-showcase-image-row"></div>');
        const heading = $('<div class="cws-showcase-row-heading"></div>');
        heading.append($('<strong class="cws-showcase-row-number"></strong>').text('اسلاید جدید'));
        const actions = $('<div class="cws-showcase-image-actions"></div>');
        actions.append($('<button type="button" class="button button-primary cws-select-image">انتخاب تصویر</button>').attr('data-target', id));
        actions.append($('<button type="button" class="button cws-showcase-move-up">انتقال به بالا</button>'));
        actions.append($('<button type="button" class="button cws-showcase-move-down">انتقال به پایین</button>'));
        actions.append($('<button type="button" class="button cws-showcase-remove-row">حذف اسلاید</button>'));
        heading.append(actions);

        const preview = $('<div class="cws-image-preview"></div>')
            .attr('id', id + '_preview')
            .append($('<span>').text('هنوز تصویری انتخاب نشده است'));

        const fields = $('<div class="cws-showcase-fields"></div>');
        const fa = $('<div class="cws-showcase-language-fields"></div>');
        fa.append($('<h3>').text('محتوای فارسی'));
        const en = $('<div class="cws-showcase-language-fields" dir="ltr"></div>');
        en.append($('<h3>').text('English content'));

        function addField(container, label, name, field, placeholder, multiline) {
            const wrapper = $('<label></label>').text(label);
            let input;
            if (multiline) {
                input = $('<textarea rows="3" class="large-text"></textarea>');
            } else {
                input = $('<input type="text" class="regular-text">');
            }
            input.attr('data-field', field).attr('placeholder', placeholder);
            wrapper.append(input);
            container.append(wrapper);
        }

        addField(fa, 'موقعیت / برچسب بالای عنوان', 'region_fa', 'region_fa', 'مثلاً پرند، فاز ۵', false);
        addField(fa, 'عنوان اسلاید', 'title_fa', 'title_fa', 'مثلاً بخش تصویربرداری', false);
        addField(fa, 'توضیحات', 'description_fa', 'description_fa', 'توضیح کوتاه درباره این تصویر', true);
        addField(en, 'Location / eyebrow', 'region_en', 'region_en', 'e.g. Parand, Phase 5', false);
        addField(en, 'Slide title', 'title_en', 'title_en', 'e.g. Imaging Department', false);
        addField(en, 'Description', 'description_en', 'description_en', 'A short description of this image', true);
        fields.append(fa, en);

        const imageField = $('<input type="hidden" class="cws-showcase-image-id">')
            .attr('id', id).val('');
        row.append(heading, imageField, preview, fields);
        list.append(row);
        updateShowcaseRowNumbers();
    });

    $(document).on('click', '.cws-showcase-remove-row', function () {
        $(this).closest('.cws-showcase-image-row').remove();
        updateShowcaseRowNumbers();
    });

    $(document).on('click', '.cws-showcase-move-up', function () {
        const row = $(this).closest('.cws-showcase-image-row');
        row.prev('.cws-showcase-image-row').before(row);
        updateShowcaseRowNumbers();
    });

    $(document).on('click', '.cws-showcase-move-down', function () {
        const row = $(this).closest('.cws-showcase-image-row');
        row.next('.cws-showcase-image-row').after(row);
        updateShowcaseRowNumbers();
    });

    $('.cws-showcase-admin form').on('submit', function () {
        $(this).find('.cws-showcase-image-row').each(function (index) {
            const prefix = 'clinic_website_showcase_images[' + index + ']';
            $(this).find('.cws-showcase-image-id').attr('name', prefix + '[image]');
            $(this).find('[data-field]').each(function () {
                $(this).attr('name', prefix + '[' + $(this).attr('data-field') + ']');
            });
        });
    });

});
