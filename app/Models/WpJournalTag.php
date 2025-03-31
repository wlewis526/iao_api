<?php
namespace App\Models;

class WpJournalTag extends AbstractWpModel
{
    protected $table = "iaojo_journal_tags";

    protected $fillable = [ 'journal_id', 'value' ];


    public function journal()
    {
        return $this->belongsTo(WpJournal::class, 'journal_id', 'id');
    }
}
