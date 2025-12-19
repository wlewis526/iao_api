<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\SetProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\GformEntry;
use App\Models\GformEntryMeta;
use App\Models\MapToGformField;
use App\Models\WpUser;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function readProfile()
    {
        return new ProfileResource(WpUser::current());
    }

    public function setProfile(SetProfileRequest $request, WpUserRoleService $roleService)
    {
        $wpUser = WpUser::current();

        $mapToFields = MapToGformField::where('form_slug', 'user_update')->get();
        $form_id = $mapToFields->get(0)?->wp_gf_form_id;
        if ($form_id < 1) {
            throw new \Exception( "Form 'user_update' is not mapped in database.", 500);
        }

        $entry = GformEntry::createWithDefaults($request, $form_id, $wpUser);

        $metaData = [
            'member_id' => $wpUser->user_login,
            'prefix' => $request->get('SAL', ''),
            'first_name' => $request->get('FN', ''),
            'middle_name' => $request->get('MN', ''),
            'last_name' => $request->get('LN', ''),
            'suffix' => $request->get('SUF', ''),
            'degrees' => $request->get('DEG', ''),
            'email' => $request->get('EM', ''),
            'website' => $request->get('WB', ''),
            'phone' => $request->get('PH', ''),
            'fax' => $request->get('FX', ''),
            'country' => $request->get('CTRY', ''),
            'address_1' => $request->get('ADD1', ''),
            'address_2' => $request->get('ADD2', ''),
            'city' => $request->get('CITY', ''),
            'region' => $request->get('ST', ''),
            'postal_code' => $request->get('PST', ''),
            'technique_controlled_arch' => $request->get('TCA') ? 'Controlled Arch' : null,
            'technique_cosmetic' => $request->get('TCOS') ? 'Cosmetic' : null,
            'technique_edgewise' => $request->get('TEW') ? 'Edgewise' : null,
            'technique_fast_braces_aligners' => $request->get('TFBR') ? 'Fast Braces/Aligners' : null,
            'technique_functionals' => $request->get('TFUN') ? "Functionals" : null,
            'technique_sleep_apnea' => $request->get('TSA') ? "Sleep Apnea" : null,
            'technique_straight_wire' => $request->get('TSW') ? "Straight Wire" : null,
            'technique_tip_edge' => $request->get('TTE') ? "Tip Edge" : null,
            'technique_tmd' => $request->get('TMD') ? "TMD" : null,
        ];

        DB::beginTransaction();
        try {
            $entry->saveOrFail();
            foreach ($metaData as $field_slug => $value) {
                if (empty($value)) {    // the User Update GravityForm just doesn't have meta rows at all for empty fields
                    continue;
                }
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
        return new ApiResponse(1, [
            'ACCT' => $roleService->getUserAccountType($wpUser),
            'MID' => $wpUser->getMID(),
        ]);
    }
}
