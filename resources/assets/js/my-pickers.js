/**
 * مودیان‌یار پلاس — راه‌انداز تاریخ‌گیر شمسی (persian-datepicker)
 * =============================================================================
 *  همهٔ ورودی‌های تاریخ پکیج با <input data-pdp> علامت‌گذاری می‌شوند:
 *
 *    <input type="text" name="j_from" data-pdp dir="ltr"
 *           class="my-input my-input--sm my-mono" placeholder="۱۴۰۴/۰۱/۰۱">
 *
 *  • گزینه‌ها با data-attribute:
 *      data-pdp-format  — قالب نمایش (پیش‌فرض 'YYYY/MM/DD')
 *      data-pdp-min     — کف تاریخ قابل انتخاب 'YYYY/MM/DD' شمسی
 *      data-pdp-max     — سقف تاریخ قابل انتخاب 'YYYY/MM/DD' شمسی
 *
 *  • مقدار ورودی همان تاریخ شمسی است و سرور آن را با JalaliDate::parseJalali
 *    می‌خواند — تبدیل شمسی↔میلادی فقط در سرور انجام می‌شود (یک منبع حقیقت).
 *
 *  • رویداد 'pdp-selected' روی input منتشر می‌شود تا صفحات در صورت نیاز واکنش
 *    نشان دهند (مثلاً ارسال خودکار فرم).
 *
 *  وابستگی‌ها (به همین ترتیب قبل از این فایل لود شوند):
 *    js/vendor/jquery.min.js → js/vendor/persian-date.min.js → js/vendor/persian-datepicker.min.js
 * =============================================================================
 */
(function ($) {
    'use strict';

    /** تبدیل تاریخ شمسیِ متن ورودی به [jy, jm, jd] — برای data-pdp-min/max */
    function parseJalaliText(text) {
        var norm = String(text || '')
            .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
            .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });

        var m = norm.match(/(\d{4})\/(\d{1,2})\/(\d{1,2})/);

        if (!m) {
            return null;
        }

        return [parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10)];
    }

    function init() {
        if (!$ || !$.fn || !$.fn.persianDatepicker) {
            if (window.console) {
                window.console.warn('[moadianyarplus] persian-datepicker لود نشده — ورودی‌های تاریخ به‌صورت متن ساده کار می‌کنند.');
            }

            return;
        }

        $('[data-pdp]').each(function () {
            var $input = $(this);

            if ($input.data('pdp-ready')) {
                return;
            }

            $input.data('pdp-ready', true);

            var options = {
                format: $input.data('pdp-format') || 'YYYY/MM/DD',
                autoClose: true,
                observer: true,
                calendarType: 'persian',
                initialValue: false,
                initialValueType: 'persian',
                persianDigit: true,
                navigator: {
                    enabled: true,
                    scroll: { enabled: true },
                    text: { btnNextText: '‹', btnPrevText: '›' }
                },
                dayPicker: { enabled: true },
                monthPicker: { enabled: true },
                yearPicker: { enabled: true },
                onSelect: function () {
                    $input.trigger('pdp-selected');
                }
            };

            var min = parseJalaliText($input.data('pdp-min'));

            if (min) {
                options.minDate = min;
            }

            var max = parseJalaliText($input.data('pdp-max'));

            if (max) {
                options.maxDate = max;
            }

            $input.persianDatepicker(options);
        });
    }

    $(init);

    // راه‌اندازی مجدد برای محتوای دیرهنگام (الگوهای تزریق‌شده)
    $(document).on('pdp:init', function () {
        init();
    });

    // پس از AJAX های پنل جدید هم تلاش می‌کنیم — data-pdp-ready از دوباره‌راه‌اندازی می‌پرهیزد
    $(window).on('load', function () {
        window.setTimeout(init, 350);
    });
})(window.jQuery);
