<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Contact page: company details (editable in the back office) and the enquiry form, saved for the admin to read.
 */
class ContactController extends Controller
{
    public function index(): View
    {
        return view('web.contact.index');
    }

    public function store(Request $request, string $locale): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().,#]*$/'],
            'organization' => ['nullable', 'string', 'max:160'],
            'topic' => ['required', 'in:'.implode(',', ContactMessage::TOPICS)],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => __web('contact.err_name'),
            'email.required' => __web('contact.err_email'),
            'email.email' => __web('contact.err_email'),
            'topic.required' => __web('contact.err_topic'),
            'topic.in' => __web('contact.err_topic'),
            'message.required' => __web('contact.err_message'),
        ]);

        // A hidden field only bots fill in: pretend it worked, store nothing.
        if (trim((string) $request->input('website', '')) === '') {
            ContactMessage::create([
                'name' => $this->clean($data['name']),
                'email' => trim($data['email']),
                'phone' => $this->clean($data['phone'] ?? ''),
                'organization' => $this->clean($data['organization'] ?? ''),
                'topic' => $data['topic'],
                'message' => trim(strip_tags($data['message'])),
                'locale' => $locale,
            ]);
        }

        return redirect(web_url('contact').'#ct-enquiry')->with('contact_sent', true);
    }

    private function clean(string $value): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));

        return $value === '' ? null : $value;
    }
}
