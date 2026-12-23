<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * News waiting for approval (M09). The route middleware limits it to groups with the "approve news" menu.
 * Changes go through the model, so the audit log records the status change and who made it.
 */
class NewsApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.news.approvals', [
            'posts' => Post::query()->where('status', 'pending')->with(['translations', 'category.translations', 'creator'])->orderBy('submitted_at')->orderBy('id')->get(),
            'defaultLocale' => Language::defaultCode(),
        ]);
    }

    /**
     * Publish: on the date the writer chose (a future date schedules it), else now.
     */
    public function approve(Request $request, Post $post): RedirectResponse
    {
        if ($post->isPending()) {
            $post->update([
                'status' => 'published',
                'published_at' => $post->published_at ?? now(),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'reject_reason' => null,
            ]);
        }

        return redirect()->route('admin.news.approvals.index')->with('success', __('admin/news.approved'));
    }

    /**
     * Send back to the writer as a draft, with the reason.
     */
    public function reject(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:1000']]);

        if ($post->isPending()) {
            $post->update([
                'status' => 'draft',
                'submitted_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'reject_reason' => trim(strip_tags($data['reject_reason'])),
            ]);
        }

        return redirect()->route('admin.news.approvals.index')->with('success', __('admin/news.rejected'));
    }
}
