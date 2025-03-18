<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\ContinuingEdRequest;
use App\Http\Resources\ContinuingEdCollection;
use App\Models\GformEntry;
use App\Models\GformEntryMeta;
use App\Models\WpUser;
use App\Services\ProfileTabService;
use Illuminate\Support\Facades\DB;

/*
 * This is how we load the data for the profile tab in wp-content/themes/IAO-2024/shortcodes/ce.php
 *
function ce_shortcode2(){
    $current_user = wp_get_current_user();
    $args = [
        'numberposts' => -1,
        'post_type' => 'ce_data',
        'meta_key' => 'member_id',
        'meta_value' => $current_user->user_login
    ];
    $ce = get_posts($args);


    $open_div_ce = '<figure class="wp-block-table is-style-stripes sortable "><table width="100%" class="has-fixed-layout dataTable no-footer"><thead><tr><td >Title</td><td>Hours</td><td>Instructor</td><td>Date</td><td>Category</td><td>Sponsor</td></tr></thead><tbody>';
    foreach ($ce as $course) {
        $open_div_ce .= '<tr><td>' .
            get_field('title', $course->ID) . '</td><td>' .
            get_field('hours', $course->ID) . '</td><td>' .
            get_field('instructor', $course->ID) . '</td><td>' .
            get_field('course_date', $course->ID) . '</td><td>' .
            get_field('category_number', $course->ID) . ' - ' .
            get_field('category', $course->ID) . '</td><td>' .
            get_field('sponsor', $course->ID) . '</td></tr>';
    }
    $open_div_ce .= '</tbody></table></figure>';
    return $open_div_ce
}
 */
class ContinuingEdController extends Controller
{
    public function readCEHist(ProfileTabService $service)
    {
        $posts = $service->getPostsAboutMember('ce_data', [
            'title',
            'hours',
            'instructor',
            'course_date',
            'category_number',
            'category',
            'sponsor',
        ]);
        return new ContinuingEdCollection($posts);
    }

    /*
     * CE submission form. Take submitted date and dump it straight into the WP DB as a "fake" GravityForms entry.
     */
    public function submitCE(ContinuingEdRequest $request)
    {
        $wpUser = WpUser::current();
        $entry = new GformEntry([
            'form_id' => env('IAO_CE_FORM_ID'),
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
            'created_by' => $wpUser->ID,
            'transaction_type' => null,
            'status' => 'active',
            'source_id' => null,
        ]);
        //This is a nested array. The form on iaortho.org can take multiple courses at once.
        $courseData = serialize([[
            'Course Title' => $request->get('TT'),
            'Subject Code' => $request->get('CAT'),
            'Hours' => $request->get('HRS'),
            'Instructor' => $request->get('INS'),
            'Date' => $request->get('DT'),
        ]]);
        /*
         * These have to be defined in .env. GravityFroms wp_gf_entry_meta uses numeric meta_keys
         */
        $metaData = [
            'IAO_CE_FIELD_FIRST_NAME' => $wpUser->getMeta('first_name'),
            'IAO_CE_FIELD_LAST_NAME' => $wpUser->getMeta('last_name'),
            'IAO_CE_FIELD_EMAIL' => $wpUser->user_email,
            'IAO_CE_FIELD_MEMBER_ID' => $wpUser->user_login,
            'IAO_CE_FIELD_SPONSOR' => $request->get('SPO'),
            'IAO_CE_FIELD_COURSE_DATA' => $courseData,
            'IAO_CE_FIELD_CONFIRM' => $request->get('CERT'),
        ];

        DB::beginTransaction();
        try {
            $entry->saveOrFail();
            foreach ($metaData as $envVar => $value) {
                $entryMeta = new GformEntryMeta([
                    'form_id' => $entry->form_id,
                    'entry_id' => $entry->id,
                    'meta_key' => env($envVar),
                    'meta_value' => $value,
                    'item_index' => '',
                ]);
                $entryMeta->saveOrFail();
            }
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
        return new ApiResponse(1);
    }
}
