<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Contact page: company details, map and the complaint email (all editable in the back office).
 */
class ContactController extends Controller
{
    public function index(): View
    {
        return view('web.contact.index');
    }
}
