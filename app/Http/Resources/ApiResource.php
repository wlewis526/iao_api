<?php

namespace App\Http\Resources;

use App\Helpers\ApiResponseMeta;
use App\Helpers\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResource extends JsonResource
{
    use ApiResponseTrait;
    public function __construct($request, ApiResponseMeta $apiResponseMeta = null)
    {
        parent::__construct($request);
        $this->setApiResponseMeta($apiResponseMeta ?? new ApiResponseMeta(code: 1));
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
