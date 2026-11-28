<?php

namespace Modules\MoadianYarPlus\Http\Middlewares;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON‌سازی پاسخ‌های پکیج مودیان‌یار پلاس.
 *
 * همهٔ کنترلرهای پکیج با الگوی back()->with('toast-…') کار می‌کنند؛ وقتی
 * درخواست AJAX با هدر Accept: application/json بیاید، هر RedirectResponse
 * به یک پاسخ JSON یکسان تبدیل می‌شود تا فرانت‌اند (my-admin.js) بدون
 * رفرش کامل صفحه، توست نمایش دهد و صفحه را خودش تازه‌سازی کند:
 *
 *   { "ok": bool, "level": success|error|info, "message": string, "redirect": url }
 *
 * خطاهای اعتبارسنجی (ValidationException) خودِ لاراول با Accept: application/json
 * به‌صورت 422 {message, errors} برمی‌گرداند و به این میدل‌ور نمی‌رسد.
 */
class JsonResponses
{
    /** کلیدهای فلشِ توست که کنترلرها با آن کار می‌کنند */
    protected const FLASH_LEVELS = [
        'toast-success' => 'success',
        'toast-error'   => 'error',
        'toast-info'    => 'info',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->expectsJson()) {
            return $response;
        }

        if ($response instanceof RedirectResponse) {
            return $this->fromRedirect($response);
        }

        // پاسخ HTML استاندارد ادمین (مثلاً صفحهٔ لایسنس نامعتبر) — برای درخواست JSON
        // به پاسخ ساخت‌یافته تبدیل می‌شود تا my-admin.js بتواند توست مناسب نشان دهد.
        if ($response->getStatusCode() >= 400
            && ! $response instanceof JsonResponse
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return response()->json([
                'ok'      => false,
                'level'   => 'error',
                'message' => 'عملیات ناموفق بود — پاسخ سرور معتبر نبود (کد '.$response->getStatusCode().').',
            ], $response->getStatusCode());
        }

        return $response;
    }

    /** تبدیل ریدایرکتِ فلش‌دار به JSON — فلش‌ها خوانده و پاک می‌شوند تا پس از
     *  تازه‌سازی صفحه، توست Blade تکراری نمایش داده نشود (پیام با JS نشان داده می‌شود) */
    protected function fromRedirect(RedirectResponse $response): JsonResponse
    {
        $session = method_exists($response, 'getSessionStore')
            ? $response->getSessionStore()
            : $response->getSession();

        $level   = null;
        $message = '';

        foreach (self::FLASH_LEVELS as $key => $mappedLevel) {
            if ($session !== null && $session->has($key)) {
                $level   = $mappedLevel;
                $message = (string) $session->get($key);
                break;
            }
        }

        // جلوگیری از نمایش دوبارهٔ پیام پس از تازه‌سازی صفحه (توست JS جایگزین است)
        if ($session !== null) {
            $session->forget(array_keys(self::FLASH_LEVELS));
        }

        // ریدایرکتِ بدون فلش (مثل ریدایرکت لاگین/دسترسی) — پیام شفاف به‌جای «انجام شد.»
        $ok = $level === 'success';

        return response()->json([
            'ok'      => $ok,
            'level'   => $level ?? 'error',
            'message' => $message !== ''
                ? $message
                : 'دسترسی به این عملیات ممکن نشد — صفحه تازه‌سازی می‌شود.',
            'redirect' => $response->getTargetUrl(),
        ], 200);
    }
}
