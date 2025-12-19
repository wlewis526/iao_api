<?php
namespace App\Services;

/*
 * Utility class for finding CE data and transaction records.
 */

use App\Models\WpPost;
use Illuminate\Support\Facades\Auth;

class ProfileTabService
{

    /*
     * This is for transactions, CE data, and anything else that follows the same pattern:
     *
     * Each element is a row in wp_posts
     * elements are related to wp_users by wp_postmeta "member_id" -> wp_user user_login
     */
    public function getPostsAboutMember(string $post_type, array $meta_keys, $member_id = null)
    {
        if ($member_id == null) {
            $member_id = Auth::user()?->wp_user_login;
        }
        return WpPost::published()->where('post_type', $post_type)
            ->whereHas('wpMetas', function ($hasMetaQuery) use ($member_id) {
                $hasMetaQuery->where('meta_key', 'member_id')->where('meta_value', $member_id);
            })
            ->with(['wpMetas' => function($withMetasQuery) use ($meta_keys) {
                if (count($meta_keys) > 0) {
                    $withMetasQuery->whereIn('meta_key', $meta_keys);
                }
            }])->get();
    }
}
