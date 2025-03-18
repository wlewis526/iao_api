<?php

namespace App\Models;

class GformEntry extends AbstractWpModel
{
    protected $table = "wp_gf_entry";
    protected $primaryKey = "id";
    protected $metaModel = "GformEntryMeta";
    protected $metaForeignKey = "entry_id";

    public $timestamps = true;

    const CREATED_AT = 'date_created';
    const UPDATED_AT = 'date_updated';

    protected $fillable = [
        'form_id', 'post_id', 'ip', 'source_url', 'user_agent',
        'currency', 'payment_status', 'payment_date', 'payment_amount', 'payment_method', 'transaction_id', 'is_fulfilled',
        'created_by', 'transaction_type', 'status', 'source_id'
    ];
}
