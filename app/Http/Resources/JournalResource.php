<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class JournalResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'NAME' => $this->name,
            'DESC' => $this->description,
            'PATH' => $this->url(),
            'FAM' => $this->publisher,
            'YEAR' => $this->journal_year,
            'QT' => $this->journal_quarter,
            'EXC' => $this->excerpt,
        ];
    }
}
