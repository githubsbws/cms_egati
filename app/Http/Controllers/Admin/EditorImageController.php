<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\PermissionHelper;
use App\Helpers\UploadHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Image upload for the rich text editor (TinyMCE). Returns {"location": "/storage/..."}.
 * The "feature" decides the folder (news/2026/11/...), so each module keeps its own images.
 */
class EditorImageController extends Controller
{
    /**
     * Features allowed to upload through the editor, with the admin menu (admin_menus.id) the user must be allowed to see.
     * Add a feature here when a new module uses TinyMCE.
     */
    private const FEATURES = ['news' => 8];

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'feature' => ['required', 'in:'.implode(',', array_keys(self::FEATURES))],
        ]);
        abort_unless(PermissionHelper::canMenu(self::FEATURES[$data['feature']]), 403);

        $path = UploadHelper::store($data['file'], $data['feature']);

        return response()->json(['location' => '/storage/'.$path]);
    }
}
