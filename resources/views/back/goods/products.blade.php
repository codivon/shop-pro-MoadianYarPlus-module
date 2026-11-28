@extends(\App\Support\ActivePanel::layoutToExtend())

@section('title', 'ماپینگ محصولات فروشگاه')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.4.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-store"></i></span>
                    <div>
                        <h4 class="my-page-title">ماپینگ محصولات فروشگاه</h4>
                        <p class="my-page-desc">برای هر محصول، شناسهٔ رسمی کالا/خدمت سامانه مودیان را ثبت کنید — بدون ماپینگ، شناسهٔ جایگزین تنظیمات استفاده می‌شود</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.goods.index') }}" class="my-btn my-btn--ghost"><i class="fas fa-arrow-right"></i> بازگشت به ماپینگ کالا</a>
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

            @if (! request('q') && empty($mapByProductId))
                <div class="my-alert my-alert--info"><i class="fas fa-circle-info"></i>
                    اگر هنوز فهرست رسمی شناسه‌ها را ایمپورت نکرده‌اید، ابتدا از <a href="{{ route('admin.moadian.goods.index') }}" class="my-link">صفحهٔ ماپینگ کالا</a> فایل XML را بارگذاری کنید.
                </div>
            @endif

            {{-- جست‌وجوی محصولات --}}
            <form method="GET" action="{{ route('admin.moadian.goods.products') }}" class="my-filter">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="جست‌وجوی نام محصول" class="my-input my-input--sm">
                <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-magnifying-glass"></i> جست‌وجو</button>
                @if (request('q'))
                    <a href="{{ route('admin.moadian.goods.products') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-xmark"></i> حذف فیلتر</a>
                @endif
            </form>

            {{-- ═══════════ پیشنهاد هوشمند گروهی (فاز ۳) ═══════════ --}}
            @if ($aiAvailable)
                <div class="my-card" data-batch-box>
                    <div class="my-card__head">
                        <span class="my-card__chip my-card__chip--amber"><i class="fas fa-wand-magic-sparkles"></i></span>
                        <div>
                            <h5 class="my-card__title">پیشنهاد هوشمند گروهی</h5>
                            <p class="my-card__desc">نگاشت خودکار محصولات بدون شناسهٔ رسمی — پنج‌تا پنج‌تا، تا همهٔ محصولات نگاشت شوند</p>
                        </div>
                    </div>
                    @csrf
                    <div class="my-row-actions">
                        <button type="button" class="my-btn my-btn--primary my-btn--sm" data-batch-run><i class="fas fa-play"></i> شروع نگاشت گروهی</button>
                        <button type="button" class="my-btn my-btn--ghost my-btn--sm" data-batch-reload style="display: none;"><i class="fas fa-rotate-right"></i> بازخوانی فهرست</button>
                        <span data-batch-status style="font-size: 12.5px; color: var(--my-muted, #6b7280);"></span>
                        <span data-batch-busy hidden style="font-size: 12.5px; color: var(--my-muted, #6b7280);"><i class="fas fa-spinner fa-spin"></i> در حال پردازش…</span>
                    </div>
                    <div data-batch-log hidden style="margin-top: 12px; border: 1px solid var(--my-line, #e5e7eb); border-radius: 12px; padding: 10px 14px; max-height: 220px; overflow-y: auto; font-size: 12.5px; line-height: 2;"></div>
                </div>
            @else
                <div class="my-note"><i class="fas fa-robot"></i> برای نگاشت گروهی، پکیج هوش مصنوعی و کلید آن در تنظیمات فعال باشد.</div>
            @endif

            {{-- جدول محصولات --}}
            <div class="my-card">
                @if ($products->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> محصولی یافت نشد.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>ID</th><th>عنوان محصول</th><th>وضعیت ماپینگ</th><th>ثبت ماپینگ</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    @php $myMappedSstid = $mapByProductId[$product->id] ?? null; @endphp
                                    <tr>
                                        <td>{{ $product->id }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($product->title, 60) }}</td>
                                        <td>
                                            @if ($myMappedSstid)
                                                <span class="my-badge my-badge--ok">مپ شده — <span class="my-mono">{{ $myMappedSstid }}</span></span>
                                            @else
                                                <span class="my-badge my-badge--muted">بدون ماپینگ</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="my-map-cell" data-map-cell>
                                                <form method="POST" action="{{ route('admin.moadian.goods.map') }}" class="my-inline-form">
                                                    @csrf
                                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                    <input type="text" name="sstid" value="{{ $myMappedSstid }}" dir="ltr" maxlength="20"
                                                           class="my-input my-input--sm my-mono" placeholder="شناسهٔ رسمی ۱۳ رقمی" style="min-width: 160px;"
                                                           data-sstid-input title="شناسهٔ کالا/خدمت سامانه مودیان">
                                                    <button type="button" class="my-btn my-btn--ghost my-btn--xs" data-search-toggle title="جست‌وجوی شناسه کالا"><i class="fas fa-magnifying-glass"></i> جست‌وجو</button>
                                                    <input type="text" name="mu" dir="ltr" maxlength="10" class="my-input my-input--sm" style="width: 90px;"
                                                           placeholder="mu" title="کد واحد اندازه‌گیری — خالی = پیش‌فرض تنظیمات">
                                                    <input type="text" name="vra" dir="ltr" maxlength="6" class="my-input my-input--sm" style="width: 80px;"
                                                           placeholder="vra" title="نرخ مالیات اختصاصی ٪ — خالی = نرخ رسمی شناسه">
                                                    <button type="submit" class="my-btn my-btn--primary my-btn--xs"><i class="fas fa-check"></i> ثبت</button>
                                                </form>
                                                @if ($aiAvailable && ! $myMappedSstid)
                                                    <form method="POST" action="{{ route('admin.moadian.goods.ai-suggest') }}" class="my-inline-form" style="margin-top: 6px;">
                                                        @csrf
                                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                        <button type="submit" class="my-btn my-btn--ghost my-btn--xs"
                                                                title="دستیار هوش مصنوعی بین کاندیدهای فهرست رسمی بهترین شناسه را انتخاب و ثبت می‌کند">
                                                            <i class="fas fa-wand-magic-sparkles"></i> پیشنهاد هوشمند
                                                        </button>
                                                    </form>
                                                @endif
                                                <div class="my-search-box" data-search-box hidden>
                                                    <input type="text" class="my-input my-input--sm" style="width: 100%;"
                                                           placeholder="شرح کالا را بنویسید یا چند رقم اول شناسه را وارد کنید" data-term-input>
                                                    <div class="my-search-results" data-results></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-paginate">{{ $products->links() }}</div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')

    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
