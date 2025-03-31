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

    //Removed source_id because the backup DB is from an older version of GravityForms that doesn't have it
    protected $fillable = [
        'form_id', 'post_id', 'ip', 'source_url', 'user_agent',
        'currency', 'payment_status', 'payment_date', 'payment_amount', 'payment_method', 'transaction_id', 'is_fulfilled',
        'created_by', 'transaction_type', 'status', //'source_id'
    ];

    public static function createWithDefaults($request, $form_id, $wpUser = null) : GformEntry
    {
        if ($wpUser == null) {
            $wpUser = WpUser::current();
        }
        return new GformEntry([
            'form_id' => $form_id,
            'post_id' => null,
            'ip' => $request->ip(),
            'source_url' => $request->url(),
            'user_agent' => $request->userAgent(),
            'currency' => 'USD',
            'payment_status' => null,
            'payment_date' => null,
            'payment_amount' => null,
            'payment_method' => null,
            'transaction_id' => null,
            'is_fulfilled' => null,
            'created_by' => $wpUser?->ID,
            'transaction_type' => null,
            'status' => 'active',
            //'source_id' => null,
        ]);
    }
}
