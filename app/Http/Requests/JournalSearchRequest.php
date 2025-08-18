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

    public function months()
    {
        return $this->explodeArg('DDMonths');
    }

    public function tags()
    {
        return $this->explodeArg('DDTags');
    }
}