<script>
(function () {
    'use strict';

    var searchUrl = '{{ route('admin.moadian.goods.search') }}';
    var timer = null;

    function closeAll(except) {
        document.querySelectorAll('[data-map-cell]').forEach(function (cell) {
            var box = cell.querySelector('[data-search-box]');
            if (box && box !== except) {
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
            empty.textContent = 'نتیجه‌ای یافت نشد — ابتدا فایل XML شناسه‌ها را ایمپورت کنید.';
            container.appendChild(empty);
            container.classList.add('is-open');
            return;
        }

        rows.forEach(function (row) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'my-search-item';

            var main = document.createElement('span');
            var code = document.createElement('span');
            code.className = 'my-mono';
            code.textContent = row.sstid;
            main.appendChild(code);
            main.appendChild(document.createTextNode(' — ' + (row.sstt || '')));
            btn.appendChild(main);

            var extra = document.createElement('small');
            extra.textContent = 'نرخ رسمی ارزش افزوده: ' + (row.vat !== undefined && row.vat !== null ? row.vat : 0) + '٪';
            btn.appendChild(extra);

            btn.addEventListener('click', function () {
                var cell = btn.closest('[data-map-cell]');
                if (!cell) { return; }
                var input = cell.querySelector('[data-sstid-input]');
                if (input) { input.value = row.sstid; }
                var box = cell.querySelector('[data-search-box]');
                if (box) { box.hidden = true; }
                container.classList.remove('is-open');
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

    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-search-toggle]');

        if (toggle) {
            var cell = toggle.closest('[data-map-cell]');
            var box = cell ? cell.querySelector('[data-search-box]') : null;

            if (box) {
                var willOpen = box.hidden;
                closeAll();
                box.hidden = !willOpen;
                if (willOpen) {
                    var termInput = box.querySelector('[data-term-input]');
                    if (termInput) { termInput.focus(); }
                }
            }
            return;
        }

        if (!e.target.closest('[data-search-box]')) {
            closeAll();
        }
    });

    document.addEventListener('input', function (e) {
        var termInput = e.target.closest('[data-term-input]');

        if (!termInput) { return; }

        var box = termInput.closest('[data-search-box]');
        var container = box ? box.querySelector('[data-results]') : null;

        if (!container) { return; }

        if (timer) { clearTimeout(timer); }

        timer = setTimeout(function () {
            runSearch(termInput.value.trim(), container);
        }, 300);
    });
})();
</script>
@endpush

@if ($aiAvailable)
@push('scripts')
<script>
(function () {
    'use strict';

    var box = document.querySelector('[data-batch-box]');

    if (!box) { return; }

    var runBtn = box.querySelector('[data-batch-run]');
    var reloadBtn = box.querySelector('[data-batch-reload]');
    var statusEl = box.querySelector('[data-batch-status]');
    var busyEl = box.querySelector('[data-batch-busy]');
    var logEl = box.querySelector('[data-batch-log]');

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');

        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }

        var hidden = box.querySelector('input[name="_token"]');

        return hidden ? hidden.value : '';
    }

    function logLine(text, tone) {
        var row = document.createElement('div');

        row.textContent = text;
        row.style.color = tone === 'ok' ? 'var(--my-ok, #047857)' : (tone === 'bad' ? 'var(--my-danger, #b91c1c)' : 'var(--my-warn, #b45309)');

        if (logEl) {
            logEl.hidden = false;
            logEl.appendChild(row);
        }
    }

    function toastSuccess(text) {
        var alertBox = document.createElement('div');

        alertBox.className = 'my-alert my-alert--success';
        alertBox.innerHTML = '<i class="fas fa-circle-check"></i> ' + text;
        box.insertBefore(alertBox, box.firstChild);
    }

    function setStatus(text) {
        if (statusEl) { statusEl.textContent = text; }
    }

    function runBatch() {
        if (runBtn) { runBtn.disabled = true; }
        if (busyEl) { busyEl.hidden = false; }

        var iteration = 0;

        function step() {
            iteration++;

            if (iteration > 20) {
                finish('توقف پس از حداکثر ۲۰ دور پردازش — برای ادامه دوباره «شروع نگاشت گروهی» را بزنید.', 'warn');
                return;
            }

            fetch('{{ route("admin.moadian.goods.ai-suggest-batch") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ limit: 5 })
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    finish(String((data && data.message) || 'نگاشت گروهی انجام نشد — بعداً تلاش کنید.'), 'bad');
                    return;
                }

                var processed = Number(data.processed || 0);
                var remaining = Number(data.remaining || 0);
                var results = Array.isArray(data.results) ? data.results : [];

                results.forEach(function (res) {
                    var title = res.title || ('محصول #' + (res.product_id || '—'));

                    if (res.ok) {
                        logLine('«' + title + '» → شناسهٔ ' + (res.sstid || '—') + ' ثبت شد' + (res.reason ? ' (' + res.reason + ')' : '') + '', 'ok');
                    } else {
                        logLine('«' + title + '» → ' + (res.message || 'پیشنهاد ثبت نشد.'), 'bad');
                    }
                });

                if (remaining === 0) {
                    finish('همهٔ محصولات نگاشت شدند.', 'ok');
                    return;
                }

                setStatus('در حال پردازش… ' + remaining + ' محصول باقی مانده');

                if (processed === 0) {
                    finish('مودل‌ها پیشنهاد بیشتری ندادند — محصولات باقی‌مانده را دستی نگاشت کنید.', 'warn');
                    return;
                }

                step();
            })
            .catch(function () {
                finish('خطا در ارتباط با سرور — دوباره تلاش کنید.', 'bad');
            });
        }

        function finish(message, tone) {
            if (busyEl) { busyEl.hidden = true; }
            if (runBtn) { runBtn.disabled = false; }
            if (reloadBtn) { reloadBtn.style.display = ''; }
            setStatus('');

            if (tone === 'ok') {
                toastSuccess('نگاشت گروهی کامل شد.');
                logLine(message, 'ok');
            } else {
                logLine(message, tone);
            }
        }

        setStatus('در حال پردازش…');
        step();
    }

    if (runBtn) {
        runBtn.addEventListener('click', runBatch);
    }

    if (reloadBtn) {
        reloadBtn.addEventListener('click', function () {
            window.location.reload();
        });
    }
})();
</script>
@endpush
@endif
