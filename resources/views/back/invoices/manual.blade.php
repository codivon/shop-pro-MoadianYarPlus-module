@extends(\App\Support\ActivePanel::layoutToExtend())

@section('title', 'صدور دستی صورتحساب')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=2.0.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            {{-- ═══════════ سربرگ ═══════════ --}}
            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-pen-to-square"></i></span>
                    <div>
                        <h4 class="my-page-title">صدور دستی صورتحساب</h4>
                        <p class="my-page-desc">برای فروش حضوری/پایانه — برای سفارش‌های فروشگاه، پیش‌نویس خودکار ساخته می‌شود.</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.invoices.index') }}" class="my-btn my-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت به فهرست</a>
                </div>
            </div>

            @if (session('toast-success'))
                <div class="my-alert my-alert--success"><i class="fas fa-circle-check"></i>{{ session('toast-success') }}</div>
            @endif
            @if (session('toast-error'))
                <div class="my-alert my-alert--danger"><i class="fas fa-circle-xmark"></i>{{ session('toast-error') }}</div>
            @endif
            @if (session('toast-info'))
                <div class="my-alert my-alert--info"><i class="fas fa-circle-info"></i>{{ session('toast-info') }}</div>
            @endif

            @if ($goodsCount === 0)
                <div class="my-alert my-alert--warn"><i class="fas fa-triangle-exclamation"></i>
                    فهرست رسمی شناسه کالا خالی است — ابتدا از <a href="{{ route('admin.moadian.goods.index') }}" class="my-link">صفحهٔ ماپینگ کالا</a> فایل XML شناسه‌ها را ایمپورت کنید. (می‌توانید شناسه را دستی هم وارد کنید)
                </div>
            @endif

            @if ($environment === 'sandbox')
                <div class="my-alert my-alert--info"><i class="fas fa-flask"></i>
                    محیط فعال: سندباکس — صورتحساب‌ها به سامانهٔ آزمایشی ارسال می‌شوند.
                </div>
            @endif

            {{-- ═══════════ فرم صدور دستی ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-file-invoice"></i></span>
                    <div>
                        <h5 class="my-card__title">مشخصات صورتحساب</h5>
                        <p class="my-page-desc" style="margin-top: 2px;">مبالغ به ریال است — محاسبهٔ سامانه: قطع کردن اعشار (نه گرد کردن)</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.moadian.invoices.store-manual') }}" id="my-manual-form">
                    @csrf

                    {{-- نوع صورتحساب و اطلاعات خریدار --}}
                    <div class="my-field">
                        <label>نوع صورتحساب (inty)</label>
                        <div class="my-inline-form" style="gap: 18px;">
                            <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                                <input type="radio" name="inty" value="1" data-inty @if (old('inty', $intyDefault) === '1') checked @endif>
                                <span style="font-weight: 700; font-size: 13px;">نوع اول (با اطلاعات خریدار)</span>
                            </label>
                            <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                                <input type="radio" name="inty" value="2" data-inty @if (old('inty', $intyDefault) !== '1') checked @endif>
                                <span style="font-weight: 700; font-size: 13px;">نوع دوم (بدون اطلاعات خریدار)</span>
                            </label>
                        </div>
                    </div>

                    <div id="my-buyer-box" data-buyer-box style="border: 1px solid var(--my-line, #e5e7eb); border-radius: 12px; padding: 14px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 800; margin-bottom: 10px;"><i class="fas fa-user-tie"></i> اطلاعات خریدار</div>
                        <div class="my-alert my-alert--warn" id="my-legal-hint" style="display: none; padding: 8px 12px; font-size: 12px; margin-bottom: 12px;">
                            <i class="fas fa-circle-exclamation"></i> برای خریدار حقوقی، «شمارهٔ اقتصادی» و «کد/شناسهٔ ملی» الزامی است.
                        </div>
                        <div class="my-field">
                            <label for="my-tob">نوع خریدار (tob)</label>
                            <select name="tob" id="my-tob" data-tob class="my-input my-input--sm">
                                <option value="1" @if (old('tob', '1') === '1') selected @endif>۱ — حقیقی</option>
                                <option value="2" @if (old('tob', '1') === '2') selected @endif>۲ — حقوقی</option>
                                <option value="3" @if (old('tob', '1') === '3') selected @endif>۳ — مشارکت</option>
                                <option value="4" @if (old('tob', '1') === '4') selected @endif>۴ — غیرایرانی</option>
                            </select>
                        </div>
                        <div class="my-field">
                            <label for="my-tinb">شمارهٔ اقتصادی خریدار (tinb)</label>
                            <input type="text" name="tinb" id="my-tinb" value="{{ old('tinb') }}" class="my-input my-input--sm my-mono-input" dir="ltr" inputmode="numeric" maxlength="30" placeholder="411xxxxxxxxx" title="شناسهٔ ۱۲ رقمی اقتصادی — برای خریدار حقوقی الزامی است">
                            <small class="my-field__hint">حقوقی → شمارهٔ اقتصادی + شناسهٔ ملی الزامی است.</small>
                        </div>
                        <div class="my-field">
                            <label for="my-bid">کد/شناسهٔ ملی خریدار (bid)</label>
                            <input type="text" name="bid" id="my-bid" value="{{ old('bid') }}" class="my-input my-input--sm" dir="ltr" inputmode="numeric" maxlength="30" placeholder="کد ملی یا شناسهٔ ملی">
                            <small class="my-field__hint">حقوقی → شمارهٔ اقتصادی + شناسهٔ ملی الزامی است.</small>
                        </div>
                        <div class="my-field">
                            <label for="my-bpc">کد پستی خریدار (bpc)</label>
                            <input type="text" name="bpc" id="my-bpc" value="{{ old('bpc') }}" class="my-input my-input--sm" dir="ltr" inputmode="numeric" maxlength="20" placeholder="ده رقم">
                            <small class="my-field__hint">برای خریدار حقیقی الزامی است (قاعدهٔ سامانه مودیان).</small>
                        </div>
                    </div>

                    {{-- پرداخت — فقط نوع اول؛ نوع دوم طبق دستورالعمل بدون پرداخت --}}
                    <div id="my-payment-box" data-payment-box style="border: 1px solid var(--my-line, #e5e7eb); border-radius: 12px; padding: 14px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 800; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i> پرداخت</div>
                        <div class="my-inline-form" style="align-items: flex-start;">
                            <div class="my-field" style="margin: 0; min-width: 220px;">
                                <label for="my-pmt">روش پرداخت (pmt)</label>
                                <select name="pmt" id="my-pmt" class="my-input my-input--sm">
                                    <option value="1" @if (old('pmt', $paymentMethodDefault) === '1') selected @endif>۱ — نقدی</option>
                                    <option value="2" @if (old('pmt', $paymentMethodDefault) === '2') selected @endif>۲ — بانکداری الکترونیکی (شبا/پایا/ساتنا)</option>
                                    <option value="3" @if (old('pmt', $paymentMethodDefault) === '3') selected @endif>۳ — کارت بانکی</option>
                                    <option value="4" @if (old('pmt', $paymentMethodDefault) === '4') selected @endif>۴ — پایانهٔ فروشگاهی (POS)</option>
                                    <option value="5" @if (old('pmt', $paymentMethodDefault) === '5') selected @endif>۵ — درگاه اینترنتی</option>
                                    <option value="6" @if (old('pmt', $paymentMethodDefault) === '6') selected @endif>۶ — موبایل‌پای (اپلیکیشن پرداخت)</option>
                                    <option value="7" @if (old('pmt', $paymentMethodDefault) === '7') selected @endif>۷ — کیف پول الکترونیکی</option>
                                </select>
                            </div>
                            <div class="my-field" style="margin: 0; flex: 1; min-width: 240px;">
                                <label for="my-trn">شمارهٔ پیگیری پرداخت (trn) — اختیاری</label>
                                <input type="text" name="trn" id="my-trn" value="{{ old('trn') }}" class="my-input my-input--sm my-mono-input" dir="ltr" inputmode="numeric" maxlength="14" placeholder="فقط رقم، حداکثر ۱۴ نویسه">
                                <small class="my-field__hint">برای درگاه اینترنتی (۵) بدون شمارهٔ پیگیری، ردیف پرداخت حذف می‌شود — همان الگوی سفارش‌های فروشگاه.</small>
                            </div>
                        </div>
                    </div>

                    {{-- ردیف‌های صورتحساب --}}
                    <div class="my-field">
                        <label>ردیف‌های صورتحساب (body)</label>
                        <div data-items-body id="my-items-body"></div>
                        <div style="margin-top: 10px;">
                            <button type="button" class="my-btn my-btn--ghost my-btn--sm" data-add-row><i class="fas fa-plus"></i> افزودن ردیف</button>
                        </div>
                    </div>

                    {{-- جمع کل‌ها — محاسبهٔ زنده --}}
                    <div class="my-kv" style="margin-top: 14px;">
                        <div class="my-kv__row"><span>جمع قبل از تخفیف (tprdis)</span><b data-total="tprdis">0 ریال</b></div>
                        <div class="my-kv__row"><span>جمع تخفیف (tdis)</span><b data-total="tdis">0 ریال</b></div>
                        <div class="my-kv__row"><span>جمع پس از تخفیف (tadis)</span><b data-total="tadis">0 ریال</b></div>
                        <div class="my-kv__row"><span>مالیات ارزش افزوده (tvam)</span><b data-total="tvam">0 ریال</b></div>
                        <div class="my-kv__row"><span>مبلغ کل صورتحساب (tbill)</span><b data-total="tbill">0 ریال</b></div>
                    </div>

                    <div style="margin-top: 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <button type="submit" class="my-btn my-btn--primary" data-submit-btn><i class="fas fa-paper-plane"></i> ثبت و اعتبارسنجی صورتحساب</button>
                        <small style="color: var(--my-muted, #6b7280); font-size: 11.5px;">مبالغ به ریال است — محاسبهٔ سامانه: قطع کردن اعشار (نه گرد کردن)</small>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')

    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
    {{-- الگوی ردیف — شاخص با __i__ جایگزین می‌شود و پس از حذف هرگز بازیافت نمی‌شود --}}
    <template id="my-item-tpl">
        <div data-row style="border: 1px solid var(--my-line, #e5e7eb); border-radius: 12px; padding: 12px 14px; margin-bottom: 10px;">
            <div class="my-inline-form" style="align-items: flex-start;">
                <div class="my-field" style="margin: 0; min-width: 260px;">
                    <label>شناسهٔ کالا (sstid) *</label>
                    <div class="my-inline-form" style="flex-wrap: nowrap;">
                        <input type="text" name="items[__i__][sstid]" data-f="sstid" dir="ltr" maxlength="20" pattern="[0-9]{7,20}"
                               class="my-input my-input--sm my-mono" style="min-width: 150px;" placeholder="شناسهٔ رسمی ۱۳ رقمی" required
                               title="شناسهٔ کالا/خدمت سامانه مودیان — فقط رقم، ۷ تا ۲۰ نویسه">
                        <button type="button" class="my-btn my-btn--ghost my-btn--xs" data-search-toggle title="جست‌وجو در فهرست رسمی شناسه‌ها"><i class="fas fa-magnifying-glass"></i> جست‌وجو</button>
                    </div>
                    <div class="my-search-box" data-search-box hidden>
                        <input type="text" class="my-input my-input--sm" style="width: 100%;" placeholder="شرح کالا را بنویسید یا چند رقم اول شناسه را وارد کنید" data-term-input>
                        <div class="my-search-results" data-results></div>
                    </div>
                </div>
                <div class="my-field" style="margin: 0; flex: 1; min-width: 240px;">
                    <label>شرح کالا/خدمت (sstt)</label>
                    <input type="text" name="items[__i__][sstt]" data-f="sstt" class="my-input my-input--sm" style="min-width: 200px;">
                </div>
            </div>
            <div class="my-inline-form" style="margin-top: 8px;">
                <div class="my-field" style="margin: 0;">
                    <label>تعداد (am)</label>
                    <input type="text" inputmode="decimal" name="items[__i__][am]" data-f="am" value="1" dir="ltr"
                           class="my-input my-input--sm my-mono-input" style="width: 90px;">
                </div>
                <div class="my-field" style="margin: 0;">
                    <label>واحد (mu)</label>
                    <input type="hidden" name="items[__i__][mu]" data-f="mu" value="">
                    <span data-mu-text style="display: inline-block; padding: 8px 0; font-size: 11.5px; color: var(--my-muted, #6b7280); min-width: 60px;">—</span>
                </div>
                <div class="my-field" style="margin: 0;">
                    <label>مبلغ واحد (fee) — ریال</label>
                    <input type="text" inputmode="numeric" name="items[__i__][fee]" data-f="fee" value="0" dir="ltr"
                           class="my-input my-input--sm my-mono-input" style="width: 130px;">
                </div>
                <div class="my-field" style="margin: 0;">
                    <label>تخفیف (dis) — ریال</label>
                    <input type="text" inputmode="numeric" name="items[__i__][dis]" data-f="dis" value="0" dir="ltr"
                           class="my-input my-input--sm my-mono-input" style="width: 120px;">
                </div>
                <div class="my-field" style="margin: 0;">
                    <label>نرخ ٪ (vra)</label>
                    <input type="text" inputmode="decimal" name="items[__i__][vra]" data-f="vra" value="{{ $vatDefault }}" dir="ltr"
                           class="my-input my-input--sm my-mono-input" style="width: 80px;">
                </div>
            </div>
            <div class="my-inline-form" style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--my-line, #e5e7eb);">
                <span style="font-size: 12px; color: var(--my-muted, #6b7280);">ناخالص (prdis): <b data-c="prdis" style="color: var(--my-ink, #111827);">0</b></span>
                <span style="font-size: 12px; color: var(--my-muted, #6b7280);">پس از تخفیف (adis): <b data-c="adis" style="color: var(--my-ink, #111827);">0</b></span>
                <span style="font-size: 12px; color: var(--my-muted, #6b7280);">مالیات (vam): <b data-c="vam" style="color: var(--my-ink, #111827);">0</b></span>
                <span style="font-size: 12px; color: var(--my-muted, #6b7280);">جمع ردیف (tsstam): <b data-c="tsstam" style="color: var(--my-green-700, #047857);">0</b></span>
                <button type="button" class="my-btn my-btn--danger my-btn--xs" data-remove-row title="حذف این ردیف" style="margin-inline-start: auto;"><i class="fas fa-trash"></i> حذف ردیف</button>
            </div>
        </div>
    </template>

    <script>
    (function () {
        'use strict';

        var scope = document.querySelector('.my-scope');
        var form = document.getElementById('my-manual-form');
        var itemsBody = document.getElementById('my-items-body');
        var tpl = document.getElementById('my-item-tpl');

        if (!scope || !form || !itemsBody || !tpl) { return; }

        var searchUrl = '{{ route('admin.moadian.goods.search') }}';
        var vatDefault = '{{ $vatDefault }}';
        var seq = 0; // شاخص ردیف‌ها — پس از حذف بازیافت نمی‌شود تا آرایهٔ سرور تمیز بماند
        var timer = null;

        /* ---------- ابزار عددی ---------- */

        function latinDigits(str) {
            return String(str)
                .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
                .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
        }

        function num(el) {
            if (!el) { return 0; }
            // همهٔ جداکننده‌هایی که سرور نرمال می‌کند (+‌نیم‌فاصله) — نمایش زنده با محاسبهٔ سرور یکدست شود
            var v = latinDigits(el.value || '').replace(/[,٬،\s\u200c]/g, '');
            var n = parseFloat(v);
            return isNaN(n) ? 0 : n;
        }

        function trunc(n) {
            var t = Math.trunc(n);
            return isNaN(t) ? 0 : t;
        }

        function fmt(n) {
            return Number(n || 0).toLocaleString('en-US');
        }

        /* ---------- ساخت/محاسبهٔ ردیف‌ها ---------- */

        function addRow() {
            var html = tpl.innerHTML.split('__i__').join(String(seq));
            var holder = document.createElement('div');
            holder.innerHTML = html;
            var row = holder.firstElementChild;
            itemsBody.appendChild(row);
            seq++;
            computeRow(row);
            return row;
        }

        function computeRow(row) {
            if (!row) { return; }

            var am = num(row.querySelector('[data-f="am"]'));
            var fee = num(row.querySelector('[data-f="fee"]'));
            var dis = num(row.querySelector('[data-f="dis"]'));
            var vra = num(row.querySelector('[data-f="vra"]'));

            var prdis = trunc(am * fee);
            // قاعدهٔ رسمی سرور: تخفیف floor می‌شود و از ناخالص ردیف بیشتر نمی‌شود
            dis = Math.floor(dis);
            if (dis > prdis) { dis = prdis; }
            var adis = prdis - dis;
            var vam = trunc(adis * vra / 100);
            var tsstam = adis + vam;

            row.dataset.prdis = String(prdis);
            row.dataset.dis = String(dis);
            row.dataset.adis = String(adis);
            row.dataset.vam = String(vam);
            row.dataset.tsstam = String(tsstam);

            var set = function (key, value) {
                var el = row.querySelector('[data-c="' + key + '"]');
                if (el) { el.textContent = fmt(value); }
            };

            set('prdis', prdis);
            set('adis', adis);
            set('vam', vam);
            set('tsstam', tsstam);
        }

        function computeTotals() {
            var totals = { tprdis: 0, tdis: 0, tadis: 0, tvam: 0, tbill: 0 };

            itemsBody.querySelectorAll('[data-row]').forEach(function (row) {
                totals.tprdis += Number(row.dataset.prdis || 0);
                totals.tdis += Number(row.dataset.dis || 0);
                totals.tadis += Number(row.dataset.adis || 0);
                totals.tvam += Number(row.dataset.vam || 0);
                totals.tbill += Number(row.dataset.tsstam || 0);
            });

            Object.keys(totals).forEach(function (key) {
                var el = form.querySelector('[data-total="' + key + '"]');
                if (el) { el.textContent = fmt(totals[key]) + ' ریال'; }
            });
        }

        function recomputeAll() {
            itemsBody.querySelectorAll('[data-row]').forEach(computeRow);
            computeTotals();
        }

        /* ---------- جست‌وجوی شناسه کالا ---------- */

        function closeAllBoxes() {
            itemsBody.querySelectorAll('[data-search-box]').forEach(function (box) {
                if (!box.hidden) {
                    box.hidden = true;
                    var res = box.querySelector('[data-results]');
                    if (res) { res.classList.remove('is-open'); res.innerHTML = ''; }
                }
            });
        }

        function renderResults(container, rows) {
            container.innerHTML = '';

            if (!rows.length) {
                var empty = document.createElement('div');
                empty.className = 'my-search-item';
                empty.textContent = 'نتیجه‌ای یافت نشد — شناسه را دستی وارد کنید یا ابتدا فایل XML شناسه‌ها را ایمپورت کنید.';
                container.appendChild(empty);
                container.classList.add('is-open');
                return;
            }

            rows.forEach(function (item) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'my-search-item';

                var main = document.createElement('span');
                var code = document.createElement('span');
                code.className = 'my-mono';
                code.textContent = item.sstid;
                main.appendChild(code);
                main.appendChild(document.createTextNode(' — ' + (item.sstt || '')));
                btn.appendChild(main);

                var extra = document.createElement('small');
                extra.textContent = 'نرخ رسمی ارزش افزوده: ' + (item.vat !== undefined && item.vat !== null ? item.vat : 0) + '٪';
                btn.appendChild(extra);

                btn.addEventListener('click', function () {
                    var row = btn.closest('[data-row]');
                    if (!row) { return; }

                    var sstid = row.querySelector('[data-f="sstid"]');
                    var sstt = row.querySelector('[data-f="sstt"]');
                    var mu = row.querySelector('[data-f="mu"]');
                    var muText = row.querySelector('[data-mu-text]');
                    var vra = row.querySelector('[data-f="vra"]');

                    if (sstid) { sstid.value = item.sstid; }
                    if (sstt && item.sstt) { sstt.value = item.sstt; }
                    if (mu) { mu.value = item.mu || ''; }
                    if (muText) { muText.textContent = item.mu || '—'; }
                    if (vra) { vra.value = (item.vat !== undefined && item.vat !== null) ? item.vat : vatDefault; }

                    var box = row.querySelector('[data-search-box]');
                    if (box) { box.hidden = true; }
                    container.classList.remove('is-open');
                    computeRow(row);
                    computeTotals();
                });

                container.appendChild(btn);
            });

            container.classList.add('is-open');
        }

        function runSearch(term, container) {
            if (!term) { container.classList.remove('is-open'); return; }

            fetch(searchUrl + '?term=' + encodeURIComponent(term), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok === false) {
                    // پیام فارسی سرور (مثلاً فهرست خالی) — به‌جای پیام عمومی
                    container.innerHTML = '';
                    var srv = document.createElement('div');
                    srv.className = 'my-search-item';
                    srv.textContent = data.message || 'خطا در جست‌وجو.';
                    container.appendChild(srv);
                    container.classList.add('is-open');
                    return;
                }
                var rows = Array.isArray(data) ? data : (data.items || data.results || data.data || []);
                renderResults(container, rows);
            })
            .catch(function () {
                container.innerHTML = '';
                var err = document.createElement('div');
                err.className = 'my-search-item';
                err.textContent = 'خطا در ارتباط با سرور.';
                container.appendChild(err);
                container.classList.add('is-open');
            });
        }

        /* ---------- رویدادهای سراسری ---------- */

        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('[data-search-toggle]');

            if (toggle) {
                var row = toggle.closest('[data-row]');
                var box = row ? row.querySelector('[data-search-box]') : null;

                if (box) {
                    var willOpen = box.hidden;
                    closeAllBoxes();
                    box.hidden = !willOpen;
                    if (willOpen) {
                        var termInput = box.querySelector('[data-term-input]');
                        if (termInput) { termInput.focus(); }
                    }
                }
                return;
            }

            if (e.target.closest('[data-search-box]')) { return; }

            if (!e.target.closest('[data-search-toggle]')) {
                closeAllBoxes();
            }
        });

        document.addEventListener('input', function (e) {
            var termInput = e.target.closest('[data-term-input]');

            if (termInput) {
                var box = termInput.closest('[data-search-box]');
                var container = box ? box.querySelector('[data-results]') : null;

                if (!container) { return; }

                if (timer) { clearTimeout(timer); }

                timer = setTimeout(function () {
                    runSearch(termInput.value.trim(), container);
                }, 300);
                return;
            }

            var row = e.target.closest('[data-row]');

            if (row && itemsBody.contains(row)) {
                computeRow(row);
                computeTotals();
            }
        });

        /* ---------- افزودن/حذف ردیف ---------- */

        var addBtn = form.querySelector('[data-add-row]');

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                addRow();
                computeTotals();
            });
        }

        itemsBody.addEventListener('click', function (e) {
            var removeBtn = e.target.closest('[data-remove-row]');

            if (removeBtn) {
                var row = removeBtn.closest('[data-row]');
                if (row) { row.remove(); }
                computeTotals();
            }
        });

        /* ---------- نوع صورتحساب و اطلاعات خریدار ---------- */

        var buyerBox = document.getElementById('my-buyer-box');
        var paymentBox = document.getElementById('my-payment-box');
        var tobSelect = document.getElementById('my-tob');
        var legalHint = document.getElementById('my-legal-hint');

        function syncBuyer() {
            var checked = document.querySelector('input[name="inty"]:checked');
            var isType2 = checked && checked.value === '2';

            if (buyerBox) { buyerBox.hidden = !!isType2; }
            if (paymentBox) { paymentBox.hidden = !!isType2; } // نوع دوم: طبق دستورالعمل بدون پرداخت

            // قاعدهٔ سامانه: «کد/شناسهٔ ملی» برای همهٔ خریداران نوع اول الزامی است؛
            // «شمارهٔ اقتصادی» فقط برای حقوقی — همین‌جا در HTML5 هم اعمال می‌شود تا
            // فرم پیش از رفت‌وبرگشت سرور جلوی خطای واضح را بگیرد.
            var legal = !isType2 && tobSelect && tobSelect.value === '2';

            var tinbEl = document.getElementById('my-tinb');
            var bidEl = document.getElementById('my-bid');

            if (tinbEl) {
                if (legal) { tinbEl.setAttribute('required', 'required'); }
                else { tinbEl.removeAttribute('required'); }
            }

            if (bidEl) {
                if (!isType2) { bidEl.setAttribute('required', 'required'); }
                else { bidEl.removeAttribute('required'); }
            }

            if (legalHint) { legalHint.style.display = legal ? '' : 'none'; }
        }

        document.querySelectorAll('input[name="inty"]').forEach(function (radio) {
            radio.addEventListener('change', syncBuyer);
        });

        if (tobSelect) {
            tobSelect.addEventListener('change', syncBuyer);
        }

        /* ---------- ارسال فرم ---------- */

        form.addEventListener('submit', function () {
            closeAllBoxes();
            var btn = form.querySelector('[data-submit-btn]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال ثبت…';
            }
        });

        /* ---------- راه‌اندازی ---------- */

        // بازسازی ردیف‌ها پس از خطای اعتبارسنجی — تا ورودی چندردیفی از دست نرود
        var myOldItems = @json(old('items', []));

        if (Array.isArray(myOldItems) && myOldItems.length) {
            myOldItems.forEach(function (row) {
                if (!row || typeof row !== 'object') { return; }

                var el = addRow();
                if (!el) { return; }

                var fill = function (key, value) {
                    var f = el.querySelector('[data-f="' + key + '"]');
                    if (f && value !== undefined && value !== null) { f.value = String(value); }
                };

                fill('sstid', row.sstid);
                fill('sstt', row.sstt);
                fill('am', row.am);
                fill('fee', row.fee);
                fill('dis', row.dis);
                fill('vra', row.vra);
                fill('mu', row.mu);

                var muText = el.querySelector('[data-mu-text]');
                if (muText) { muText.textContent = row.mu || '—'; }

                computeRow(el);
            });
        } else {
            addRow();
        }

        syncBuyer();
        computeTotals();
    })();
    </script>
@endpush
