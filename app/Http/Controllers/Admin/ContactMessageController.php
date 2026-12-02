<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Messages sent from the contact form of the website (admin_menus id 9). Opening a message marks it as read.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'in:'.implode(',', ContactMessage::TOPICS)],
            'unread' => ['nullable', 'boolean'],
        ]);

        $messages = ContactMessage::query()
            ->when($filters['topic'] ?? null, fn ($query, $topic) => $query->where('topic', $topic))
            ->when($filters['unread'] ?? null, fn ($query) => $query->unread())
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like)
                    ->orWhere('organization', 'ilike', $like)
                    ->orWhere('message', 'ilike', $like));
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.contact.messages', ['messages' => $messages, 'unreadCount' => ContactMessage::unread()->count()]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->read_at === null) {
            $message->forceFill(['read_at' => now()])->save();
        }

        Audit::log('view', 'contact', $message->name, $message);

        return view('admin.contact.show', ['message' => $message]);
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        Audit::log('delete', 'contact', $message->name, $message);
        $message->delete();

        return redirect()->route('admin.contact.messages.index')->with('success', __('admin/contact.deleted'));
    }
}
