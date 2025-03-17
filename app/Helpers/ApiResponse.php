<?php
namespace App\Helpers;

use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ApiResponse extends Response
{
    use ApiResponseTrait;

    /*
     *
     */
    public function __construct($meta = null, $data = [])
    {
        $this->setApiResponseMeta($meta);
        parent::__construct(json_encode($this->withMeta($data)));
    }
}
