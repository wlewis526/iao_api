<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ContinuingEdResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rawDate = $this->getMeta('course_date');
        try {
            $formattedDate = Carbon::createFromFormat("Ymd", $rawDate)->format('Y-m-d');
        } catch (\Exception $ex) {
            $formattedDate = null;
        }
        $rawHours = $this->getMeta('hours');
        $formattedHours = number_format(floatval($rawHours), 2, '.', '');
        $category = $this->getMeta('category_number') . ' - ' . $this->getMeta('category');

        return [
            'DT' => $formattedDate,
            'TT' => $this->getMeta('title'),
            'HRS' => $formattedHours,
            'INS' => $this->getMeta('instructor'),
            'CAT' => $category,
            'SPO' => $this->getMeta('sponsor'),
        ];
    }
}
