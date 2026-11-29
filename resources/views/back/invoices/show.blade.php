@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
    use Modules\MoadianYarPlus\Models\MoadianInvoice;

    // نمایش مقادیر اعشاری (am/fee) با حداکثر ۸ رقم و بدون صفرهای انتهایی
    $myQty = function ($v): string {
        if ($v === null) {
            return '—';
        }

        $s = rtrim(rtrim(number_format((float) $v, 8, '.', ''), '0'), '.');

        return $s === '' || $s === '-' ? '0' : $s;
    };
@endphp

@section('title', 'صورتحساب الکترونیکی #'.$invoice->id)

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
                    <span class="my-page-icon"><i class="fas fa-file-invoice"></i></span>
                    <div>
                        <h4 class="my-page-title">صورتحساب الکترونیکی #{{ $invoice->id }}
                            <span class="my-badge my-badge--{{ $invoice->status }}">{{ $invoice->statusLabel() }}</span>
                        </h4>
                        <p class="my-page-desc">
                            {{ MoadianInvoice::INTY_LABELS[$invoice->inty] ?? $invoice->inty }} —
                            {{ MoadianInvoice::INS_LABELS[$invoice->ins] ?? $invoice->ins }} —
                            محیط {{ $invoice->environment === 'live' ? 'عملیاتی' : 'سندباکس' }}
                        </p>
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

            {{-- ═══════════ بخش خطای سامانه ═══════════ --}}
            @if ($errorInfo)
                <div class="my-alert my-alert--danger"><i class="fas fa-triangle-exclamation"></i>
                    <div>
                        <b>{{ $errorInfo['title'] }}</b>
                        @if (! empty($errorInfo['ai']))
                            <span class="my-badge my-badge--violet">تولید با AI</span>
                        @endif
                        @if (! empty($errorInfo['hint']))
                            <div>{{ $errorInfo['hint'] }}</div>
                        @endif
                    </div>
                </div>
            @endif
            @if ($invoice->error_message)
                <div class="my-alert my-alert--warn"><i class="fas fa-circle-exclamation"></i>
                    <div>
                        <b>آخرین خطای ثبت‌شده{{ $invoice->error_code ? ' (کد '.$invoice->error_code.')' : '' }}</b>
                        <div>{{ $invoice->error_message }}</div>
                    </div>
                </div>
            @endif

            {{-- ═══════════ بخش اعتبارسنجی ═══════════ --}}
            @if ($validation)
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-clipboard-check"></i></span>
                        <div>
                            <h5 class="my-card__title">نتیجهٔ اعتبارسنجی قواعد رسمی</h5>
                            <p class="my-card__desc">
                                {{ ($validation['checked_at'] ?? null) ? 'آخرین بررسی: '.JalaliDate::format($validation['checked_at']) : '' }}
                                — <span class="my-badge {{ ($validation['valid'] ?? false) ? 'my-badge--ok' : 'my-badge--danger' }}">{{ ($validation['valid'] ?? false) ? 'قواعد رعایت شده' : 'دارای خطا' }}</span>
                            </p>
                        </div>
                    </div>
                    @if (! empty($validation['errors']))
                        <ul class="my-error-list">
                            @foreach ($validation['errors'] as $myErr)
                                <li>{{ $myErr }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($validation['warnings']))
                        <ul class="my-warning-list">
                            @foreach ($validation['warnings'] as $myWarn)
                                <li>{{ $myWarn }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- ═══════════ کارت خلاصه ═══════════ --}}
            <div class="my-grid my-grid--2">
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-circle-info"></i></span>
                        <div>
                            <h5 class="my-card__title">خلاصهٔ صورتحساب</h5>
                            <p class="my-card__desc">سرصورتحساب (header) طبق دستورالعمل رسمی</p>
                        </div>
                    </div>
                    <div class="my-kv">
                        <div class="my-kv__row"><span>سفارش</span>
                            <span>
                                @if ($invoice->order_id)
                                    <a href="{{ Route::has('np.orders.show') && $invoice->order_id ? route('np.orders.show', $invoice->order_id) : '#' }}" target="_blank">#{{ $invoice->order_id }}</a>
                                @else
                                    —
                                @endif
                            </span>
                        </div>
                        <div class="my-kv__row"><span>نوع صورتحساب (inty)</span><span>{{ MoadianInvoice::INTY_LABELS[$invoice->inty] ?? $invoice->inty }}</span></div>
                        <div class="my-kv__row"><span>موضوع (ins)</span><span>{{ MoadianInvoice::INS_LABELS[$invoice->ins] ?? $invoice->ins }}</span></div>
                        <div class="my-kv__row"><span>شناسهٔ منحصربه‌فرد مالیاتی (taxid)</span><span class="my-mono">{{ $invoice->taxid ?: '—' }}</span></div>
                        <div class="my-kv__row"><span>سریال داخلی حافظهٔ مالیاتی (inno)</span><span class="my-mono">{{ $invoice->inno ?: '—' }}</span></div>
                        <div class="my-kv__row"><span>شناسهٔ صورتحساب مرجع (irtaxid)</span><span class="my-mono">{{ $invoice->irtaxid ?: '—' }}</span></div>
                        <div class="my-kv__row"><span>شناسهٔ یکتای ارسال (uid)</span><span class="my-mono">{{ $invoice->uid ? \Illuminate\Support\Str::limit($invoice->uid, 22) : '—' }}</span></div>
                        <div class="my-kv__row"><span>شمارهٔ پیگیری (reference)</span><span class="my-mono">{{ $invoice->reference_number ?: '—' }}</span></div>
                        <div class="my-kv__row"><span>محیط</span><span class="my-badge {{ $invoice->environment === 'live' ? 'my-badge--ok' : 'my-badge--info' }}">{{ $invoice->environment === 'live' ? 'عملیاتی' : 'سندباکس' }}</span></div>
                        <div class="my-kv__row"><span>تاریخ ارسال</span><span>{{ $invoice->sent_at ? JalaliDate::dateTime($invoice->sent_at) : '—' }}</span></div>
                        <div class="my-kv__row"><span>تاریخ تأیید سامانه</span><span>{{ $invoice->accepted_at ? JalaliDate::dateTime($invoice->accepted_at) : '—' }}</span></div>
                        <div class="my-kv__row"><span>تاریخ صدور</span><span>{{ $invoice->created_at ? JalaliDate::dateTime($invoice->created_at) : '—' }}</span></div>
                        <div class="my-kv__row"><span>مهلت ارسال</span>
                            <span>
                                @php $myLevel = $invoice->deadlineLevel(); $myDays = $invoice->deadlineDaysLeft(); @endphp
                                @if ($myLevel === 'danger')
                                    <span class="my-badge my-badge--danger">مهلت تمام شده — فوراً بررسی کنید</span>
                                @elseif ($myLevel === 'warn')
                                    <span class="my-badge my-badge--warn">{{ JalaliDate::fa($myDays) }} روز باقی‌مانده — عجله کنید</span>
                                @elseif (in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true) && $myDays !== null)
                                    <span class="my-badge my-badge--muted">{{ JalaliDate::fa($myDays) }} روز باقی‌مانده</span>
                                @else
                                    —
                                @endif
                            </span>
                        </div>
                        <div class="my-kv__row"><span>تعداد تلاش ارسال</span><span>{{ JalaliDate::fa($invoice->attempts) }}</span></div>
                    </div>
                </div>

                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-user-tie"></i></span>
                        <div>
                            <h5 class="my-card__title">اطلاعات خریدار</h5>
                            <p class="my-card__desc">برای صورتحساب نوع اول تکمیل کد اقتصادی خریدار الزامی است</p>
                        </div>
                    </div>

                    @if (in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true))
                        <form method="POST" action="{{ route('admin.moadian.invoices.buyer', $invoice) }}">
                            @csrf
                            @method('PUT')
                            <div class="my-field">
                                <label for="my-tob">نوع خریدار (tob)</label>
                                <select name="tob" id="my-tob" class="my-input">
                                    <option value="1" @if ($invoice->tob === '1') selected @endif>۱ — حقیقی</option>
                                    <option value="2" @if ($invoice->tob === '2') selected @endif>۲ — حقوقی</option>
                                </select>
                            </div>
                            <div class="my-field">
                                <label for="my-tinb">شمارهٔ اقتصادی خریدار (tinb)</label>
                                <input type="text" name="tinb" id="my-tinb" value="{{ $invoice->tinb }}" class="my-input my-mono-input" dir="ltr" inputmode="numeric" maxlength="30" placeholder="411xxxxxxxxx">
                                <small class="my-field__hint">شناسهٔ ۱۲ رقمی اقتصادی — فقط برای خریدار حقوقی</small>
                            </div>
                            <div class="my-field">
                                <label for="my-bid">کد/شناسهٔ ملی خریدار (bid)</label>
                                <input type="text" name="bid" id="my-bid" value="{{ $invoice->bid }}" class="my-input" dir="ltr" inputmode="numeric" maxlength="30" placeholder="کد ملی یا شناسهٔ ملی">
                            </div>
                            <div class="my-field">
                                <label for="my-bpc">کد پستی خریدار (bpc)</label>
                                <input type="text" name="bpc" id="my-bpc" value="{{ $invoice->bpc }}" class="my-input" dir="ltr" inputmode="numeric" maxlength="20" placeholder="ده رقم">
                            </div>
                            <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-floppy-disk"></i> ذخیرهٔ اطلاعات خریدار</button>
                        </form>
                    @else
                        <div class="my-kv">
                            <div class="my-kv__row"><span>نوع خریدار (tob)</span><span>{{ ['1' => 'حقیقی', '2' => 'حقوقی', '3' => 'مشارکت', '4' => 'غیرایرانی'][$invoice->tob] ?? ($invoice->tob ?: '—') }}</span></div>
                            <div class="my-kv__row"><span>شمارهٔ اقتصادی خریدار (tinb)</span><span class="my-mono">{{ $invoice->tinb ?: '—' }}</span></div>
                            <div class="my-kv__row"><span>کد/شناسهٔ ملی خریدار (bid)</span><span class="my-mono">{{ $invoice->bid ?: '—' }}</span></div>
                            <div class="my-kv__row"><span>کد پستی خریدار (bpc)</span><span class="my-mono">{{ $invoice->bpc ?: '—' }}</span></div>
                        </div>
                        <div class="my-note" style="margin-top: 10px;"><i class="fas fa-circle-info"></i> ویرایش خریدار فقط در وضعیت پیش‌نویس یا رد شده ممکن است.</div>
                    @endif
                </div>
            </div>

            {{-- ═══════════ ردیف‌های صورتحساب ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-list"></i></span>
                    <div>
                        <h5 class="my-card__title">ردیف‌های صورتحساب (body){{ $isEditableCorrection ? ' — ویرایش اصلاحیه' : '' }}</h5>
                        <p class="my-card__desc">
                            {{ $isEditableCorrection
                                ? 'تعداد، مبلغ واحد، تخفیف و نرخ هر ردیف را ویرایش کنید — زنجیرهٔ حسابی رسمی (R4–R9) و جمع سرصورتحساب خودکار بازمحاسبه می‌شود'
                                : 'مبالغ ریالی با قاعدهٔ «قطع کردن» (نه گرد کردن) محاسبه شده‌اند' }}
                        </p>
                    </div>
                </div>
                @if ($invoice->items->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> ردیفی ثبت نشده است.</div>
                @else
                    @if ($isEditableCorrection)
                        <form method="POST" action="{{ route('admin.moadian.invoices.items', $invoice) }}">
                            @csrf
                        @endif
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr>
                                    <th>شناسه کالا (sstid)</th><th>شرح (sstt)</th>
                                    @if ($isEditableCorrection)
                                        <th>مقدار (am) *</th><th>بهای واحد (fee) *</th><th>تخفیف (dis)</th><th>نرخ ٪ (vra)</th><th>جمع ردیف (tsstam)</th>
                                    @else
                                        <th>مقدار (am)</th><th>واحد (mu)</th><th>بهای واحد (fee)</th><th>ناخالص (prdis)</th><th>تخفیف (dis)</th><th>پس از تخفیف (adis)</th><th>نرخ ٪ (vra)</th><th>مالیات (vam)</th><th>جمع ردیف (tsstam)</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->items as $item)
                                    <tr>
                                        <td class="my-mono">{{ $item->sstid }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($item->sstt, 60) ?: '—' }}</td>
                                        @if ($isEditableCorrection)
                                            <td><input type="text" inputmode="decimal" name="items[{{ $item->id }}][am]" value="{{ $myQty($item->am) }}" class="my-input my-input--sm my-mono-input" style="width: 100px;"></td>
                                            <td><input type="text" inputmode="decimal" name="items[{{ $item->id }}][fee]" value="{{ $myQty($item->fee) }}" class="my-input my-input--sm my-mono-input" style="width: 120px;"></td>
                                            <td><input type="text" inputmode="numeric" name="items[{{ $item->id }}][dis]" value="{{ $item->dis }}" class="my-input my-input--sm my-mono-input" style="width: 110px;"></td>
                                            <td><input type="text" inputmode="decimal" name="items[{{ $item->id }}][vra]" value="{{ $myQty($item->vra) }}" class="my-input my-input--sm my-mono-input" style="width: 80px;"></td>
                                            <td><b>{{ number_format($item->tsstam) }}</b></td>
                                        @else
                                            <td>{{ $myQty($item->am) }}</td>
                                            <td>{{ $item->mu ?: '—' }}</td>
                                            <td>{{ $myQty($item->fee) }}</td>
                                            <td>{{ number_format($item->prdis) }}</td>
                                            <td>{{ number_format($item->dis) }}</td>
                                            <td>{{ number_format($item->adis) }}</td>
                                            <td>{{ $myQty($item->vra) }}٪</td>
                                            <td>{{ number_format($item->vam) }}</td>
                                            <td>{{ number_format($item->tsstam) }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($isEditableCorrection)
                        <div style="padding: 10px 14px;">
                            <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-calculator"></i> ذخیره و بازمحاسبهٔ ردیف‌ها</button>
                            <span style="font-size: 11.5px; color: var(--my-muted, #6b7280);">پس از ذخیره، اعتبارسنجی و ارسال کنید</span>
                        </div>
                        </form>
                    @endif

                    <div class="my-kv" style="margin-top: 14px;">
                        <div class="my-kv__row"><span>مجموع قبل از تخفیف (tprdis)</span><b>{{ number_format($invoice->tprdis) }} ریال</b></div>
                        <div class="my-kv__row"><span>مجموع تخفیف (tdis)</span><b>{{ number_format($invoice->tdis) }} ریال</b></div>
                        <div class="my-kv__row"><span>مجموع پس از تخفیف (tadis)</span><b>{{ number_format($invoice->tadis) }} ریال</b></div>
                        <div class="my-kv__row"><span>مجموع مالیات ارزش افزوده (tvam)</span><b>{{ number_format($invoice->tvam) }} ریال</b></div>
                        <div class="my-kv__row"><span>سایر مالیات و عوارض (todam)</span><b>{{ number_format($invoice->todam) }} ریال</b></div>
                        <div class="my-kv__row"><span>مبلغ کل صورتحساب (tbill)</span><b>{{ number_format($invoice->tbill) }} ریال</b></div>
                    </div>
                @endif
            </div>

            {{-- ═══════════ عملیات ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-satellite-dish"></i></span>
                    <div>
                        <h5 class="my-card__title">عملیات سامانه</h5>
                        <p class="my-card__desc">اعتبارسنجی محلی، ارسال به سامانه مودیان، استعلام نتیجه، صف ارسال خودکار و ابطال</p>
                    </div>
                </div>
                <div class="my-row-actions">
                    <form method="POST" action="{{ route('admin.moadian.invoices.validate', $invoice) }}" onsubmit="return confirm('اعتبارسنجی قواعد رسمی برای صورتحساب #{{ $invoice->id }} انجام شود؟')">
                        @csrf
                        <button type="submit" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-clipboard-check"></i> اعتبارسنجی</button>
                    </form>

                    @if ($invoice->canSend())
                        <form method="POST" action="{{ route('admin.moadian.invoices.send', $invoice) }}" onsubmit="return confirm('صورتحساب #{{ $invoice->id }} به سامانه مودیان ارسال شود؟ این عملیات اثر مالیاتی دارد.')">
                            @csrf
                            <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-paper-plane"></i> ارسال به سامانه</button>
                        </form>
                    @endif

                    @if ($invoice->status === MoadianInvoice::STATUS_PENDING)
                        <form method="POST" action="{{ route('admin.moadian.invoices.inquire', $invoice) }}" onsubmit="return confirm('وضعیت صورتحساب #{{ $invoice->id }} از سامانه استعلام شود؟')">
                            @csrf
                            <button type="submit" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-magnifying-glass"></i> استعلام وضعیت</button>
                        </form>
                    @endif

                    @if (in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED], true))
                        <form method="POST" action="{{ route('admin.moadian.invoices.queue', $invoice) }}" onsubmit="return confirm('صورتحساب #{{ $invoice->id }} به صف ارسال خودکار اضافه شود؟')">
                            @csrf
                            <button type="submit" class="my-btn my-btn--amber my-btn--sm"><i class="fas fa-list-check"></i> افزودن به صف ارسال</button>
                        </form>
                    @endif

                    @if ($invoice->canCancel())
                        <form method="POST" action="{{ route('admin.moadian.invoices.cancel', $invoice) }}" onsubmit="return confirm('صورتحساب ابطالی برای #{{ $invoice->id }} صادر شود؟ این عملیات بازگشت‌پذیر نیست.')">
                            @csrf
                            <button type="submit" class="my-btn my-btn--danger my-btn--sm"><i class="fas fa-ban"></i> ابطال صورتحساب</button>
                        </form>
                    @endif

                    <a href="{{ route('admin.moadian.invoices.print', $invoice) }}" target="_blank" class="my-btn my-btn--ghost my-btn--sm" title="نمایش نسخهٔ چاپی صورتحساب در پنجرهٔ جدید"><i class="fas fa-print"></i> چاپ صورتحساب</a>
                </div>
                @if (! $invoice->canSend() && in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_FAILED, MoadianInvoice::STATUS_QUEUED], true) && $invoice->ins !== '3')
                    <div class="my-note" style="margin-top: 12px;"><i class="fas fa-hourglass-end"></i> ارسال ممکن نیست — مهلت قانونی ارسال ({{ JalaliDate::fa(\Modules\MoadianYarPlus\Models\MoadianSetting::sendDeadlineDays()) }} روز از تاریخ صدور) به پایان رسیده است.</div>
                @endif
            </div>

            {{-- ═══════════ برگشت از فروش / اصلاحیه ═══════════ --}}
            @if ($invoice->ins === '1' && ! filled($invoice->irtaxid))
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-rotate-left"></i></span>
                        <div>
                            <h5 class="my-card__title">برگشت از فروش و اصلاحیه</h5>
                            <p class="my-card__desc">فقط برای صورتحساب اصلیِ ثبت‌موفق — پیش‌نویس ساخته می‌شود و پس از اعتبارسنجی به سامانه ارسال می‌گردد</p>
                        </div>
                    </div>
                    @if ($invoice->status === MoadianInvoice::STATUS_SUCCESS && $invoice->items->isNotEmpty())
                        <div class="my-row-actions">
                            @if ($invoice->canReturn())
                                <form method="POST" action="{{ route('admin.moadian.invoices.return', $invoice) }}" onsubmit="return confirm('پیش‌نویس برگشت کامل همهٔ ردیف‌های صورتحساب #{{ $invoice->id }} ساخته شود؟')">
                                    @csrf
                                    <button type="submit" class="my-btn my-btn--amber my-btn--sm"><i class="fas fa-rotate-left"></i> برگشت کامل (ins=۴)</button>
                                </form>
                            @endif

                            @if ($invoice->canCorrect())
                                <form method="POST" action="{{ route('admin.moadian.invoices.correct', $invoice) }}" onsubmit="return confirm('پیش‌نویس اصلاحیه با کپی ردیف‌های صورتحساب #{{ $invoice->id }} ساخته شود؟ ردیف‌ها پس از آن قابل ویرایش‌اند.')">
                                    @csrf
                                    <button type="submit" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-pen-to-square"></i> اصلاحیه (ins=۲)</button>
                                </form>
                            @endif
                        </div>

                        @if ($invoice->canReturn())
                            <details class="my-details" style="margin-top: 12px;">
                                <summary>برگشت جزئی — انتخاب ردیف و تعداد</summary>
                                <div class="my-details__body">
                                    <form method="POST" action="{{ route('admin.moadian.invoices.return', $invoice) }}" onsubmit="return confirm('پیش‌نویس برگشت جزئی برای ردیف‌های با تعداد تعیین‌شده ساخته شود؟')">
                                        @csrf
                                        <div class="my-table-wrap">
                                            <table class="my-table">
                                                <thead>
                                                    <tr><th>شرح ردیف</th><th>مقدار اصلی</th><th>تعداد برگشتی (خالی = برگشت نشده)</th></tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($invoice->items as $item)
                                                        <tr>
                                                            <td>{{ \Illuminate\Support\Str::limit($item->sstt, 70) ?: '—' }}</td>
                                                            <td>{{ $myQty($item->am) }}</td>
                                                            <td>
                                                                <input type="text" inputmode="decimal" name="rows[{{ $item->id }}][am]" value=""
                                                                       class="my-input my-input--sm my-mono-input" style="width: 120px;" placeholder="مثلاً {{ $myQty(min(1, (float) $item->am)) }}">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div style="padding-top: 10px;">
                                            <button type="submit" class="my-btn my-btn--amber my-btn--sm"><i class="fas fa-boxes-packing"></i> ساخت پیش‌نویس برگشت جزئی</button>
                                            <span style="font-size: 11.5px; color: var(--my-muted, #6b7280);">تخفیف هر ردیف به‌تناسب تعداد برگشتی قطع می‌شود</span>
                                        </div>
                                    </form>
                                </div>
                            </details>
                        @endif
                    @else
                        <div class="my-note"><i class="fas fa-circle-info"></i> برگشت/اصلاحیه فقط برای صورتحساب اصلیِ وضعیت «ثبت موفق» ممکن است.</div>
                    @endif

                    {{-- صورتحساب‌های مرجعِ ساخته‌شده از این صورتحساب --}}
                    @if ($referencing->isNotEmpty())
                        <div class="my-table-wrap" style="margin-top: 14px;">
                            <table class="my-table">
                                <thead>
                                    <tr><th>صورتحساب مرجع‌شده</th><th>موضوع</th><th>مجموع</th><th>وضعیت</th><th>تاریخ</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($referencing as $ref)
                                        <tr>
                                            <td><a href="{{ route('admin.moadian.invoices.show', $ref) }}" class="my-link">#{{ $ref->id }}</a></td>
                                            <td>{{ $ref->insLabel() }}</td>
                                            <td>{{ number_format($ref->tbill) }}</td>
                                            <td><span class="my-badge my-badge--{{ $ref->status }}">{{ $ref->statusLabel() }}</span></td>
                                            <td>{{ $ref->created_at ? JalaliDate::dateTime($ref->created_at) : '—' }}</td>
                                            <td><a href="{{ route('admin.moadian.invoices.show', $ref) }}" class="my-btn my-btn--ghost my-btn--xs" title="مشاهده"><i class="fas fa-eye"></i></a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            {{-- ═══════════ payload ═══════════ --}}
            @if ($metaPayload)
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-code"></i></span>
                        <div>
                            <h5 class="my-card__title">Payload ارسالی به سامانه</h5>
                            <p class="my-card__desc">اسنپ‌شات لحظهٔ ارسال — بدون هیچ دادهٔ کلید خصوصی یا گواهی</p>
                        </div>
                    </div>
                    <details class="my-details">
                        <summary>نمایش JSON کامل</summary>
                        <div class="my-details__body">
                            <pre class="my-pre">{{ json_encode($metaPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    </details>
                </div>
            @endif

            {{-- ═══════════ لاگ‌های صورتحساب ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-list-check"></i></span>
                    <div>
                        <h5 class="my-card__title">لاگ‌های این صورتحساب</h5>
                        <p class="my-card__desc">رویدادهای اعتبارسنجی، ارسال، استعلام و ابطال</p>
                    </div>
                </div>
                @if ($logs->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> رویدادی برای این صورتحساب ثبت نشده است.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>ID</th><th>عملیات</th><th>سطح</th><th>محیط</th><th>پیام</th><th>زمان</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr>
                                        <td>{{ $log->id }}</td>
                                        <td>{{ $log->action }}</td>
                                        <td><span class="my-badge my-badge--level-{{ $log->level }}">{{ ['info' => 'اطلاع', 'success' => 'موفق', 'warn' => 'هشدار', 'error' => 'خطا'][$log->level] ?? $log->level }}</span></td>
                                        <td>{{ $log->environment ?: '—' }}</td>
                                        <td class="my-table__error">{{ \Illuminate\Support\Str::limit($log->message, 90) ?: '—' }}</td>
                                        <td>{{ $log->created_at ? JalaliDate::dateTime($log->created_at) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@push('scripts')
    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
@endpush

@endsection
