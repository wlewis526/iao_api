<?php
namespace App\Services;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Helpers\ApiResponseMetaDebug;
use App\Helpers\Debug;
use App\Http\Requests\ApiRequest;
use App\Models\User;
use App\Models\WpUser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use tvorwachs\Phpass\PasswordHash;

class LoginService
{
    protected object $submitted;

    protected $larUser = null;

    protected $failResponse = null;
    //protected $loggedInWithPin = null; // null/true/false
    protected bool $createdLaravelUser = false;

    public function __construct(Request|null $request = null)
    {
        $this->submitted = (object)[
            'apiKey' => null,
            'apiSecret' => null,
            'wp_user_login' => null,
            'passwordOrPin' => null,
            'newPassword' => null,
            'user_hash' => null,
            'device_id' => null,
        ];
        if ($request != null) {
            $this->readRequest($request);
        }
    }

    public function failed() : bool
    {
        return $this->failResponse != null;
    }

    public function getFailResponse() : ApiResponse
    {
        return $this->failResponse;
    }

    //always returns false
    protected function fail($iaoCode, $debugMessage, $releaseMessage) : bool
    {
        $this->failResponse = new ApiResponse(new ApiResponseMetaDebug($iaoCode, $debugMessage, $releaseMessage));
        return false;
    }

    public function clearFailure()
    {
        $this->failResponse = null;
    }

    public function getLaravelUser()
    {
        if ($this->larUser === false) {
            return null;
        }
        if ($this->larUser === null) {
            $user = User::where('wp_user_login', $this->submitted->wp_user_login)->first();
            if ($user == null) {
                $this->larUser = false;
            } else {
                $this->larUser = $user;
            }
            return $user;
        }
        return $this->larUser;
    }

    public function readRequest(Request $request) : void
    {
        $this->submitted->apiKey = $request->get(ApiRequest::PARAM_API_KEY );
        $this->submitted->apiSecret = $request->get('APISecret');
        $this->submitted->wp_user_login = $request->get("UID");
        $this->submitted->passwordOrPin = $request->get("PWKey");
        $this->submitted->newPassword = $request->get("PW");
        $this->submitted->user_hash = $request->get("UserHash");
        $this->submitted->device_id = $request->get("DID");
    }

    public function checkApiKey() : bool
    {
        $expectedApiKey = env('IAO_API_KEY');
        if (empty($this->submitted->apiKey) || $this->submitted->apiKey != $expectedApiKey ) {
            return $this->fail(-98,
                "Invalid API Key: expected '{$expectedApiKey}', got '{$this->submitted->apiKey}'",
                "Invalid server credentials. Please delete app storage and reinstall the app."
            );
        }
        return true;
    }

    public function checkApiSecret() : bool
    {
        $expectedSecret = env('IAO_API_SECRET');
        if (empty($this->submitted->apiSecret) || $this->submitted->apiSecret != $expectedSecret ) {
            return $this->fail(-98,
                "Invalid API Secret: expected '{$expectedSecret}', got '{$this->submitted->apiSecret}'",
                "Invalid server credentials. Please delete app storage and reinstall the app."
            );
        }
        return true;
    }

    public function checkWpUserLogin($failureCode = -97) : bool
    {
        if (empty($this->submitted->wp_user_login)) {
            return $this->fail($failureCode,
                "UID (wp_user_login) not submitted or empty.",
                "Member ID is required."
            );
        }
        if ($this->getLaravelUser() == null) {
            return $this->fail($failureCode,
                "UID (wp_user_login) {$this->submitted->wp_user_login} not found in Laravel users table",
                "Member ID not found."
            );
        }
        return true;
    }

    public function checkUserHash() : bool
    {
        $user = $this->getLaravelUser();
        if (empty($this->submitted->user_hash) || $user?->user_hash != $this->submitted->user_hash) {
            return $this->fail(-97, "Invalid hash for user '{$user?->id}': "
                . "submitted UserHash '{$this->submitted->user_hash}' found user_hash '{$user?->user_hash}'",
                "Invalid credentials. Please log in again using your Membership PIN."
            );
        }
        return true;
    }

