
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

});


