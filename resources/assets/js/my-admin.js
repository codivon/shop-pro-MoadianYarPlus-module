/* ==========================================================================
 * پکیج مودیان‌یار پلاس — لایهٔ AJAX مشترک ادمین (my-admin.js)
 * --------------------------------------------------------------------------
 * وظایف:
 *   ۱) همهٔ فرم‌های POST/PUT/DELETE داخل .my-scope با fetch و JSON ارسال
 *      می‌شوند (Accept: application/json + X-Requested-With) — بدون رفرش کامل.
 *   ۲) پاسخ‌های یکسان {ok, level, message, redirect} از میدل‌ور JsonResponses
 *      به توست مدرن تبدیل می‌شود؛ پس از موفقیت صفحه هوشمندانه تازه‌سازی می‌شود.
 *   ۳) خطای اعتبارسنجی ۴۲۲ — توست + علامت‌گذاری فیلدهای خطادار.
 *   ۴) توست مستقل (بدون وابستگی) با صف sessionStorage برای نگه‌داشتن پیام
 *      هنگام تازه‌سازی صفحه — window.myToast در دسترس اسکریپت‌های دیگر.
 *   ۵) فرم‌های دارای input[type=file] با FormData ارسال می‌شوند (آپلود XML).
 *   ۶) فرم‌هایی که data-no-ajax دارند مسیر عادی می‌روند (کلید فرار).
 * ========================================================================== */
