<?php

namespace App\Http\Resources;

use App\Helpers\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResource extends JsonResource
{
    use ApiResponseTrait;
    public function __construct($request, $meta = null)
    {
        parent::__construct($request);
        $this->setApiResponseMeta($meta);
    }


    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->withMeta(parent::toArray($request));
    }
}
