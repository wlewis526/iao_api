<?php
namespace App\Services;

class AttachmentService
{
    public function upload($file) : string
    {
        $newName = "" . time() . "_" . rand(1000000, 9999999) . "." . $file->getClientOriginalExtension();
        $uploadToDir = public_path('uploads');
        $file->move($uploadToDir, $newName);

        $url = url("uploads/{$newName}");
        return $url;
    }
}
