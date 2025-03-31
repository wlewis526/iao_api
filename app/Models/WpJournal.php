<?php

namespace App\Models;
use Illuminate\Database\Eloquent\SoftDeletes;

class WpJournal extends AbstractWpModel
{
    CONST STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;

    use SoftDeletes;    //I wrote this table, so it's got a deleted_at!

    protected $table = 'iaojo_journals';
    protected $metaModel = "WpJournalTag";
    protected $metaForeignKey = "journal_id";

    public $timestamps = true;

    public function url()
    {
        $baseUrl = env('IAO_JOURNAL_BASE_URL');
        if (!str_ends_with($baseUrl, "/")) {
            $baseUrl .= "/";
        }
        return $baseUrl . $this->file_path;
    }
}
