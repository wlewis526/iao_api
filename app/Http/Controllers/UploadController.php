<?php
namespace App\Http\Controllers;

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\UploadCreateRequest;
use App\Http\Resources\Chat\UploadResource;
use App\Models\Upload;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function create(UploadCreateRequest $request)
    {
        $upload = new Upload();
        $upload->fill($request->input());
        $upload->status = Upload::statusNum('in_progress');
        if (!$upload->save()) {
            throw new ChatException("Error creating new upload.");
        }
        return response()->json(['id' => $upload->id, 'chunkSize' => Upload::CHUNK_SIZE]);
    }

    public function show($id)
    {
        return new UploadResource(Upload::findOrFail($id));
    }

    public function uploadChunk(Request $request, $id)
    {
        $upload = Upload::findOrFail($id);
        $range = $request->header('Content-Range');
        if (empty($range) || !preg_match('/bytes (\d+)-(\d+)\/(\d+)/', reset($range), $matches)) {
            //return response()->json(['error' => 'Invalid Content-Range'], 400);
            throw new ChatException("Invalid range.", 400);
        }

        $start = intval($matches[1]);
        $end   = intval($matches[2]);
        $total = intval($matches[3]);

        if ($total !== $upload->total_size) {
            throw new ChatException("Total size mismatch.", 400);
        }

        // Ensure client is sending the correct next chunk
        if ($start !== $upload->uploaded_bytes) {
            throw new ChatException("Offset mismatch. (uploadedBytes: {$upload->uploaded_bytes})", 409);
        }

        // Append chunk to temp file
        $tmpPath = "uploads/tmp/{$upload->upload_token}";
        Storage::append($tmpPath, $request->getContent());

        // Update progress
        $upload->uploaded_bytes = $end + 1;
        $upload->save();

        // Completed?
        $completed = ($upload->uploaded_bytes >= $upload->total_size);

        if ($completed) {
            $upload->status = Upload::statusNum('completed');

            // Move file to final location
            $finalPath = "uploads/final/{$upload->file_name}";
            Storage::move($tmpPath, $finalPath);

            $upload->storage_path = $finalPath;
            $upload->save();
        }

        return new UploadResource($upload);
    }
}
