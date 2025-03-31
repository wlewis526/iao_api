<?php

namespace App\Http\Requests;

class JournalSearchRequest extends SearchRequest
{
    public function years()
    {
        return $this->explodeArg('DDYears');
    }

    public function publishers()
    {
        return $this->explodeArg('DDFam');
    }

    public function quarters()
    {
        return $this->explodeArg('DDQtr');
    }

}
