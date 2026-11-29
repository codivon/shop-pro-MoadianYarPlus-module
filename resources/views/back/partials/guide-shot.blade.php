{{--
    قاب اسکرین‌شات گام راهنما — اسلات‌محور:
      $slot  — نام اسلات (مثلاً step1-my-tax-login)
      $title — توضیح فارسی گام
      $guideImages — خروجی GuideImagePublisher::scan():
          «نام اسلات ⇒ {file, url, source}» — URL آمادهٔ استفاده.
    فقط وقتی تصویرِ اسلات موجود باشد رندر می‌شود؛ در غیر این صورت «هیچ‌چیز» —
    تا صفحهٔ راهنما هرگز قاب خالی/placeholder نشان ندهد. تصاویر همراه پکیج
    خودکار منتشر می‌شوند؛ تصویر کاربر در پوشهٔ عمومی میزبان اولویت دارد.
--}}
@php($myShot = $guideImages[$slot] ?? null)
@if ($myShot)
    <figure class="my-guide-shot">
        <img src="{{ $myShot['url'] }}" alt="{{ $title }} — اسکرین‌شات" loading="lazy">
        <figcaption><i class="fas fa-image"></i> {{ $title }}</figcaption>
    </figure>
@endif
