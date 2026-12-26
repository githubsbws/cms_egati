<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\CareerCategoryController;
use App\Http\Controllers\Admin\CareerDocumentController;
use App\Http\Controllers\Admin\CareerJobController;
use App\Http\Controllers\Admin\CareerReportController;
use App\Http\Controllers\Admin\EditorImageController;
use App\Http\Controllers\Admin\EventBannerController;
use App\Http\Controllers\Admin\HomeAgencyController;
use App\Http\Controllers\Admin\HomeBlockController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\NewsApprovalController;
use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\NewsPreviewController;
use App\Http\Controllers\Admin\OrgChartController;
use App\Http\Controllers\Admin\OrgGroupController;
use App\Http\Controllers\Admin\OrgMemberController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProcurementExportController;
use App\Http\Controllers\Admin\ProcurementLookupController;
use App\Http\Controllers\Admin\ProcurementRecordController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\RatingAgencyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web\AboutController;
use App\Http\Controllers\Web\BusinessController as WebBusinessController;
use App\Http\Controllers\Web\CareerDocumentController as WebCareerDocumentController;
use App\Http\Controllers\Web\CareersController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\DocumentsController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\NewsController;
use App\Http\Controllers\Web\PdpaController;
use App\Http\Controllers\Web\ProcurementController;
use App\Http\Controllers\Web\SeoController;
use App\Http\Controllers\Web\SitemapController;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

// The front office and the back office can use different hosts (WEB_HOST / ADMIN_HOST in .env, see App\Helpers\Surface).
// 'surface:admin' and 'surface:web' answer 404 on the other host; 'surface:any' is for the URLs both hosts have (/, robots.txt, sitemap.xml),
// where the controller does what the host needs. With the split off the middleware does nothing.
Route::get('/', [HomeController::class, 'redirectToDefault'])->middleware('surface:any')->name('web.root');

