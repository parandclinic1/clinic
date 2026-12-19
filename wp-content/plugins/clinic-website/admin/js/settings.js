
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

    $(document).on('click', '.cws-remove-image', function (e) {

        e.preventDefault();

        const target = $(this).data('target');

        $('#' + target).val('');

        $('#' + target + '_preview').html(
            $('<span>').text('هنوز تصویری انتخاب نشده است')
        );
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


    // مدیریت تصاویر اسلایدر نمایشی صفحه اصلی
    $(document).on('click', '.cws-showcase-add-row', function () {
        const list = $('.cws-showcase-image-list');
        const id = 'clinic_showcase_image_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        const row = $('<div class="cws-showcase-image-row"></div>');
        const field = $('<input type="hidden" class="cws-showcase-image-id">')
            .attr('id', id)
            .attr('name', 'clinic_website_showcase_images[0]')
            .val('');
        const preview = $('<div class="cws-image-preview"></div>')
            .attr('id', id + '_preview')
            .append($('<span>').text('هنوز تصویری انتخاب نشده است'));
        const actions = $('<div class="cws-showcase-image-actions"></div>');
        actions.append($('<button type="button" class="button button-primary cws-select-image">انتخاب تصویر</button>').attr('data-target', id));
        actions.append($('<button type="button" class="button cws-showcase-move-up">انتقال به بالا</button>'));
        actions.append($('<button type="button" class="button cws-showcase-move-down">انتقال به پایین</button>'));
        actions.append($('<button type="button" class="button cws-showcase-remove-row">حذف اسلاید</button>'));
        row.append(field, preview, actions);
        list.append(row);
    });

    $(document).on('click', '.cws-showcase-remove-row', function () {
        $(this).closest('.cws-showcase-image-row').remove();
    });

    $(document).on('click', '.cws-showcase-move-up', function () {
        const row = $(this).closest('.cws-showcase-image-row');
        row.prev('.cws-showcase-image-row').before(row);
    });

    $(document).on('click', '.cws-showcase-move-down', function () {
        const row = $(this).closest('.cws-showcase-image-row');
        row.next('.cws-showcase-image-row').after(row);
    });

    // Reindexar los campos antes de enviar el formulario para conservar el orden exacto.
    $('.cws-showcase-admin form').on('submit', function () {
        $(this).find('.cws-showcase-image-row').each(function (index) {
            $(this).find('.cws-showcase-image-id')
                .attr('name', 'clinic_website_showcase_images[' + index + ']');
        });
    });

    // باز و بسته کردن فرم ویرایش هر اسلاید (فقط یک اسلاید هم‌زمان باز باشد)
    $(document).on('click', '.cws-slide-toggle', function () {
        const button = $(this);
        const editor = $('#' + button.attr('aria-controls'));
        const shouldOpen = button.attr('aria-expanded') !== 'true';

        $('.cws-slide-toggle').not(button).attr('aria-expanded', 'false')
            .find('.cws-slide-toggle-action').html('ویرایش <span aria-hidden="true">⌄</span>');
        $('.cws-slide-editor').not(editor).prop('hidden', true);

        button.attr('aria-expanded', shouldOpen ? 'true' : 'false');
        editor.prop('hidden', !shouldOpen);
        button.find('.cws-slide-toggle-action').html(
            shouldOpen ? 'بستن ویرایش <span aria-hidden="true">⌃</span>' : 'ویرایش <span aria-hidden="true">⌄</span>'
        );
    });

});