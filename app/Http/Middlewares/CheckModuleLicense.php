<?php

namespace Modules\MoadianYarPlus\Http\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\ModuleLicenseGuard;
use Modules\MoadianYarPlus\Services\LicenseGuard;

/**
 * گیت لایسنس ماژول مودیان‌یار — سخت‌سازی امنیتی (اقتباس الگوی فاز ۱).
 *
 *  • closed       ⇒ 403 + صفحهٔ دلیل (چرا پکیج کار نمی‌کند) — بدون وابستگی به view
 *  • grace        ⇒ پاسخ ادامه می‌یابد + بنر هشدار در «همهٔ» صفحات پکیج تزریق می‌شود
 *  • active       ⇒ عبور عادی
 */
class CheckModuleLicense
{
    public function handle(Request $request, Closure $next)
    {
        $status = LicenseGuard::status('moadian-yar-plus');

        if (empty($status['ok'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message'        => 'دسترسی به پکیج مودیان‌یار پلاس ممکن نیست: ' . (string) ($status['message'] ?? 'لایسنس نامعتبر است.'),
                    'license_state'  => (string) ($status['state'] ?? 'closed'),
                    'license_reason' => ($status['reason'] ?? null),
                ], 403);
            }

            return new Response(self::closedPage($status), 403);
        }

        $response = $next($request);

        // بنر دورهٔ مهلت — تزریق در همهٔ صفحات HTML پکیج
        if (($status['state'] ?? null) === ModuleLicenseGuard::STATE_GRACE
            && $response instanceof Response) {
            $banner = ModuleLicenseGuard::graceBannerHtml(
                (string) ($status['message'] ?? ''),
                ($status['grace_until'] ?? null)
            );

            $content = $response->getContent();

            if ($content !== false && str_contains($content, '</body>') && !str_contains($content, 'package-license-grace-banner')) {
                $response->setContent(str_replace('</body>', $banner . '</body>', $content));
            }
        }

