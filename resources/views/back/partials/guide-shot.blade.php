{{--
    قاب اسکرین‌شات گام راهنما — اسلات‌محور:
      $slot  — نام اسلات (مثلاً step1-my-tax-login)
      $title — توضیح فارسی گام
      $guideImages — آرایهٔ «نام اسلات ⇒ مسیر نسبی» از GuideController
    فقط وقتی تصویرِ اسلات موجود باشد رندر می‌شود؛ در غیر این صورت «هیچ‌چیز» —
    تا صفحهٔ راهنما هرگز قاب خالی/placeholder نشان ندهد (تصویر با نام اسلات در
    public/modules/moadianyarplus/img/guide/ به‌صورت خودکار ظاهر می‌شود).
--}}
@if ($guideImages[$slot] ?? null)
    <figure class="my-guide-shot">
        <img src="{{ module_asset('MoadianYarPlus', $guideImages[$slot]) }}" alt="{{ $title }} — اسکرین‌شات سایت مرجع" loading="lazy">
        <figcaption><i class="fas fa-image"></i> {{ $title }}</figcaption>
    </figure>
@endif