Route::middleware(['surface:admin', 'guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['surface:admin', 'auth'])->name('logout');

Route::prefix('admin')->middleware(['surface:admin', 'auth'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.home');

    // Own profile and password: any signed-in user, no menu permission
    Route::prefix('profile')->name('admin.profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
    });

    // Image upload used by the rich text editor in any admin form
    Route::post('/editor/image', EditorImageController::class)->middleware('throttle:60,1')->name('admin.editor.image');

    // SEO settings (admin_menus id 5)
    Route::prefix('settings/seo')->name('admin.settings.seo.')->middleware('menu.permission:5')->group(function () {
        Route::get('/', [HomeBlockController::class, 'edit'])->defaults('section', 'seo')->name('edit');
        Route::put('/', [HomeBlockController::class, 'update'])->defaults('section', 'seo')->name('update');
    });
    // Cookie consent banner (admin_menus id 5)
    Route::prefix('settings/cookie-consent')->name('admin.settings.cookie.')->middleware('menu.permission:5')->group(function () {
        Route::get('/', [HomeBlockController::class, 'edit'])->defaults('section', 'cookie_consent')->name('edit');
        Route::put('/', [HomeBlockController::class, 'update'])->defaults('section', 'cookie_consent')->name('update');
    });
    // Privacy terms page (PDPA), shown at /{locale}/pdpa-term (admin_menus id 5)
    Route::prefix('settings/pdpa-term')->name('admin.settings.pdpa.')->middleware('menu.permission:5')->group(function () {
        Route::get('/', [HomeBlockController::class, 'edit'])->defaults('section', 'pdpa')->name('edit');
        Route::put('/', [HomeBlockController::class, 'update'])->defaults('section', 'pdpa')->name('update');
    });
    // Website languages: only users who can see the settings menu (admin_menus id 5)
    Route::prefix('settings/language')->name('admin.settings.language.')->middleware('menu.permission:5')->where(['language' => '[a-z]{2,3}'])->group(function () {
        Route::get('/', [LanguageController::class, 'index'])->name('index');
        Route::get('/create', [LanguageController::class, 'create'])->name('create');
        Route::post('/', [LanguageController::class, 'store'])->name('store');
        Route::get('/{language}/edit', [LanguageController::class, 'edit'])->name('edit');
        Route::put('/{language}', [LanguageController::class, 'update'])->name('update');
        Route::delete('/{language}', [LanguageController::class, 'destroy'])->name('destroy');
        Route::get('/{language}/strings', [LanguageController::class, 'strings'])->name('strings');
        Route::put('/{language}/strings', [LanguageController::class, 'saveStrings'])->name('strings.save');
        Route::post('/{language}/strings/upload', [LanguageController::class, 'uploadStrings'])->name('strings.upload');
        Route::get('/{language}/download', [LanguageController::class, 'download'])->name('download');
    });
    // Published documents (admin_menus id 13): credit ratings, financial statements, annual reports
    Route::prefix('documents')->name('admin.documents.')->middleware('menu.permission:13')->group(function () {
        // The credit rating companies (M10-04)
        Route::prefix('agencies')->name('agencies.')->group(function () {
            Route::get('/', [RatingAgencyController::class, 'index'])->name('index');
            Route::post('/', [RatingAgencyController::class, 'store'])->name('store');
            Route::put('/{agency}', [RatingAgencyController::class, 'update'])->name('update');
            Route::delete('/{agency}', [RatingAgencyController::class, 'destroy'])->name('destroy');
        });
        foreach (['credit', 'finance', 'annual'] as $type) {
            Route::prefix($type)->name("{$type}.")->group(function () use ($type) {
                $r = fn (Illuminate\Routing\Route $route) => $route->defaults('type', $type);
                $r(Route::get('/', [PublicationController::class, 'index'])->name('index'));
                $r(Route::get('/create', [PublicationController::class, 'create'])->name('create'));
                $r(Route::post('/', [PublicationController::class, 'store'])->name('store'));
                $r(Route::get('/{publication}/edit', [PublicationController::class, 'edit'])->name('edit'));
                $r(Route::put('/{publication}', [PublicationController::class, 'update'])->name('update'));
                $r(Route::delete('/{publication}', [PublicationController::class, 'destroy'])->name('destroy'));
            });
        }
    });
    // Recruitment notices (admin_menus id 14): positions with their documents, job families
    Route::prefix('careers')->name('admin.careers.')->middleware('menu.permission:14')->group(function () {
        Route::prefix('jobs')->name('jobs.')->group(function () {
            Route::get('/', [CareerJobController::class, 'index'])->name('index');
            Route::get('/create', [CareerJobController::class, 'create'])->name('create');
            Route::post('/', [CareerJobController::class, 'store'])->name('store');
            Route::get('/{job}/edit', [CareerJobController::class, 'edit'])->name('edit');
            Route::put('/{job}', [CareerJobController::class, 'update'])->name('update');
            Route::delete('/{job}', [CareerJobController::class, 'destroy'])->name('destroy');
            Route::post('/{job}/documents', [CareerDocumentController::class, 'store'])->name('documents.store');
            Route::post('/{job}/reset-downloads', [CareerJobController::class, 'resetDownloads'])->name('reset_downloads');
        });
        Route::get('/report', CareerReportController::class)->name('report');
        Route::delete('/documents/{document}', [CareerDocumentController::class, 'destroy'])->name('documents.destroy');
        Route::post('/documents/{document}/move', [CareerDocumentController::class, 'move'])->name('documents.move');
        Route::post('/documents/{document}/reset-downloads', [CareerDocumentController::class, 'resetDownloads'])->name('documents.reset_downloads');
        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [CareerCategoryController::class, 'index'])->name('index');
            Route::post('/', [CareerCategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CareerCategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [CareerCategoryController::class, 'destroy'])->name('destroy');
        });
    });
    // Homepage (admin_menus id 2): event banner, hero video, careers banner, video presentation, related agencies
    Route::prefix('content')->name('admin.content.')->middleware('menu.permission:2')->group(function () {
        // Event banner of the home page (announcement image shown before the home page)
        Route::prefix('event-banner')->name('event_banner.')->group(function () {
            Route::get('/', [EventBannerController::class, 'edit'])->name('edit');
            Route::put('/', [EventBannerController::class, 'update'])->name('update');
        });
        foreach (['hero', 'story', 'presentation', 'careers_banner'] as $section) {
            Route::prefix($section)->name("{$section}.")->group(function () use ($section) {
                Route::get('/', [HomeBlockController::class, 'edit'])->defaults('section', $section)->name('edit');
                Route::put('/', [HomeBlockController::class, 'update'])->defaults('section', $section)->name('update');
            });
        }
        Route::prefix('agencies')->name('agencies.')->group(function () {
            Route::get('/', [HomeAgencyController::class, 'index'])->name('index');
            Route::get('/create', [HomeAgencyController::class, 'create'])->name('create');
            Route::post('/', [HomeAgencyController::class, 'store'])->name('store');
            Route::get('/{agency}/edit', [HomeAgencyController::class, 'edit'])->name('edit');
            Route::put('/{agency}', [HomeAgencyController::class, 'update'])->name('update');
            Route::delete('/{agency}', [HomeAgencyController::class, 'destroy'])->name('destroy');
            Route::patch('/{agency}/toggle', [HomeAgencyController::class, 'toggle'])->name('toggle');
            Route::post('/{agency}/move', [HomeAgencyController::class, 'move'])->name('move');
        });
    });
    // About the company (admin_menus id 11): the texts of the /about page, edited with the same blocks engine as the home content
    Route::prefix('about')->name('admin.about.')->middleware('menu.permission:11')->group(function () {
        foreach (['background', 'journey', 'purpose', 'values', 'governance', 'csr'] as $page) {
            Route::prefix($page)->name("{$page}.")->group(function () use ($page) {
                Route::get('/', [HomeBlockController::class, 'edit'])->defaults('section', "about_{$page}")->name('edit');
                Route::put('/', [HomeBlockController::class, 'update'])->defaults('section', "about_{$page}")->name('update');
            });
        }
    });
    // Audit log (admin_menus id 6): read only
    Route::prefix('audit')->name('admin.audit.')->middleware('menu.permission:6')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
        Route::get('/{log}', [AuditLogController::class, 'show'])->whereNumber('log')->name('show');
    });
    // Our business (admin_menus id 12)
    Route::prefix('business')->name('admin.business.')->middleware('menu.permission:12')->group(function () {
        Route::get('/', [BusinessController::class, 'index'])->name('index');
        Route::get('/create', [BusinessController::class, 'create'])->name('create');
        Route::post('/', [BusinessController::class, 'store'])->name('store');
        Route::get('/{business}/edit', [BusinessController::class, 'edit'])->name('edit');
        Route::put('/{business}', [BusinessController::class, 'update'])->name('update');
        Route::delete('/{business}', [BusinessController::class, 'destroy'])->name('destroy');
        Route::patch('/{business}/toggle', [BusinessController::class, 'toggle'])->name('toggle');
        Route::post('/{business}/move', [BusinessController::class, 'move'])->name('move');
    });
    // Contact (admin_menus id 9): the company details and the complaint email of the contact page
    Route::prefix('contact')->name('admin.contact.')->middleware('menu.permission:9')->group(function () {
        Route::get('/info', [HomeBlockController::class, 'edit'])->defaults('section', 'contact_info')->name('info.edit');
        Route::put('/info', [HomeBlockController::class, 'update'])->defaults('section', 'contact_info')->name('info.update');
    });
    // Organization: board + committees, management team, structure chart (admin_menus id 15)
    Route::prefix('organization')->name('admin.organization.')->middleware('menu.permission:15')->group(function () {
        foreach (['board', 'management'] as $section) {
            Route::prefix($section)->name("{$section}.")->group(function () use ($section) {
                $r = fn (Illuminate\Routing\Route $route) => $route->defaults('section', $section);
                $r(Route::get('/', [OrgMemberController::class, 'index'])->name('index'));
                $r(Route::get('/members/create', [OrgMemberController::class, 'create'])->name('members.create'));
                $r(Route::post('/members', [OrgMemberController::class, 'store'])->name('members.store'));
                $r(Route::get('/members/{member}/edit', [OrgMemberController::class, 'edit'])->name('members.edit'));
                $r(Route::put('/members/{member}', [OrgMemberController::class, 'update'])->name('members.update'));
                $r(Route::delete('/members/{member}', [OrgMemberController::class, 'destroy'])->name('members.destroy'));
                $r(Route::post('/members/{member}/move', [OrgMemberController::class, 'move'])->name('members.move'));
                $r(Route::get('/groups/create', [OrgGroupController::class, 'create'])->name('groups.create'));
                $r(Route::post('/groups', [OrgGroupController::class, 'store'])->name('groups.store'));
                $r(Route::get('/groups/{group}/edit', [OrgGroupController::class, 'edit'])->name('groups.edit'));
                $r(Route::put('/groups/{group}', [OrgGroupController::class, 'update'])->name('groups.update'));
                $r(Route::patch('/groups/{group}/toggle', [OrgGroupController::class, 'toggle'])->name('groups.toggle'));
                $r(Route::delete('/groups/{group}', [OrgGroupController::class, 'destroy'])->name('groups.destroy'));
            });
        }
        Route::get('/chart', [OrgChartController::class, 'index'])->name('chart.index');
        Route::post('/chart/{language}', [OrgChartController::class, 'store'])->where('language', '[a-z]{2,3}')->name('chart.store');
        Route::delete('/chart/{language}', [OrgChartController::class, 'destroy'])->where('language', '[a-z]{2,3}')->name('chart.destroy');
    });
    // Procurement (admin_menus id 7): five record types, master lists, vendors.
    // Every page needs the permission of menu 7, except the award notices of the requesting units (winner-out, M07-05):
    // any group member can open those, and sees only the records they created (ProcurementRecord::visibleTo).
    Route::prefix('procurement')->name('admin.procurement.')->group(function () {
        foreach (['plan' => 'plan', 'price' => 'price', 'notice' => 'notice', 'winner-in' => 'winner_in', 'winner-out' => 'winner_out'] as $segment => $type) {
            $access = $type === 'winner_out' ? 'menu.permission:7,procurement_winner_out' : 'menu.permission:7';
            Route::prefix($segment)->name("{$type}.")->middleware($access)->group(function () use ($type) {
                $r = fn (Illuminate\Routing\Route $route) => $route->defaults('type', $type);
                $r(Route::get('/', [ProcurementRecordController::class, 'index'])->name('index'));
                if ($type !== 'notice') {
                    $r(Route::get('/export', ProcurementExportController::class)->name('export'));
                }
                $r(Route::get('/create', [ProcurementRecordController::class, 'create'])->name('create'));
                $r(Route::post('/', [ProcurementRecordController::class, 'store'])->name('store'));
                $r(Route::get('/{record}/edit', [ProcurementRecordController::class, 'edit'])->name('edit'));
                $r(Route::put('/{record}', [ProcurementRecordController::class, 'update'])->name('update'));
                $r(Route::delete('/{record}', [ProcurementRecordController::class, 'destroy'])->name('destroy'));
            });
        }

        // The three choice lists, one page each
        foreach (['agencies' => 'agency', 'work-types' => 'work_type', 'methods' => 'method'] as $segment => $kind) {
            Route::prefix($segment)->name("{$kind}.")->middleware('menu.permission:7')->group(function () use ($kind) {
                $r = fn (Illuminate\Routing\Route $route) => $route->defaults('kind', $kind);
                $r(Route::get('/', [ProcurementLookupController::class, 'index'])->name('index'));
                $r(Route::post('/', [ProcurementLookupController::class, 'store'])->name('store'));
                $r(Route::put('/{id}', [ProcurementLookupController::class, 'update'])->whereNumber('id')->name('update'));
                $r(Route::delete('/{id}', [ProcurementLookupController::class, 'destroy'])->whereNumber('id')->name('destroy'));
            });
        }

    });
    // News management: only users who can see the news menu (admin_menus id 8)
    Route::prefix('news')->name('admin.news.')->middleware('menu.permission:8')->group(function () {
        // Categories first so "category" is never read as a {post}
        Route::prefix('category')->name('category.')->group(function () {
            Route::get('/', [NewsCategoryController::class, 'index'])->name('index');
            Route::get('/create', [NewsCategoryController::class, 'create'])->name('create');
            Route::post('/', [NewsCategoryController::class, 'store'])->name('store');
            Route::get('/{category}/edit', [NewsCategoryController::class, 'edit'])->name('edit');
            Route::put('/{category}', [NewsCategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [NewsCategoryController::class, 'destroy'])->name('destroy');
        });
        Route::get('/', [AdminNewsController::class, 'index'])->name('index');
        Route::get('/create', [AdminNewsController::class, 'create'])->name('create');
        Route::post('/', [AdminNewsController::class, 'store'])->name('store');
        Route::get('/{post}/edit', [AdminNewsController::class, 'edit'])->name('edit');
        Route::put('/{post}', [AdminNewsController::class, 'update'])->name('update');
        Route::delete('/{post}', [AdminNewsController::class, 'destroy'])->name('destroy');
        Route::post('/{post}/withdraw', [AdminNewsController::class, 'withdraw'])->name('withdraw');
    });
    // News approval (admin_menus id 16): the queue of news sent for approval. Approve publishes, reject sends it back with a reason
    Route::prefix('news/approvals')->name('admin.news.approvals.')->middleware('menu.permission:16')->group(function () {
        Route::get('/', [NewsApprovalController::class, 'index'])->name('index');
        Route::post('/{post}/approve', [NewsApprovalController::class, 'approve'])->name('approve');
        Route::post('/{post}/reject', [NewsApprovalController::class, 'reject'])->name('reject');
    });
    // News preview: for the news menu and the approve menu (checked in the controller)
    Route::get('/news/{post}/preview/{locale?}', [NewsPreviewController::class, 'show'])->where('locale', '[a-z]{2,3}')->name('admin.news.preview');
    // Permission pages: only users who can see the permission menu (admin_menus id 10)
    Route::prefix('permission')->middleware('menu.permission:10')->group(function () {
        Route::get('/group', [PermissionController::class, 'adminGroup'])->name('admin.permission.group');
        Route::post('/group', [PermissionController::class, 'storeAdminGroup'])->name('admin.permission.group.store');
        Route::get('/group/{adminGroup}/edit', [PermissionController::class, 'editAdminGroup'])->name('admin.permission.group.edit');
        Route::put('/group/{adminGroup}', [PermissionController::class, 'updateAdminGroup'])->name('admin.permission.group.update');
        Route::delete('/group/{adminGroup}', [PermissionController::class, 'destroyAdminGroup'])->name('admin.permission.group.destroy');
        Route::put('/group/{adminGroup}/permission', [PermissionController::class, 'updateAdminGroupPermission'])->name('admin.permission.group.permission.update');
        Route::get('/user', [PermissionController::class, 'adminUser'])->name('admin.permission.user');
        Route::post('/user', [PermissionController::class, 'storeAdminUser'])->name('admin.permission.user.store');
        Route::get('/user/{user}/edit', [PermissionController::class, 'editAdminUser'])->name('admin.permission.user.edit');
        Route::put('/user/{user}', [PermissionController::class, 'updateAdminUser'])->name('admin.permission.user.update');
        Route::put('/user/{user}/cancel', [PermissionController::class, 'cancelAdminUserPermission'])->name('admin.permission.user.cancel');
    });
});

