<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransactionResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rawDate = $this->getMeta('transaction_date');
        try {
            $formattedDate = Carbon::createFromFormat("Y-m-d H:i:s", $rawDate)->format('Y-m-d');
        } catch (\Exception $ex) {
            $formattedDate = null;
        }
        $rawAmount = $this->getMeta('amount');
        $formattedAmount = number_format(floatval($rawAmount), 2, '.', '');

        return [
            'DT' => $formattedDate,
            'Type' => $this->getMeta('type'),
            'Amount' => $formattedAmount,
            'TID' => $this->getMeta('transaction_id'),
            'Account' => $this->getMeta('account'),
            //'Action' => $this->getMeta('action'), //if adding this back, be sure to uncomment this in controller too
        ];
    }
}
