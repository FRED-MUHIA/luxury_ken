<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;

class SiteContentController extends Controller
{
    public function show()
    {
        return response()->json(SiteSetting::pageBuilder());
    }
}