Route::get('/lang/{locale}', LocaleController::class)->whereIn('locale', SetAdminLocale::SUPPORTED)->middleware(['surface:admin', 'throttle:30,1'])->name('lang.switch');

// Search engines: generated from the SEO settings and what is published (the back office host gets "Disallow: /" and no sitemap)
Route::get('/robots.txt', [SeoController::class, 'robots'])->middleware('surface:any')->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->middleware('surface:any')->name('seo.sitemap');

// Front office: keep last so fixed paths (login, admin, lang) win. The locale must be an active language, checked in SetWebLocale.
Route::prefix('{locale}')
    ->where(['locale' => '[a-z]{2,3}'])
    ->middleware(['surface:web', 'web.locale'])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('web.home');
        Route::get('/about', [AboutController::class, 'index'])->name('web.about');
        Route::get('/about/governance', [AboutController::class, 'governance'])->name('web.about.governance');
        Route::get('/about/csr', [AboutController::class, 'csr'])->name('web.about.csr');
        Route::get('/about/board', [AboutController::class, 'board'])->name('web.about.board');
        Route::get('/about/management', [AboutController::class, 'management'])->name('web.about.management');
        Route::get('/about/structure', [AboutController::class, 'structure'])->name('web.about.structure');
        Route::get('/business', [WebBusinessController::class, 'index'])->name('web.business');
        Route::get('/business/{slug}', [WebBusinessController::class, 'show'])->name('web.business.show');
        Route::get('/contact', [ContactController::class, 'index'])->name('web.contact');
        Route::get('/procurement', [ProcurementController::class, 'index'])->name('web.procurement');
        Route::get('/documents', [DocumentsController::class, 'index'])->name('web.documents');
        Route::get('/documents/{type}', [DocumentsController::class, 'show'])->whereIn('type', ['credit', 'finance', 'annual'])->name('web.documents.show');
        Route::get('/careers', [CareersController::class, 'index'])->name('web.careers');
        Route::get('/careers/{slug}', [CareersController::class, 'show'])->name('web.careers.show');
        Route::get('/careers/documents/{document}', WebCareerDocumentController::class)->whereNumber('document')->middleware('throttle:60,1')->name('web.careers.document');
        Route::get('/sitemap', [SitemapController::class, 'index'])->name('web.sitemap');
        Route::get('/pdpa-term', [PdpaController::class, 'index'])->name('web.pdpa');
        Route::get('/news', [NewsController::class, 'index'])->name('web.news.index');
        Route::get('/news/videos', [NewsController::class, 'videos'])->name('web.news.videos');
        Route::get('/news/{slug}', [NewsController::class, 'show'])->name('web.news.show');
    });