    public function checkUserMembership() : bool
    {
        /*
        $roleService = new WpUserRoleService();
        $allowedRoles = $roleService->getAppPermittedRoleNames();
        $larUser = $this->getLaravelUser();
        $wpUser = WpUser::find($larUser?->wp_user_id);
        $userRole = $roleService->getUserAccountType($wpUser);
        if (empty($userRole) || !$allowedRoles->contains($userRole)) {
            return $this->fail(ApiResponse::RESULT_UNAUTHORIZED,
                "Unauthorized account type for user '{$larUser?->wp_user_id}': '{$userRole}'");
        }
        */
        $larUser = $this->getLaravelUser();
        $wpUser = WpUser::find($larUser?->wp_user_id);
        if ($wpUser?->getBoolMeta('mobile_login_allowed')) {
            return true;
        }
        return $this->fail(ApiResponse::RESULT_UNAUTHORIZED,
            "User '{$larUser?->wp_user_id}' is not flagged with meta mobile_login_allowed.",
            "You are not currently eligible to use this app. Please contact the IAO."
        );
    }

    public function checkPassword($failureCode = -97) : bool
    {
        if (empty($this->submitted->passwordOrPin)) {
            return $this->fail($failureCode,
                "Password or PIN not submitted or empty.",
                "Password or PIN not submitted or empty."
            );
        }
        $user = $this->getLaravelUser();
        $wpUser = WpUser::find($user->wp_user_id);
        if ($wpUser == null) {
            return $this->fail($failureCode,
                "User not found when checking password.",
                "Member ID not found."
            );
        }
        if (str_starts_with($wpUser->user_pass, '$P$')) { //iaortho.org seems to always use this
            $hasher = new PasswordHash(8, true);
            if (!$hasher->CheckPassword($this->submitted->passwordOrPin, $wpUser->user_pass)) {
                return $this->fail($failureCode,
                    "PHPass: Invalid password for user '{$wpUser->user_login}'",
                    "Password is incorrect."
                );
            }
        } else { //this is not tested, we're duplicated iaortho.org WP functionality here
            if (!password_verify($this->submitted->passwordOrPin, $wpUser?->user_pass)) {
                return $this->fail($failureCode,
                    "password_verify: Invalid password for user '{$wpUser?->user_login}'",
                    "Password is incorrect."
                );
            }
        }

        return true;
    }

    public function checkPin($failureCode = -96) : bool
    {
        if (empty($this->submitted->passwordOrPin)) {
            return $this->fail(-1,
                "Password or PIN (PWKey) not submitted or empty.",
                "Password or PIN is required."
            );
        }
        $user = $this->getLaravelUser();
        $wpUser = WpUser::find($user->wp_user_id);
        if ($wpUser == null) {
            return $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "No IAOrtho data found for user.",
                "iaortho.org member account not found."
            );
        }
        $hashedPin = $wpUser->getMeta('default_pin');
        if ($hashedPin == null) {
            return $this->fail(-1, "No pin found for user.", "Invalid PIN.");
        }

