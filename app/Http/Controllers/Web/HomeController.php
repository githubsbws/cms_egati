<?php

namespace App\Http\Controllers\Web;

use App\Helpers\Surface;
use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(string $locale): View
    {
        $latestNews = Post::published()
            ->translatedIn($locale)
            ->with(['translations', 'category.translations'])
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        return view('web.home', ['latestNews' => $latestNews]);
    }

    /**
     * "/" on the front office goes to the default language. On the back office host (when the hosts are split)
     * it goes to the admin home, or to the login page when signed out.
     */
    public function redirectToDefault(Request $request): RedirectResponse
    {
        if (Surface::isAdmin($request)) {
            return redirect(Auth::check() ? '/admin' : '/login');
        }

        $code = Language::defaultCode();

        return redirect('/'.$code);
    }
}
