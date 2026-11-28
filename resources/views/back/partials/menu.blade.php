{{--
    منوی پکیج مودیان‌یار پلاس — دو پنلی (الگوی Accounting/DigiPay/CustomerClub)
    --------------------------------------------------------------------------
    • سایدبارها با @include($menuView, ['apPanel' => 'new|old']) کانتکست می‌دهند؛
      بدون کانتکست، ActivePanel با کوکی ap_panel تشخیص می‌دهد.
    • الزام کاربر: کل گروه منو با moadian_yar_plus_enabled کنترل می‌شود — ادمین می‌تواند
      پکیج را از تنظیمات خاموش کند و منو پنهان شود.
--}}
@php
    use Modules\MoadianYarPlus\Support\ActivePanel as MyActivePanel;
    use Modules\MoadianYarPlus\Models\MoadianSetting;

    $myNew = isset($apPanel) ? ($apPanel === 'new') : MyActivePanel::isNew();
    if ($myNew && !MyActivePanel::hasNewChrome()) {
        $myNew = false;
    }

    $myMoadianOn = MoadianSetting::enabled('moadian_yar_plus_enabled');

    // ----- داده‌های منو (مشترک بین دو پنل) -----
    $myLabel = 'مودیان‌یار پلاس';
    $myIcon  = 'fas fa-file-invoice-dollar';
    $myItems = [
        ['perm' => 'moadian-yar-plus',          'route' => 'admin.moadian.dashboard',      'label' => 'داشبورد مودیان', 'active' => 'admin.moadian.dashboard*'],
        ['perm' => 'moadian-yar-plus.invoices', 'route' => 'admin.moadian.invoices.index', 'label' => 'صورتحساب‌ها',     'active' => 'admin.moadian.invoices*'],
        ['perm' => 'moadian-yar-plus.invoices', 'route' => 'admin.moadian.invoices.wizard', 'label' => 'ویزارد فروش گذشته', 'active' => 'admin.moadian.invoices.wizard*'],
        ['perm' => 'moadian-yar-plus.invoices', 'route' => 'admin.moadian.report',         'label' => 'گزارش مالیاتی',  'active' => 'admin.moadian.report*'],
        ['perm' => 'moadian-yar-plus.goods',    'route' => 'admin.moadian.goods.index',    'label' => 'ماپینگ کالا',     'active' => 'admin.moadian.goods*'],
        ['perm' => 'moadian-yar-plus.logs',     'route' => 'admin.moadian.logs.index',     'label' => 'گزارش اجراها',    'active' => 'admin.moadian.logs*'],
        ['perm' => 'moadian-yar-plus.settings', 'route' => 'admin.moadian.settings.edit',  'label' => 'تنظیمات',         'active' => 'admin.moadian.settings*'],
        // قرارداد فاز ۸۶ — آموزش طرز استفاده + «این پکیج کارش چیه»
        ['perm' => 'moadian-yar-plus',          'route' => 'admin.moadian.guide',          'label' => 'راهنما و آموزش',  'active' => 'admin.moadian.guide*'],
    ];

    $myVisible = collect($myItems)
        ->filter(fn ($i) => empty($i['perm']) || app(\Illuminate\Contracts\Auth\Access\Gate::class)->check($i['perm']))
        ->values();
@endphp

@if ($myMoadianOn)
@if ($myNew)
    {{-- مارک‌آپ سایدبار پنل جدید --}}
    <ul class="space-y-0.5">
        <li x-show="search === '' || window.apMenuSearch.has(@js($myLabel), search) || @js($myVisible->pluck('label')->values()->all()).some((t) => window.apMenuSearch.has(t, search))">
            <div x-data="apMenuGroup(false)">
                <button type="button" class="ap-menu-link w-full" x-on:click="toggle()"
                        :aria-expanded="open.toString()" aria-haspopup="true">
                    <i class="{{ $myIcon }} text-[16px] opacity-80"></i>
                    <span class="flex-1 text-start">{{ $myLabel }}</span>
                    <span class="ap-chevron inline-flex" :class="open ? 'is-open' : ''">
                        <x-admin-panel::icon name="chevron-left" class="size-4 opacity-60" />
                    </span>
                </button>
                <div x-show="open || search !== ''"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                    <ul class="mt-0.5 space-y-0.5 ms-4 border-s-2 border-line/70 ps-2.5 dark:border-night-line/70">
                        @foreach ($myVisible as $myItem)
                            @php
                                try { $myItemUrl = route($myItem['route']); } catch (\Throwable $myE) { $myItemUrl = '#'; }
                                $myItemActive = request()->routeIs($myItem['active']);
                            @endphp
                            <li x-show="search === '' || window.apMenuSearch.has(@js($myItem['label']), search)">
                                <a href="{{ $myItemUrl }}"
                                   class="ap-menu-link {{ $myItemActive ? 'is-active' : '' }}"
                                   @if ($myItemActive) aria-current="page" @endif>
                                    <i class="fa-solid fa-circle text-[7px] opacity-50"></i>
                                    <span class="truncate">{{ $myItem['label'] }}</span>
                                    @if ($myItemActive)
                                        <span class="ms-auto size-1.5 rounded-full bg-brand-500"></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </li>
    </ul>
@else
@can('moadian-yar-plus')
    <li class="nav-item has-sub {{ open_class(['admin.moadian.*']) }}">
        <a><i class="{{ $myIcon }}"></i><span class="menu-title">{{ $myLabel }}</span></a>
        <ul class="menu-content">
            @can('moadian-yar-plus')
                <li class="{{ active_class('admin.moadian.dashboard*') }}">
                    <a href="{{ route('admin.moadian.dashboard') }}"><i class="fas fa-gauge-high"></i><span class="menu-title">داشبورد مودیان</span></a>
                </li>
            @endcan
            @can('moadian-yar-plus.invoices')
                <li class="{{ active_class('admin.moadian.invoices*') }}">
                    <a href="{{ route('admin.moadian.invoices.index') }}"><i class="fas fa-file-invoice"></i><span class="menu-title">صورتحساب‌ها</span></a>
                </li>
                <li class="{{ active_class('admin.moadian.report*') }}">
                    <a href="{{ route('admin.moadian.report') }}"><i class="fas fa-chart-column"></i><span class="menu-title">گزارش مالیاتی</span></a>
                </li>
            @endcan
            @can('moadian-yar-plus.goods')
                <li class="{{ active_class('admin.moadian.goods*') }}">
                    <a href="{{ route('admin.moadian.goods.index') }}"><i class="fas fa-boxes-stacked"></i><span class="menu-title">ماپینگ کالا</span></a>
                </li>
            @endcan
            @can('moadian-yar-plus.logs')
                <li class="{{ active_class('admin.moadian.logs*') }}">
                    <a href="{{ route('admin.moadian.logs.index') }}"><i class="fas fa-list-check"></i><span class="menu-title">گزارش اجراها</span></a>
                </li>
            @endcan
            @can('moadian-yar-plus.settings')
                <li class="{{ active_class('admin.moadian.settings*') }}">
                    <a href="{{ route('admin.moadian.settings.edit') }}"><i class="fas fa-gear"></i><span class="menu-title">تنظیمات</span></a>
                </li>
            @endcan
            @can('moadian-yar-plus')
                <li class="{{ active_class('admin.moadian.guide*') }}">
                    <a href="{{ route('admin.moadian.guide') }}"><i class="fas fa-graduation-cap"></i><span class="menu-title">راهنما و آموزش</span></a>
                </li>
            @endcan
        </ul>
    </li>
@endcan
@endif
@endif