(function () {
    'use strict';

    var TOAST_QUEUE_KEY = 'myToastQueue-v1';

    /* ---------------- توست ---------------- */

    function ensureHost() {
        var host = document.querySelector('.my-toasts');

        if (!host) {
            host = document.createElement('div');
            host.className = 'my-toasts';
            host.setAttribute('aria-live', 'polite');
            host.setAttribute('role', 'status');
            document.body.appendChild(host);
        }

        return host;
    }

    var ICONS = {
        success: 'fa-circle-check',
        error: 'fa-circle-xmark',
        warn: 'fa-triangle-exclamation',
        info: 'fa-circle-info'
    };

    function toast(level, message, ttl) {
        if (!message) { return; }

        var host = ensureHost();
        var el = document.createElement('div');

        el.className = 'my-toast my-toast--' + (level || 'info');
        el.innerHTML =
            '<span class="my-toast__icon"><i class="fas ' + (ICONS[level] || ICONS.info) + '"></i></span>' +
            '<span class="my-toast__text"></span>' +
            '<button type="button" class="my-toast__close" aria-label="بستن">&times;</button>';

        el.querySelector('.my-toast__text').textContent = message;
        host.appendChild(el);

        // ورود با انیمیشن
        requestAnimationFrame(function () {
            el.classList.add('is-in');
        });

        function dismiss() {
            if (el.classList.contains('is-out')) { return; }

            el.classList.remove('is-in');
            el.classList.add('is-out');
            window.setTimeout(function () { el.remove(); }, 260);
        }

        el.querySelector('.my-toast__close').addEventListener('click', dismiss);
        window.setTimeout(dismiss, ttl || (level === 'error' ? 9000 : 5500));

        // بیش از ۴ توست — قدیمی‌ها بسته شوند
        var items = host.querySelectorAll('.my-toast:not(.is-out)');
        if (items.length > 4) {
            items[0].querySelector('.my-toast__close').click();
        }
    }

    /** صف توست برای عبور از تازه‌سازی صفحه */
    function queueToast(level, message) {
        try {
            var queue = JSON.parse(sessionStorage.getItem(TOAST_QUEUE_KEY) || '[]');
            queue.push({ level: level, message: message });
            sessionStorage.setItem(TOAST_QUEUE_KEY, JSON.stringify(queue));
        } catch (e) { /* حالت خصوصی مرورگر — نادیده */ }
    }

    function drainToastQueue() {
        var queue;

        try {
            queue = JSON.parse(sessionStorage.getItem(TOAST_QUEUE_KEY) || '[]');
            sessionStorage.removeItem(TOAST_QUEUE_KEY);
        } catch (e) {
            return;
        }

        (queue || []).forEach(function (t) {
            toast(t.level, t.message);
        });
    }

    // API عمومی برای اسکریپت‌های دیگر پکیج
    window.myToast = toast;

    /* ---------------- کمکی ---------------- */

    function findToken(form) {
        var input = form.querySelector('input[name="_token"]');

        if (input && input.value) { return input.value; }

        var meta = document.querySelector('meta[name="csrf-token"]');

        return meta ? meta.getAttribute('content') : '';
    }

    function hasFiles(form) {
        return !!form.querySelector('input[type="file"]');
    }

    /** تبدیل FormData به آبجکت تودرتو — پشتیبانی از نام‌های items[0][sstid] */
    function formDataToJson(form) {
        var fd = new FormData(form);
        var out = {};
        var seen = {};

        Array.prototype.forEach.call(fd.keys(), function (key) {
            // کلید تکراری (چند مقدار برای یک نام) — فقط یک‌بار پردازش شود
            if (seen[key]) { return; }

            seen[key] = true;

            var values = fd.getAll(key);
            var keys = parseKeys(key);

            values.forEach(function (value) {
                setDeep(out, keys, value);
            });
        });

        return out;
    }

    function parseKeys(path) {
        var bracketAt = path.indexOf('[');

        if (bracketAt === -1) {
            return [path];
        }

        var keys = [path.slice(0, bracketAt)];
        var re = /\[([^\]]*)\]/g;
        var rest = path.slice(bracketAt);
        var m;

        while ((m = re.exec(rest)) !== null) {
            keys.push(m[1]);
        }

        return keys;
    }

    function setDeep(root, keys, value) {
        var cur = root;
        var i, key;

        for (i = 0; i < keys.length; i++) {
            key = keys[i] === '' ? String(Object.keys(cur).length) : keys[i];

            if (i === keys.length - 1) {
                cur[key] = value;
            } else {
                var nextIsIndex = keys[i + 1] === '' || /^\d+$/.test(keys[i + 1]);

                if (cur[key] === undefined) {
                    cur[key] = nextIsIndex ? [] : {};
                }

                cur = cur[key];
            }
        }
    }

    /* ---------------- ارسال AJAX ---------------- */

    function setBusy(form, busy) {
        var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

        Array.prototype.forEach.call(buttons, function (btn) {
            if (busy) {
                // HTML اصلی در زمان bind ذخیره شده — هندلرهای سفارشی ممکن است
                // پیش از ما برچسب دکمه را عوض کرده باشند (مثلاً «در حال ثبت…»)
                if (!btn.dataset.myBusyHtml) {
                    btn.dataset.myBusyHtml = btn.innerHTML;
                }

                btn.classList.add('is-busy');
                btn.disabled = true;
            } else {
                btn.classList.remove('is-busy');
                btn.disabled = false;

                if (btn.dataset.myBusyHtml) {
                    btn.innerHTML = btn.dataset.myBusyHtml;
                    delete btn.dataset.myBusyHtml;
                }
            }
        });

        form.classList.toggle('is-submitting', busy);
    }

    function markErrors(form, errors) {
        Array.prototype.forEach.call(form.querySelectorAll('.my-input--invalid'), function (el) {
            el.classList.remove('my-input--invalid');
        });

        if (!errors) { return; }

        Object.keys(errors).forEach(function (name) {
            // کلید خطای لاراول «items.15.am» → نام فیلد «items[15][am]»
            var parts = name.split('.');
            var bracket = parts.length > 1
                ? parts[0] + parts.slice(1).map(function (p) { return '[' + p + ']'; }).join('')
                : name;

            var el = form.querySelector('[name="' + bracket + '"]')
                || form.querySelector('[name="' + bracket + '[]"]')
                || form.querySelector('[name="' + name + '"]');

            if (el) {
                el.classList.add('my-input--invalid');
            }
        });
    }

    function bindForm(form) {
        if (form.dataset.myAjaxBound) { return; }

        form.dataset.myAjaxBound = '1';

        // عکس‌برداری از برچسب اصلی دکمه‌ها در زمان bind — پیش از آنکه
        // هندلرهای سفارشی دیگر برچسب را عوض کنند (restore دقیق با همان)
        Array.prototype.forEach.call(
            form.querySelectorAll('button[type="submit"]'),
            function (btn) { btn.dataset.myBusyHtml = btn.innerHTML; }
        );

        form.addEventListener('submit', function (event) {
            // confirm() اینلاین یا هندلر دیگر جلوی ارسال را گرفته — احترام بگذار
            if (event.defaultPrevented) { return; }

            if (form.hasAttribute('data-no-ajax')) { return; }

            // فرم‌های GET (فیلترها) مسیر عادی می‌روند — مقدار attribute ممکن است
            // بزرگ/کوچک باشد؛ بدون method هم GET محسوب می‌شود
            var formMethod = (form.getAttribute('method') || 'GET').toUpperCase();

            if (formMethod === 'GET') { return; }

            event.preventDefault();

            var action = form.getAttribute('action') || window.location.href;
            var token = findToken(form);

            setBusy(form, true);

            try {
                var body;
                var headers = {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                };

                if (hasFiles(form)) {
                    body = new FormData(form);
                } else {
                    headers['Content-Type'] = 'application/json';
                    body = JSON.stringify(formDataToJson(form));
                }

                fetch(action, {
                    method: formMethod,
                    headers: headers,
                    body: body,
                    credentials: 'same-origin'
                }).then(function (response) {
                return response.json().catch(function () {
                    throw new Error('bad-response');
                }).then(function (data) {
                    return { status: response.status, data: data };
                });
            }).then(function (result) {
                var data = result.data || {};

                if (result.status === 422) {
                    var first = (data.errors && Object.keys(data.errors).length)
                        ? (Array.isArray(data.errors[Object.keys(data.errors)[0]]) ? data.errors[Object.keys(data.errors)[0]][0] : data.errors[Object.keys(data.errors)[0]])
                        : (data.message || 'اطلاعات فرم معتبر نیست.');

                    markErrors(form, data.errors);
                    toast('error', first);
                    setBusy(form, false);
                    return;
                }

                var ok = data.ok !== false && result.status < 400;
                var level = data.level || (ok ? 'success' : 'error');
                var message = data.message || (ok ? 'انجام شد.' : 'عملیات ناموفق بود.');

                queueToast(level, message);

                // تازه‌سازی هوشمند — اگر ریدایرکت هدفی متفاوت است همان برو
                var target = data.redirect;
                var here = window.location.href;

                if (target && target !== here && target.indexOf('moadian') !== -1) {
                    window.location.href = target;
                } else {
                    window.location.reload();
                }
            }).catch(function () {
                toast('error', 'خطای شبکه یا پاسخ نامعتبر — دوباره تلاش کنید.');
                setBusy(form, false);
            });
            } catch (e) {
                // خطای سریال‌سازی یا هر خطای همگام — دکمه گیر نکند
                toast('error', 'خطای غیرمنتظره در ارسال فرم — دوباره تلاش کنید.');
                setBusy(form, false);
            }
        });
    }

    function bindAll(root) {
        (root || document).querySelectorAll('.my-scope form').forEach(bindForm);
    }

    /* ---------------- راه‌اندازی ---------------- */

    function boot() {
        drainToastQueue();
        bindAll(document);

        // پاک‌سازی علامت خطا هنگام تایپ
        document.addEventListener('input', function (event) {
            if (event.target.classList && event.target.classList.contains('my-input--invalid')) {
                event.target.classList.remove('my-input--invalid');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
