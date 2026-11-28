<?php

namespace Modules\MoadianYar\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Modules\MoadianYar\Services\AiAssistantService;
use Modules\MoadianYar\Services\ErrorCatalog;

class GuideController extends Controller
{
    public function index()
    {
        return view('moadianyar::back.guide.index', [
            'errorCatalog' => ErrorCatalog::all(),
            'aiAvailable'  => AiAssistantService::available(),
        ]);
    }
}
