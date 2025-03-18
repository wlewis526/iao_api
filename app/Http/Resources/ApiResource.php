<?php

namespace App\Http\Resources;

use App\Helpers\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResource extends JsonResource
{
    use ApiResponseTrait;

    public function with(Request $request): array
    {
        if ($this->Result === 0) {
            /* if we're returning a resource, assume we want the default "success" response.
             * Had this available as __construct arg #2, but some reflection voodoo with Resource::collection()
             * was causing unexpected numeric values to get passed here.
             */
            $this->initApiResponse(1);
        }
        return $this->withMeta([]);
    }

}
