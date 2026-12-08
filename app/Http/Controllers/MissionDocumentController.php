<?php

namespace App\Http\Controllers;

use App\Models\MissionDocument;
use Illuminate\Support\Facades\Storage;

class MissionDocumentController extends Controller
{
    public function __invoke(MissionDocument $document)
    {
        // The displacement details are available to authenticated portal users.
        $disk = Storage::disk('public');
        abort_unless($disk->exists($document->file_path), 404);
        $name = basename($document->original_name ?: $document->file_path);

        return request()->boolean('download')
            ? $disk->download($document->file_path, $name)
            : $disk->response($document->file_path, $name, ['Content-Type' => $document->mime_type ?: 'application/octet-stream']);
    }
}
