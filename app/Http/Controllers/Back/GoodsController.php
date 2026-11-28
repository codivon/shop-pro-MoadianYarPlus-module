<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\MoadianYarPlus\Models\MoadianGoods;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianProductMapping;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\GoodsMapperService;
use Throwable;

class GoodsController extends Controller
{
    public function index()
    {
        $mappings = MoadianProductMapping::query()
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        // عنوان محصولات صفحهٔ فعلی — برای نمایش در جدول ماپینگ
        $mappingIds = $mappings->getCollection()->pluck('product_id')->unique()->values();

        return view('moadianyarplus::back.goods.index', [
            'goodsCount'     => MoadianGoods::query()->count(),
            'taxableCount'   => MoadianGoods::query()->where('is_taxable', true)->count(),
            'mappings'       => $mappings,
            'mappingTitles'  => filled($mappingIds)
                ? Product::query()->whereIn('id', $mappingIds)->pluck('title', 'id')
                : collect(),
            'productsCount'  => Product::query()->count(),
            'aiAvailable'    => AiAssistantService::available(),
            'latestImport'   => MoadianLog::query()
                ->where('action', MoadianLog::ACTION_IMPORT)
                ->latest()
                ->first()?->created_at,
        ]);
    }

    /** جست‌وجوی AJAX فهرست رسمی شناسه کالا/خدمت */
    public function search(Request $request)
    {
        try {
            $term = trim((string) $request->input('term', ''));

            $items = app(GoodsMapperService::class)->search($term, 25);

            return response()->json(['ok' => true, 'items' => $items]);
        } catch (Throwable $e) {
            return response()->json([
                'ok'      => false,
                'items'   => [],
                'message' => 'جست‌وجو ناموفق بود — خطای غیرمنتظره در سرور.',
            ]);
        }
    }

    /** لیست محصولات فروشگاه برای ماپینگ شناسه کالا */
    public function products(Request $request)
    {
        $products = Product::query()
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('moadianyarplus::back.goods.products', [
            'products'       => $products,
            'mapByProductId' => MoadianProductMapping::query()->pluck('sstid', 'product_id'),
            'q'              => (string) $request->input('q', ''),
            'aiAvailable'    => AiAssistantService::available(),
        ]);
    }

