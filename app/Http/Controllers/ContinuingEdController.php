<?php
namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Helpers\ApiResponse;
use App\Http\Requests\ContinuingEdRequest;
use App\Http\Resources\ContinuingEdCollection;
use App\Models\GformEntry;
use App\Models\GformEntryMeta;
use App\Models\MapToGformField;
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
        if ($posts->count() < 1) {
            return new ApiResponse(2);
        }
        return new ContinuingEdCollection($posts);
    }

    /*
     * CE submission form. Take submitted date and dump it straight into the WP DB as a "fake" GravityForms entry.
     *
     * TODO: Confirm that submissions created here show up and export correctly on iaortho.org
     */
    public function submitCE(ContinuingEdRequest $request)
    {
        $wpUser = WpUser::current();

        $mapToFields = MapToGformField::where('form_slug', 'ce')->get();
        $form_id = $mapToFields->get(0)?->wp_gf_form_id;
        if ($form_id < 1) {
            throw new \Exception( "Form 'ce' is not mapped in database.", 500);
        }

        $entry = GformEntry::createWithDefaults($request, $form_id, $wpUser);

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
            'first_name' => $wpUser->getMeta('first_name'),
            'last_name' => $wpUser->getMeta('last_name'),
            'email' => $wpUser->user_email,
            'member_id' => $wpUser->user_login,
            'sponsor' => $request->get('SPO'),
            'course_data' => $courseData,
            'certify' => $request->get('CERT'),
        ];

        DB::beginTransaction();
        try {
            $entry->saveOrFail();
            foreach ($metaData as $field_slug => $value) {
                $meta_key = $mapToFields->firstWhere('field_slug', $field_slug)?->meta_key;
                if (empty($meta_key)) {
                    throw new \Exception("Form field '{$field_slug}' is not mapped in database.", 500);
                }
                $entryMeta = new GformEntryMeta([
                    'form_id' => $entry->form_id,
                    'entry_id' => $entry->id,
                    'meta_key' => $meta_key,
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