        //Warning: this works because my local laradock environment and iaortho.org happen to use the same hashing algorithm
        if (!password_verify($this->submitted->passwordOrPin, $hashedPin)) {
            return $this->fail(-1, "Invalid password or pin.", "Invalid password or PIN.");
        }
        return true;
    }

    public function checkPasswordOrPin() : bool
    {
        if (!$this->checkPassword()) {
            $this->clearFailure();
            return $this->checkPin();
        }
        return true;
    }

    public function checkDeviceID() : bool
    {
        $user = $this->getLaravelUser();
        if (empty($this->submitted->device_id) || $user?->device_id != $this->submitted->device_id) {
            return $this->fail(-97,
                "Invalid device ID for user '{$user?->id}': "
                . "submitted DID '{$this->submitted->device_id}' found device_id '{$user?->device_id}'",
                "Your app account is associated with a different mobile device. Please log in with your PIN"
            );
        }
        return true;
    }

    public function checkWpUserLoginOrCreate($failureCode = null) : bool
    {
        if ($failureCode === null) {
            $failureCode = 97;
        }
        if (empty($this->submitted->wp_user_login)) {
            return $this->fail($failureCode,
                "UID (wp_user_login) not submitted or empty.",
                "Member ID is required."
            );
        }
        if ($this->getLaravelUser() == null) {
            $wpUser = WpUser::where('user_login', $this->submitted->wp_user_login)->first();
            if ($wpUser == null) {
                return $this->fail($failureCode,
                    "UID (user_login) not found in either Laravel or WordPress.",
                    "iaortho.org member account not found."
                );
            }
            $user = $this->createUserFromWordPress($wpUser);
            if ($user == null) {
                return $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                    "Found valid user data in WordPress but failed to create Laravel user. " .
                    "This shouldn't happen.",
                    "Error creating your account. Please contact the IAO."
                );
            }
            $this->larUser = $user;
        }
        return true;
    }

    protected function createUserFromWordPress($wpUser) : User|null
    {
        if ($wpUser == null) {
            return null;
        }

        //Debug::log("called createUserFromWordPress with WpUser");
        //Debug::log($wpUser);

        $user = new User();
        $user->name = substr($wpUser->getFullName(), 0, 255);
        $user->wp_user_login = $wpUser->user_login;
        $user->wp_user_id = $wpUser->ID;
        $user->email = $wpUser->user_email;
        $user->password = bin2hex(random_bytes(18));
        $user->device_id = null; //don't set this here
        $user->user_hash = null; //don't set this here

        //$user->saveOrFail(); //don't save the user yet
        $user->setRelation('wpUser', $wpUser);

        //Debug::log("here's the User data we ended up with...");
        //Debug::log($user);

        return $user;
    }

    protected function makeUserHash() : string
    {
        $raw = $this->getLaravelUser()?->wp_user_id . '-' . Carbon::now('utc')->format(Carbon::ATOM);
        return hash('sha256', $raw);
    }

    public function finalizeLogin(bool $byPassword) : User|null
    {
        $user = $this->getLaravelUser();
        if ($user == null) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "No user to log in.",
                "Login failed. Please contact the IAO."
            );
            return null;
        }
        if ($byPassword) {
            if (empty($this->submitted->device_id)) {
                $this->fail(-1,
                    "No device ID submitted with successful login.",
                    "App did not submit all required credentials. Please clear app storage and reinstall the app."
                );
                return null;
            }
            $user->device_id = $this->submitted->device_id;
            $user->user_hash = $this->makeUserHash();
        }
        //Debug::log("Here's the User data we're finally going to save...");
        //Debug::log($user);

        if (!$user->save()) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "Failed to update user after successful login.",
                "Error creating your account. Please contact the IAO."
            );
            return null;
        }
        return $user;
    }

    public function savePassword() : User|null
    {
        $larUser = $this->getLaravelUser();
        if ($larUser == null) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "No user to log in.",
                "Login failed. Please contact the IAO."
            );
            return null;
        }
        $wpUser = WpUser::find($larUser->wp_user_id);
        if ($wpUser == null) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "User not found in WordPress.",
                "iaortho.org member account not found."
            );
            return null;
        }

        $newPassword = $this->submitted->newPassword;
        if (trim($newPassword) != $newPassword) {
            $this->failResponse = new ApiResponse(
                new ApiResponseMeta(-100, "Password may not start or end with spaces."));
        } else if (strlen($newPassword) < 8) {
            $this->failResponse = new ApiResponse(
                new ApiResponseMeta(-100, "Password must be at least 8 characters in length."));
        } else if (
            preg_match('/[A-Z]/',           $newPassword) !== 1 ||
            preg_match('/[a-z]/',           $newPassword) !== 1 ||
            preg_match('/[0-9]/',           $newPassword) !== 1 ||
            preg_match('/[^a-zA-Z0-9]/',    $newPassword) !== 1
        ) {
            $this->failResponse = new ApiResponse(
                new ApiResponseMeta(-100,
                    "Password must contain a mix of capitals, lowercase letters, numbers, and symbols."));
        }
        if ($this->failed()) {
            return null;
        }
        $hasher = new PasswordHash(8, true);
        $wpUser->user_pass = $hasher->HashPassword($newPassword);

        if (!$wpUser->save()) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "Failed to save new user password.",
                "Failed to update password. Please contact the IAO."
            );
            return null;
        }

        return $this->finalizeLogin(true);
    }
}
