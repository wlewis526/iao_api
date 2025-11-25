<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        /*
         * TODO: Hoping we can skip message_type message_id and as none of them appear to be used
         */
        return [
            'id' => $this->id,
            'file_url' => $this->file_url,
            'uploaded_at' => $this->created_at,
        ];
    }
}