        return $response;
    }

    /**
     * صفحهٔ «چرا پکیج کار نمی‌کند» — ابتدا view اختصاصی پکیج (license_invalid)
     * با داده‌های کامل گارد رندر می‌شود؛ اگر view حذف/خراب شده باشد (دستکاری)
     * به صفحهٔ خودکفای امن (fallbackClosedPage) برمی‌گردیم تا حکم بستن
     * همیشه قابل نمایش بماند. رندر با view()->file() انجام می‌شود تا حتی
     * زمانی که boot ServiceProvider به‌خاطر بسته‌بودن پکیج ناقص مانده، کار کند.
     */
    private static function closedPage(array $status): string
    {
        $data = [
            'module_title' => 'مودیان‌یار پلاس',
            'state'        => (string) ($status['state'] ?? 'closed'),
            'reason_code'  => (string) ($status['reason'] ?? 'unknown'),
            'message'      => (string) ($status['message'] ?? 'لایسنس نامعتبر است.'),
            'grace_until'  => ($status['grace_until'] ?? null),
            'renew_url'    => (string) config('packages.api.subscriptions_url', '#'),
        ];

        try {
            $viewFile = base_path('Modules/MoadianYarPlus/resources/views/errors/license_invalid.blade.php');

            if (is_file($viewFile)) {
                return view()->file($viewFile, $data)->render();
            }
        } catch (\Throwable $e) {
            // view خراب/دستکاری‌شده ⇒ فالبک امنیتی؛ نمایش حکم بستن هرگز از بین نمی‌رود
            self::reportRenderFailureThrottled($e);
        }

        return self::fallbackClosedPage($status);
    }

    /**
     * فالبک امنیتی — صفحهٔ «چرا پکیج کار نمی‌کند» خودکفا (بدون نیاز به view).
     * فقط وقتی رندر view اصلی ناموفق باشد استفاده می‌شود (حذف/دستکاری view).
     * طراحی v2 — هماهنگ با resources/views/errors/license_invalid.blade.php
     */
    private static function fallbackClosedPage(array $status): string
    {
        $title = 'مودیان‌یار پلاس';
        $slug  = 'moadian-yar-plus';

        $reason     = htmlspecialchars((string) ($status['message'] ?? 'لایسنس نامعتبر است.'), ENT_QUOTES, 'UTF-8');
        $state      = (string) ($status['state'] ?? 'closed');
        $reasonCode = (string) ($status['reason'] ?? 'unknown');
        $renewUrl   = htmlspecialchars((string) config('packages.api.subscriptions_url', '#'), ENT_QUOTES, 'UTF-8');

        $stateLabels = ['closed' => 'بسته‌شده', 'grace' => 'دورهٔ مهلت', 'not_installed' => 'نصب‌نشده', 'active' => 'فعال'];
        $stateLabel  = htmlspecialchars($stateLabels[$state] ?? $state, ENT_QUOTES, 'UTF-8');

        $graceBox = '';
        if (!empty($status['grace_until'])) {
            $grace    = htmlspecialchars(\Modules\MoadianYarPlus\Support\JalaliDate::format($status['grace_until'] ?? null), ENT_QUOTES, 'UTF-8');
            $graceBox = '<div class="grace"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 1.8"/></svg><span>آخرین مهلت موقت اتصال به سرور بازار: <b>' . $grace . '</b></span></div>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="dark">
<title>پکیج «{$title}» غیرفعال است</title>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" type="text/css">
<style>
@font-face{font-family:'iranyekan';font-style:normal;font-weight:300;font-display:swap;src:url('/back/assets/fonts/iranyekan/woff2/iranyekanweblight(fanum).woff2') format('woff2'),url('/back/assets/fonts/iranyekan/woff/iranyekanweblight(fanum).woff') format('woff')}
@font-face{font-family:'iranyekan';font-style:normal;font-weight:400;font-display:swap;src:url('/back/assets/fonts/iranyekan/woff2/iranyekanwebregular(fanum).woff2') format('woff2'),url('/back/assets/fonts/iranyekan/woff/iranyekanwebregular(fanum).woff') format('woff')}
@font-face{font-family:'iranyekan';font-style:normal;font-weight:700;font-display:swap;src:url('/back/assets/fonts/iranyekan/woff2/iranyekanwebbold(fanum).woff2') format('woff2'),url('/back/assets/fonts/iranyekan/woff/iranyekanwebbold(fanum).woff') format('woff')}
:root{--bg:#0a0e17;--text:#eef1f8;--soft:#c7cedd;--muted:#8f97ab;--faint:#565f73;--line:rgba(255,255,255,.08);--amber:#fbbf24;--rose:#fb7185}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:iranyekan,Vazirmatn,Vazir,IRANSansX,IRANSans,Tahoma,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px 20px;position:relative;overflow-x:hidden;-webkit-font-smoothing:antialiased}
.orb{position:fixed;border-radius:50%;filter:blur(110px);pointer-events:none;z-index:0}
.orb-1{width:440px;height:440px;top:-140px;inset-inline-start:-100px;background:radial-gradient(circle,rgba(245,158,11,.20),transparent 65%);animation:drift 18s ease-in-out infinite alternate}
.orb-2{width:540px;height:540px;bottom:-180px;inset-inline-end:-140px;background:radial-gradient(circle,rgba(244,63,94,.16),transparent 65%);animation:drift 22s ease-in-out infinite alternate-reverse}
@keyframes drift{from{transform:translate(0,0) scale(1)}to{transform:translate(46px,34px) scale(1.1)}}
.grid{position:fixed;inset:0;z-index:0;pointer-events:none;background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);background-size:46px 46px;-webkit-mask-image:radial-gradient(ellipse 75% 65% at 50% 42%,#000 25%,transparent 78%);mask-image:radial-gradient(ellipse 75% 65% at 50% 42%,#000 25%,transparent 78%)}
.scene{position:relative;z-index:1;width:100%;max-width:600px;display:flex;flex-direction:column;align-items:center}
.card{width:100%;background:linear-gradient(165deg,rgba(255,255,255,.065),rgba(255,255,255,.02));border:1px solid var(--line);border-radius:30px;padding:52px 46px 40px;text-align:center;backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);box-shadow:0 34px 90px -24px rgba(0,0,0,.65),inset 0 1px 0 rgba(255,255,255,.07);animation:rise .65s cubic-bezier(.22,1,.36,1) both}
@keyframes rise{from{opacity:0;transform:translateY(26px) scale(.985)}to{opacity:1;transform:none}}
.icon-wrap{position:relative;width:96px;height:96px;margin:0 auto 24px}
.icon-ring{position:absolute;inset:0;border-radius:28px;display:flex;align-items:center;justify-content:center;background:linear-gradient(140deg,rgba(245,158,11,.16),rgba(244,63,94,.12));border:1px solid rgba(251,191,36,.28)}
.icon-ring svg{width:46px;height:46px}
.pulse{position:absolute;inset:-12px;border-radius:36px;border:1px solid rgba(251,191,36,.30);animation:pulse 2.8s ease-out infinite}
.pulse.p2{animation-delay:1.4s}
@keyframes pulse{0%{opacity:.85;transform:scale(.9)}70%,100%{opacity:0;transform:scale(1.14)}}
.badge{display:inline-flex;align-items:center;gap:9px;font-size:12.5px;font-weight:700;color:#fcd34d;background:rgba(245,158,11,.10);border:1px solid rgba(251,191,36,.24);padding:8px 18px;border-radius:999px;margin-bottom:20px}
.badge .dot{width:7px;height:7px;border-radius:50%;background:var(--amber);animation:blink 2.2s ease-in-out infinite}
@keyframes blink{0%,100%{opacity:1;box-shadow:0 0 0 0 rgba(251,191,36,.45)}50%{opacity:.65;box-shadow:0 0 0 6px rgba(251,191,36,0)}}
h1{font-size:23px;font-weight:800;line-height:1.8;margin:0 0 12px;color:#f6f8fc}
.hl{background:linear-gradient(100deg,var(--amber),var(--rose));-webkit-background-clip:text;background-clip:text;color:transparent}
.desc{font-size:13.5px;color:var(--muted);line-height:2.2;margin:0 auto 28px;max-width:430px}
.reason{text-align:right;background:rgba(255,255,255,.04);border:1px solid var(--line);border-radius:18px;padding:16px 20px;margin-bottom:16px;animation:rise .65s .1s cubic-bezier(.22,1,.36,1) both}
.reason-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#fcd34d;margin-bottom:8px}
.reason-label svg{width:15px;height:15px;flex-shrink:0}
.reason-text{font-size:13.5px;color:var(--soft);line-height:2}
.chips{display:flex;flex-wrap:wrap;justify-content:center;gap:9px}
.chip{font-size:11.5px;color:var(--muted);background:rgba(255,255,255,.035);border:1px solid var(--line);border-radius:999px;padding:7px 16px;display:inline-flex;align-items:center;gap:5px}
.chip b{color:var(--text);font-weight:700}
.chip.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;direction:ltr;letter-spacing:.3px}
.grace{display:flex;align-items:flex-start;gap:10px;text-align:right;background:rgba(245,158,11,.07);border:1px dashed rgba(251,191,36,.35);border-radius:16px;padding:13px 16px;margin-top:16px;font-size:12.5px;color:#fcd34d;line-height:1.9;animation:rise .65s .16s cubic-bezier(.22,1,.36,1) both}
.grace svg{width:17px;height:17px;flex-shrink:0;margin-top:4px}
.grace b{color:#fde68a;white-space:nowrap;font-weight:700}
.btn{display:inline-flex;align-items:center;gap:10px;margin-top:26px;padding:14px 32px;background:linear-gradient(135deg,#f59e0b,#f43f5e);color:#180f04;font-weight:800;font-size:14px;border-radius:16px;text-decoration:none;box-shadow:0 12px 34px -10px rgba(245,158,11,.55);transition:transform .2s ease,box-shadow .2s ease,filter .2s ease;animation:rise .65s .2s cubic-bezier(.22,1,.36,1) both}
.btn svg{width:17px;height:17px}
.btn:hover{transform:translateY(-2px);filter:brightness(1.05);box-shadow:0 16px 40px -10px rgba(245,158,11,.65)}
.btn:active{transform:translateY(0) scale(.99)}
.btn:focus-visible{outline:2px solid #fcd34d;outline-offset:3px}
.hint{font-size:11.5px;color:#6e7688;margin:16px auto 0;line-height:2;animation:rise .65s .26s cubic-bezier(.22,1,.36,1) both}
.footer{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px;margin:28px 0 0;font-size:11.5px;color:var(--faint);animation:rise .65s .32s cubic-bezier(.22,1,.36,1) both}
.footer .sep{width:3px;height:3px;border-radius:50%;background:#3c4457}
.footer a{color:var(--muted);text-decoration:none;border-bottom:1px solid rgba(143,151,171,.25);padding-bottom:1px;transition:color .2s}
.footer a:hover{color:#fcd34d}
.footer .slug{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;direction:ltr;letter-spacing:.3px}
@media (max-width:520px){body{padding:20px 14px}.card{padding:42px 22px 30px;border-radius:24px}h1{font-size:18.5px}.desc{margin-bottom:22px}.btn{width:100%;justify-content:center;padding:13px 20px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="grid"></div>
<main class="scene">
<article class="card">
<div class="icon-wrap" aria-hidden="true">
<span class="pulse"></span>
<span class="pulse p2"></span>
<span class="icon-ring">
<svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
<defs><linearGradient id="lg" x1="3" y1="3" x2="21" y2="21" gradientUnits="userSpaceOnUse"><stop stop-color="#fbbf24"/><stop offset="1" stop-color="#fb7185"/></linearGradient></defs>
<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="url(#lg)"/>
<rect x="9.2" y="11" width="5.6" height="4.6" rx="1.3" stroke="url(#lg)"/>
<path d="M10.4 11V9.6a1.6 1.6 0 013.2 0V11" stroke="url(#lg)"/>
</svg>
</span>
</div>
<span class="badge"><span class="dot"></span>دسترسی به این پکیج مسدود است</span>
<h1>پکیج <span class="hl">«{$title}»</span> غیرفعال است</h1>
<p class="desc">این پکیج به دلیل وضعیت لایسنس خود بسته شده است و تا رفع مشکل، صفحات و امکانات آن اجرا نمی‌شوند.</p>
<div class="reason">
<div class="reason-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M12 11v5"/></svg> دلیل بسته‌شدن</div>
<div class="reason-text">{$reason}</div>
</div>
<div class="chips">
<span class="chip">وضعیت: <b>{$stateLabel}</b></span>
<span class="chip mono">{$state} / {$reasonCode}</span>
</div>
{$graceBox}
<a class="btn" href="{$renewUrl}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/></svg> مدیریت و تمدید لایسنس در بازار</a>
<p class="hint">پس از رفع مشکل یا تمدید لایسنس، پکیج به‌صورت خودکار باز می‌شود.</p>
</article>
<p class="footer">
فروشگاه‌ساز شاپ‌پرو
<span class="sep"></span>
<a href="{$renewUrl}" target="_blank" rel="noopener">بازار پکیج‌ها</a>
<span class="sep"></span>
<span class="slug">{$slug}</span>
</p>
</main>
</body>
</html>
HTML;
    }

    /**
     * گزارش خطای رندر view با محدودیت نرخ — ضد سیل لاگ روی هاست اشتراکی.
     * استک‌تریس کامل فقط هر ۶ ساعت یک‌بار به‌ازای هر پیام یکتا ثبت می‌شود؛
     * در باقی درخواست‌ها فقط یک خط کوتاه لاگ می‌شود.
     */
    private static function reportRenderFailureThrottled(\Throwable $e): void
    {
        try {
            \Illuminate\Support\Facades\Log::error('CheckModuleLicense: رندر view لایسنس ناموفق — ' . $e->getMessage());

            $key = 'license.view_report.' . md5($e->getMessage());

            if (!\Illuminate\Support\Facades\Cache::has($key)) {
                \Illuminate\Support\Facades\Cache::put($key, 1, now()->addHours(6));
                report($e);
            }
        } catch (\Throwable) {
        }
    }
}
