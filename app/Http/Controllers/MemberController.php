<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Requests\MemberSearchRequest;
use App\Http\Resources\MemberResource;
use App\Models\WpUser;
use App\Services\WpUserRoleService;

class MemberController extends Controller
{
    public function readMembDir(MemberSearchRequest $request, WpUserRoleService $roleService)
    {
        $limit = $request->resultsPerPage();
        $offset = $request->get('PAGE', 0) * $limit;

        //Get users that have roles that start with 'Member'.
        $memberRoles = $roleService->getMemberRoleNames();
        if ($memberRoles->count() < 1) {
            return new ApiResponse(new ApiResponseMeta(-99, "No member roles found in database."));
        }

        //presumably this is a human-friendly role name.
        $filterType = $request->get('DDType', '');
        if (!empty($filterType)) {
            $memberRoles = $memberRoles->filter(function ($memberRole) use ($filterType) {
                return $memberRole == $filterType;
            });
            if ($memberRoles->count() < 1) {
                return new ApiResponse(new ApiResponseMeta(-100, "Role `{$filterType}` not found."));
            }
        }

        $memberInternalRoles = $memberRoles->keys();
        $query = WpUser::whereHas('wpMetas', function ($roleQuery) use ($memberInternalRoles) {
                $roleQuery->where('meta_key', 'wp_capabilities')->where(function($roleOrQuery) use ($memberInternalRoles) {
                    $first = true;
                    foreach ($memberInternalRoles as $memberRole) {
                        if ($first) {
                            $roleOrQuery->where('meta_value', 'like', "%{$memberRole}%");
                            $first = false;
                        } else {
                            $roleOrQuery->orWhere('meta_value', 'like', "%{$memberRole}%");
                        }
                    }
                });
            })
            //limit the metas returned to hopefully make this request less expensive
            ->with('wpMetas', function($withMetasQuery) {
                return $withMetasQuery->whereIn('meta_key', MemberResource::getRequiredUserMetas());
            })
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->offset($offset);

        $filterName = $request->get('DDName', '');
        if (!empty($filterName)) {
            $query->whereHas('wpMetas', function ($nameQuery) use ($filterName) {
                $nameKeys = ['first_name', 'last_name'];
                return $nameQuery->whereIn('meta_key', $nameKeys)->where('meta_value', 'like', "%{$filterName}%");
            });
        }
        //Country. Match vs common name, formal name, alpha2, and alpha3
        $filterCountryArray = $request->country();
        if ($filterCountryArray != null) {
            $query->whereHas('wpMetas', function ($countryQuery) use ($filterCountryArray) {
                return $countryQuery->where('meta_key', 'filter_country')->whereIn('meta_value', $filterCountryArray);
            });
        }
        $filterCity = $request->get('DDCity', '');
        if (!empty($filterCity)) {
            $query->whereHas('wpMetas', function ($cityQuery) use ($filterCity) {
                return $cityQuery->where('meta_key', 'filter_city')->where('meta_value', 'like', "%{$filterCity}%");
            });
        }
        //State didn't specify state codes, so we're just string matching
        $filterState = $request->get('DDState', '');
        if (!empty($filterState)) {
            $query->whereHas('wpMetas', function ($stateQuery) use ($filterState) {
                return $stateQuery->where('meta_key', 'filter_state')->where('meta_value', 'like', "%{$filterState}%");
            });
        }

        $members = $query->get();
        if ($members->count() < 1) {
            return new ApiResponse(2);
        }
        return MemberResource::collection($members);
    }
}
