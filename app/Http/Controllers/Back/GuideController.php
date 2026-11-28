<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\ErrorCatalog;

class GuideController extends Controller
{
    public function index()
    {
        return view('moadianyarplus::back.guide.index', [
            'errorCatalog' => ErrorCatalog::all(),
            'aiAvailable'  => AiAssistantService::available(),
        ]);
    }
}
