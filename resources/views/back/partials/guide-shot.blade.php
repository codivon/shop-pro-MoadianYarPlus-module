{{--
    قاب اسکرین‌شات گام راهنما — اسلات‌محور:
      $slot  — نام اسلات (مثلاً step1-my-tax-login)
      $title — توضیح فارسی گام
      $guideImages — آرایهٔ «نام اسلات ⇒ مسیر نسبی» از GuideController
    اگر تصویر موجود باشد نمایش داده می‌شود؛ در غیر این صورت قاب راهنمای تمیز
    با نام فایل مورد انتظار (برای افزودن بعدی) نشان داده می‌شود.
--}}
@php
    $myShot = $guideImages[$slot] ?? null;
@endphp
<figure class="my-guide-shot">
    @if ($myShot)
        <img src="{{ module_asset('MoadianYarPlus', $myShot) }}" alt="{{ $title }} — اسکرین‌شات سایت مرجع" loading="lazy">
        <figcaption><i class="fas fa-image"></i> {{ $title }}</figcaption>
    @else
        <div class="my-guide-shot__missing">
            <i class="fas fa-camera-retro"></i>
            <b>محل اسکرین‌شات این گام</b>
            <span>{{ $title }}</span>
            <small>برای افزودن، تصویر را با نام <span class="my-mono">{{ $slot }}.png</span> (یا jpg/webp) به مسیر <span class="my-mono">public/modules/moadianyarplus/img/guide/</span> بدهید</small>
        </div>
    @endif
</figure>
