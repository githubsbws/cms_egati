<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Privacy terms (PDPA) page, linked from the cookie bar. Its texts are edited in the back office (Settings > Privacy terms).
 */
class PdpaController extends Controller
{
    public function index(): View
    {
        return view('web.pdpa.index');
    }
}
