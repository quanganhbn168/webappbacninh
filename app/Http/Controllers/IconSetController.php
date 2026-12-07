<?php

namespace App\Http\Controllers;

use App\Support\Icons;
use Illuminate\Http\JsonResponse;

/** The icon set as drawings, loaded once by the icon pickers of the admin. */
class IconSetController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // The address carries the file's version, so a browser may keep it for good.
        return response()->json(Icons::drawings())->header('Cache-Control', 'public, max-age=31536000, immutable');
    }
}
