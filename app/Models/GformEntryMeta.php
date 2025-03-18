<?php
namespace App\Models;

class GformEntryMeta extends AbstractWpModel
{
    protected $table = "wp_gf_entry_meta";
    protected $primaryKey = "id";

    protected $fillable = [ "form_id", "entry_id", "meta_key", "meta_value", "item_index", ];


    public function gformEntry()
    {
        return $this->belongsTo(GformEntry::class, 'entry_id', 'id');
    }
}
