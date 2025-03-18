<?php
namespace App\Http\Resources;

use App\Helpers\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ApiResourceCollection extends ResourceCollection
{
    use ApiResponseTrait;

    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->Result === 0) {
            $this->initApiResponse(1);
        }

        return $this->withMeta([ 'data' => parent::toArray($request) ] );
    }
}
