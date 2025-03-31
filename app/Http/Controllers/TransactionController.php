<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\TransactionCollection;
use App\Services\ProfileTabService;

/*
 * This is how we load the data for the profile tab in wp-content/themes/IAO-2024/shortcodes/transactions.php
 *
function transaction_history_shortcode2() {
    $current_user = wp_get_current_user();
    $args = [
        'numberposts' => -1,
        'post_type' => 'ledger_data',
        'meta_key' => 'member_id',
        'meta_value' => $current_user->user_login
    ];
    $tx = get_posts($args);
    $open_div_transaction = '<figure class="wp-block-table is-style-stripes sortable"><table width="100%" class="has-fixed-layout dataTable no-footer"><thead><tr><td>Date</td><td>Type</td><td>Amount</td><td>Transaction Id</td><td>Account</td><td>Action</td></tr></thead><tbody>';
    foreach ($tx as $transaction) {
        $open_div_transaction .= '<tr><td>' .
            get_field('transaction_date', $transaction->ID) . '</td><td>' .
            get_field('type', $transaction->ID) . '</td><td>' .
            get_field('amount', $transaction->ID) . '</td><td>' .
            get_field('transaction_id', $transaction->ID) . '</td><td>' .
            get_field('account', $transaction->ID) . '</td><td>' .
            get_field('action', $transaction->ID) .
            '</td></tr>';
    }
    $open_div_transaction .= '</tbody></table></figure>';
    return $open_div_transaction;

}
 */

// TODO: Bring up w/ Nelson: This is returning a "debit" and "credit" action that cancel each other out for every payment.
//  iaortho.org seems to work like this too.
class TransactionController extends Controller
{
    public function readTransHist(ProfileTabService $service)
    {
        $posts = $service->getPostsAboutMember('ledger_data', [
            'member_id',
            'transaction_date',
            'type',
            'amount',
            'account',
            //'action', //not used in resource, but it's used on the site so we might want it
            'transaction_id',
        ]);
        if ($posts->count() < 1) {
            return new ApiResponse(2);
        }
        return new TransactionCollection($posts);
    }
}
