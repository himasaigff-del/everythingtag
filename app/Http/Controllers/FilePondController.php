<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class FilePondController extends Controller
{
    /**
     * Accept an uploaded file from FilePond and store it temporarily.
     * FilePond expects the endpoint to return a plain-text serverId (we'll use the stored path).
     */
    public function process(Request $request)
    {
        // FilePond sends 'file' by default
        $file = $request->file('file');

        if (! $file) {
            return response('No file uploaded', 400);
        }

        // Save to storage/app/temp_uploads
        $tmpDir = 'temp_uploads';
        $tmpName = Str::random(40) . '.' . $file->getClientOriginalExtension();

        // storeAs returns path like 'temp_uploads/<tmpName>'
        $path = $file->storeAs($tmpDir, $tmpName);

        // Return the path as plain text (FilePond uses this as serverId)
        return response($path, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Revert (delete) a temp uploaded file. FilePond sends the serverId in the request body.
     */
    public function revert(Request $request)
    {
        $serverId = $request->getContent(); // raw body
        if ($serverId && Storage::exists($serverId)) {
            Storage::delete($serverId);
        }
        return response('', 200);
    }
}