    /** ایمپورت فایل XML رسمی شناسه‌های کالا (stuffid.tax.gov.ir) */
    public function import(Request $request)
    {
        $request->validate([
            'xml' => ['required', 'file', 'max:51200'],
        ]);

        // نام فایل موقت یکتا — دو ایمپورت هم‌زمان روی هم نمی‌نویسند
        $path = storage_path('app/moadian-yar-plus-import-'.uniqid().'.xml');

        try {
            // ذخیرهٔ موقت فایل — محتوا استریمی با XMLReader خوانده می‌شود
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }

            $request->file('xml')->move(dirname($path), basename($path));

            $result = app(GoodsMapperService::class)->importXml($path);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'ایمپورت کامل شد.');
            }

            return back()->with('toast-error', $result['message'] ?? 'ایمپورت ناموفق بود.');
        } catch (Throwable $e) {
            MoadianLog::record('import', 'خطای کنترلر ایمپورت XML شناسه کالا: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'ایمپورت ناموفق بود — خطای غیرمنتظره در دریافت فایل.');
        } finally {
            // حذف فایل موقت — در هر حالت
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /** ثبت/به‌روزرسانی دستی ماپینگ یک محصول */
    public function map(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'sstid'      => ['required', 'string', 'max:20', 'regex:/^[0-9]{7,20}$/'],
            'mu'         => ['nullable', 'string', 'max:10'],
            'vra'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'variant_id' => ['nullable', 'integer'],
        ], [
            'required'       => 'فیلد :attribute الزامی است.',
            'integer'        => 'فیلد :attribute باید عدد صحیح باشد.',
            'numeric'        => 'فیلد :attribute باید عدد باشد.',
            'max'            => ':attribute نباید بیشتر از :max کاراکتر باشد.',
            'regex'          => 'قالب :attribute معتبر نیست.',
            'exists'         => ':attribute انتخابی در سیستم یافت نشد.',
            'min'            => ':attribute باید حداقل :min باشد.',
            'product_id'     => 'محصول',
            'sstid'          => 'شناسهٔ کالا/خدمت',
            'mu'             => 'واحد اندازه‌گیری',
            'vra'            => 'نرخ مالیات',
            'variant_id'     => 'شناسهٔ نوع محصول',
        ]);

        try {
            app(GoodsMapperService::class)->mapProduct(
                (int) $validated['product_id'],
                ($validated['variant_id'] ?? null) !== null ? (int) $validated['variant_id'] : null,
                (string) $validated['sstid'],
                filled($validated['mu'] ?? null) ? (string) $validated['mu'] : null,
                ($validated['vra'] ?? null) !== null ? (float) $validated['vra'] : null,
                'manual'
            );

            return back()->with('toast-success', 'ماپینگ محصول با شناسهٔ «'.$validated['sstid'].'» ذخیره شد.');
        } catch (Throwable $e) {
            MoadianLog::record('import', 'خطای ثبت ماپینگ محصول #'.($validated['product_id'] ?? '-').': '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'ثبت ماپینگ ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** حذف ماپینگ یک محصول */
    public function unmap(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
        ]);

        try {
            app(GoodsMapperService::class)->unmapProduct(
                (int) $validated['product_id'],
                ($validated['variant_id'] ?? null) !== null ? (int) $validated['variant_id'] : null
            );

            return back()->with('toast-success', 'ماپینگ محصول حذف شد.');
        } catch (Throwable $e) {
            MoadianLog::record('import', 'خطای حذف ماپینگ محصول #'.($validated['product_id'] ?? '-').': '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'حذف ماپینگ ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** پیشنهاد شناسهٔ کالا برای محصول با دستیار هوش مصنوعی */
    public function aiSuggest(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ], [
            'required'   => 'فیلد :attribute الزامی است.',
            'integer'    => 'فیلد :attribute باید عدد صحیح باشد.',
            'exists'     => ':attribute انتخابی در سیستم یافت نشد.',
            'product_id' => 'محصول',
        ]);

        try {
            if (! AiAssistantService::available()) {
                return back()->with('toast-error', 'دستیار هوش مصنوعی در دسترس نیست — از جست‌وجو و ثبت دستی استفاده کنید.');
            }

            $product = Product::query()->findOrFail($validated['product_id']);

            $service = app(GoodsMapperService::class);

            // کاندیدهای واژه‌ای از فهرست رسمی — AI فقط بین آن‌ها انتخاب می‌کند
            $candidates = $service->suggestForProduct(
                (string) $product->title,
                (string) ($product->description ?? ''),
                12
            );

            $result = app(AiAssistantService::class)->suggestGoodsMapping(
                (string) $product->title,
                (string) ($product->description ?? ''),
                $candidates
            );

            if (! ($result['ok'] ?? false)) {
                return back()->with('toast-error', $result['message'] ?? 'پیشنهاد هوش مصنوعی ناموفق بود.');
            }

            $service->mapProduct(
                (int) $product->id,
                null,
                (string) $result['sstid'],
                ($result['mu'] ?? null) !== null ? (string) $result['mu'] : null,
                null,
                'ai'
            );

            $reason = filled($result['reason'] ?? null) ? ' — '.$result['reason'] : '';

            return back()->with('toast-success', 'شناسهٔ «'.$result['sstid'].'» برای محصول ثبت شد'.$reason.'.');
        } catch (Throwable $e) {
            MoadianLog::record('ai', 'خطای پیشنهاد شناسهٔ کالا محصول #'.($validated['product_id'] ?? '-').': '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'پیشنهاد هوش مصنوعی ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /**
     * پیشنهاد دسته‌جمعی شناسهٔ کالا برای محصولات بدون ماپینگ — AJAX صفحهٔ ماپینگ.
     *
     * هر محصول مستقل پردازش می‌شود؛ خطای یکی ادامهٔ بقیه را نمی‌شکند.
     * طبق قانون ایمنی پکیج، خروجی AI فقط «پیشنهاد» است اما اینجا ثبت نهایی هم
     * خودکار انجام می‌شود (منبع='ai') چون انتخاب فقط بین کاندیدهای فهرست رسمی
     * است و در صفحهٔ ماپینگ قابل اصلاح/حذف دستی می‌ماند.
     */
    public function aiSuggestBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:8'],
        ], [
            'integer' => 'فیلد :attribute باید عدد صحیح باشد.',
            'min'     => ':attribute باید حداقل :min باشد.',
            'max'     => ':attribute نباید بیشتر از :max باشد.',
        ], [
            'limit' => 'تعداد پیشنهاد',
        ]);

        try {
            if (! AiAssistantService::available()) {
                return response()->json(['ok' => false, 'message' => 'دستیار هوش مصنوعی در دسترس نیست.']);
            }

            $limit = (int) ($validated['limit'] ?? 5);

            $mapper = app(GoodsMapperService::class);
            $ai = app(AiAssistantService::class);

            $mappedIds = MoadianProductMapping::query()->pluck('product_id')->unique()->values();

            // ⚠️ فقط محصولات بدون ماپینگ — ماپینگ‌شده‌ها دوباره بازنویسی نمی‌شوند
            $products = Product::query()
                ->when($mappedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $mappedIds))
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            $results = [];

            foreach ($products as $product) {
                $row = [
                    'product_id' => (int) $product->id,
                    'title'      => mb_substr((string) $product->title, 0, 60),
                    'ok'         => false,
                ];

                try {
                    $title = (string) $product->title;
                    $description = (string) ($product->description ?? '');

                    // کاندیدهای واژه‌ای از فهرست رسمی — AI فقط بین آن‌ها انتخاب می‌کند
                    $candidates = $mapper->suggestForProduct($title, $description, 12);

                    $result = $ai->suggestGoodsMapping($title, $description, $candidates);

                    if (($result['ok'] ?? false)) {
                        $mapper->mapProduct(
                            (int) $product->id,
                            null,
                            (string) $result['sstid'],
                            ($result['mu'] ?? null) !== null ? (string) $result['mu'] : null,
                            null,
                            'ai'
                        );

                        $row['ok'] = true;
                        $row['sstid'] = (string) $result['sstid'];
                        $row['sstt'] = (string) ($result['sstt'] ?? '');
                        $row['reason'] = (string) ($result['reason'] ?? '');
                    } else {
                        $row['message'] = (string) ($result['message'] ?? 'پیشنهاد ناموفق بود.');
                    }
                } catch (Throwable $e) {
                    // شکست یک محصول ادامهٔ دسته را نمی‌شکند — فقط لاگ + پیام ردیف
                    MoadianLog::record('ai', 'خطای پیشنهاد دسته‌جمعی شناسهٔ کالا محصول #'.$product->id.': '.$e->getMessage(), 'error');

                    $row['message'] = 'پردازش این محصول ناموفق بود.';
                }

                $results[] = $row;
            }

            // باقیماندهٔ بدون ماپینگ — «بعد از» پردازش محاسبه می‌شود تا دکمهٔ ادامه دقیق باشد
            $remainingMappedIds = MoadianProductMapping::query()->pluck('product_id')->unique()->values();

            $remaining = Product::query()
                ->when($remainingMappedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $remainingMappedIds))
                ->count();

            return response()->json([
                'ok'        => true,
                'processed' => count($results),
                'results'   => $results,
                'remaining' => $remaining,
            ]);
        } catch (Throwable $e) {
            MoadianLog::record('ai', 'خطای پیشنهاد دسته‌جمعی شناسهٔ کالا: '.$e->getMessage(), 'error');

            return response()->json(['ok' => false, 'message' => 'پیشنهاد دسته‌جمعی ناموفق بود — خطای غیرمنتظره در سرور.']);
        }
    }
}
