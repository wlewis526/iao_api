<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Requests\FindDentistRequest;
use App\Http\Requests\MemberSearchRequest;
use App\Http\Resources\MemberResource;
use App\Models\WpUser;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function readMembDir(MemberSearchRequest $request, WpUserRoleService $roleService)
    {
        $limit = $request->resultsPerPage();
        $offset = $request->get('PAGE', 0) * $limit;

        //We're getting all APP PERMITTED role names here, not just members. Administrators, Member - Board Eligible's,
        //and Non-Member Staff Advisors will be returned with Visible = 0 and a lot of their info blanked out
        $memberRoles = $roleService->getAppPermittedRoleNames();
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

        /*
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
        */
        $query = WpUser::inRoles($memberRoles)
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

        $likeMatches = [
            'DDCity' => 'filter_city',
            'DDState' => 'filter_state',
            'DDSection' => 'section',
        ];
        foreach ($likeMatches as $requestField => $metaKey) {
            $requestValue = $request->get($requestField, '');
            if (!empty($requestValue)) {
                $query->whereHas('wpMetas', function($filterQuery) use ($metaKey, $requestValue) {
                    return $filterQuery->where('meta_key', $metaKey)->where('meta_value', 'like', "%{$requestValue}%");
                });
            }
        }

        /*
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
        */

        $members = $query->get();
        if ($members->count() < 1) {
            return new ApiResponse(2);
        }
        return MemberResource::collection($members);
    }

    public function findADentist(FindDentistRequest $request, WpUserRoleService $roleService)
    {
        $center = (object)[
            'lat' => $request->get('LAT'),
            'lng' => $request->get('LNG'),
        ];
        $rangeMiles = (object)[
            'ns' => $request->get('RAD', $request->get('RangeNS')),
            'ew' => $request->get('RAD', $request->get('RangeEW')),
        ];
        $latToMiles = 69.17;
        // this is the scalar to convert longitude to miles at the requested center latitude. This isn't going to be
        // strictly correct, because whichever side of the rect is closest to the poles should be shorter.
        // But for rects people are likely to use, it's fine.
        $lngToMiles = cos(deg2rad($center->lat)) * $latToMiles;
        //no orthodontics offices at the north pole, so let's make sure we don't divide by zero
        if ($lngToMiles < 1 && $lngToMiles > -1) {
            $lngToMiles = $lngToMiles < 0 ? -1 : 1;
        }
        $range = (object)[
            'lat' => $rangeMiles->ns / $latToMiles,
            'lng' => $rangeMiles->ew / $lngToMiles,
        ];

        //find lat/lng pairs within the bounding rect
        $latMin = $center->lat - $range->lat;
        $latMax = $center->lat + $range->lat;
        $lngMin = $center->lng - $range->lng;
        $lngMax = $center->lng + $range->lng;
        $inRange = collect(DB::connection('iao')->select("
            SELECT mlat.user_id, mlat.meta_value as lat, mlng.meta_value as lng
            FROM wp_usermeta mlat
            INNER JOIN wp_usermeta mlng ON mlng.user_id = mlat.user_id AND mlng.meta_key = 'office_lng'
            WHERE mlat.meta_key = 'office_lat'
            AND mlat.meta_value >= {$latMin} AND mlat.meta_value <= {$latMax}
            AND mlng.meta_value >= {$lngMin} AND mlng.meta_value <= {$lngMax}
            ORDER BY mlat.user_id ASC
            ;
        "));

        //if user did the request by radius, narrow it down to points in the bounding rect that fall within the ellipse
        if ($request->has('RAD')) {
            $rangeSquared = (object)[
                'lat' => $range->lat * $range->lat,
                'lng' => $range->lng * $range->lng,
            ];
            $inRange = $inRange->filter(function($p) use ($center, $rangeSquared) {
               return ($p->lat - $center->lat) * ($p->lat - $center->lat) / $rangeSquared->lat
                   + ($p->lng - $center->lng) * ($p->lng - $center->lng) / $rangeSquared->lng
                   <= 1;
            });
        }

        //and finally do our query to get users
        $limit = $request->resultsPerPage();
        $offset = $request->get('PAGE', 0) * $limit;
        $memberRoles = $roleService->getMemberRoleNames();
        if ($memberRoles->count() < 1) {
            return new ApiResponse(new ApiResponseMeta(-99, "No member roles found in database."));
        }
        $withMetas = MemberResource::getRequiredUserMetas();
        $withMetas[] = "office_lat";
        $withMetas[] = "office_lng";

        $query = WpUser::whereIn('ID', $inRange->pluck('user_id')->values())
            ->inRoles($memberRoles)
            ->with('wpMetas', function($withMetasQuery) use ($withMetas) {
                return $withMetasQuery->whereIn('meta_key', $withMetas);
            })
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->offset($offset);

        $members = $query->get();
        if ($members->count() < 1) {
            return new ApiResponse(2);
        }
        return MemberResource::collection($members);
    }
}
