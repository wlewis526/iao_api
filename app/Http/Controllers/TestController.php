<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Resources\ProfileResource;
use App\Models\WpUser;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\Auth;

//TODO delete me
class TestController extends Controller
{
    public function test()
    {
        /*
        $wpUser = WpUser::find(1907);
        $metaExisting = $wpUser->getMeta('first_name');
        $wpUser->setMeta('first_name', "WesTest");
        $metaExistingChanged = $wpUser->getMeta('first_name');
        $metaNonExisting = $wpUser->getMeta('blerpitybloo');
        $wpUser->setMeta('blerpitybloo', 'crunkalunk');
        $metaNonExistingChanged = $wpUser->getMeta('blerpitybloo');
        $data = compact(
            'metaExisting', 'metaExistingChanged', 'metaNonExisting', 'metaNonExistingChanged');
        return new ApiResponse(1, $data);
        */
        $service = new WpUserRoleService();
        $service->loadRoles();

        return new ApiResponse(1);
    }
}
