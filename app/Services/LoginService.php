<?php
namespace App\Services;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Helpers\ApiResponseMetaDebug;
use App\Helpers\Debug;
use App\Models\User;
use App\Models\WpUser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LoginService
{
    protected object $submitted;

    protected $user = null;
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
    protected function fail($iaoCode, $debugMessage) : bool
    {
        $this->failResponse = new ApiResponse(new ApiResponseMetaDebug($iaoCode, $debugMessage));
        return false;
    }

    public function clearFailure()
    {
        $this->failResponse = null;
    }

    public function getLaravelUser()
    {
        if ($this->user === false) {
            return null;
        }
        if ($this->user === null) {
            $user = User::where('wp_user_login', $this->submitted->wp_user_login)->first();
            if ($user == null) {
                $this->user = false;
            } else {
                $this->user = $user;
            }
            return $user;
        }
        return $this->user;
    }

    public function readRequest(Request $request) : void
    {
        $this->submitted->apiKey = $request->get('APIKey');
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
                "Invalid API Key: expected '{$expectedApiKey}', got '{$this->submitted->apiKey}'");
        }
        return true;
    }

    public function checkApiSecret() : bool
    {
        $expectedSecret = env('IAO_API_SECRET');
        if (empty($this->submitted->apiSecret) || $this->submitted->apiSecret != $expectedSecret ) {
            return $this->fail(-98,
                "Invalid API Secret: expected '{$expectedSecret}', got '{$this->submitted->apiSecret}'");
        }
        return true;
    }

    public function checkWpUserLogin($failureCode = -97) : bool
    {
        if (empty($this->submitted->wp_user_login)) {
            return $this->fail($failureCode, "UID (wp_user_login) not submitted or empty.");
        }
        if ($this->getLaravelUser() == null) {
            return $this->fail($failureCode,
                "UID (wp_user_login) {$this->submitted->wp_user_login} not found in Laravel users table");
        }
        return true;
    }

    public function checkUserHash() : bool
    {
        $user = $this->getLaravelUser();
        if (empty($this->submitted->user_hash) || $user?->user_hash != $this->submitted->user_hash) {
            return $this->fail(-97, "Invalid hash for user '{$user?->id}': "
                . "submitted UserHash '{$this->submitted->user_hash}' found user_hash '{$user?->user_hash}'");
        }
        return true;
    }

    public function checkPassword($failureCode = -97) : bool
    {
        if (empty($this->submitted->passwordOrPin)) {
            return $this->fail($failureCode, "Password or PIN not submitted or empty.");
        }
        $user = $this->getLaravelUser();
        if ($user == null) {
            return $this->fail($failureCode, "User not found when checking password.");
        }
        if (!Hash::check($this->submitted->passwordOrPin, $user?->password)) {
            return $this->fail($failureCode, "Invalid password for user '{$user?->id}'");
        }
        return true;
    }

    public function checkPin($failureCode = -96) : bool
    {
        if (empty($this->submitted->passwordOrPin)) {
            return $this->fail(-1, "Password or PIN (PWKey) not submitted or empty.");
        }
        $user = $this->getLaravelUser();
        $wpUser = WpUser::find($user->wp_user_id);
        if ($wpUser == null) {
            return $this->fail(ApiResponse::RESULT_SERVER_ERROR, "No IAOrtho data found for user.");
        }
        $hashedPin = $wpUser->getUserMeta('default_pin');
        if ($hashedPin == null) {
            return $this->fail(-1, "No pin found for user.");
        }

        //TODO: we're gonna just hope that the Laravel server and the WordPress server use the same hash method.
        // This is how I manually check pins in the shortcode in iaortho_login.php
        if (!password_verify($this->submitted->passwordOrPin, $hashedPin)) {
            return $this->fail(-1, "Invalid password or pin.");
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
            return $this->fail(-97, "Invalid device ID for user '{$user?->id}': "
                . "submitted DID '{$this->submitted->device_id}' found device_id '{$user?->device_id}'");
        }
        return true;
    }

    public function checkWpUserLoginOrCreate($failureCode = null) : bool
    {
        if ($failureCode === null) {
            $failureCode = 97;
        }
        if (empty($this->submitted->wp_user_login)) {
            return $this->fail($failureCode, "UID (wp_user_login) not submitted or empty.");
        }
        if ($this->getLaravelUser() == null) {
            $wpUser = WpUser::where('user_login', $this->submitted->wp_user_login)->first();
            if ($wpUser == null) {
                return $this->fail($failureCode, "UID (user_login) not found in either Laravel or WordPress.");
            }
            $user = $this->createUserFromWordPress($wpUser);
            if ($user == null) {
                return $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                    "Found valid user data in WordPress but failed to create Laravel user. " .
                    "This shouldn't happen.");
            }
            $this->user = $user;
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
            $this->fail(ApiResponse::RESULT_SERVER_ERROR, "No user to log in.");
            return null;
        }
        if ($byPassword) {
            if (empty($this->submitted->device_id)) {
                $this->fail(-1, "No device ID submitted with successful login.");
                return null;
            }
            $user->device_id = $this->submitted->device_id;
            $user->user_hash = $this->makeUserHash();
        }
        //Debug::log("Here's the User data we're finally going to save...");
        //Debug::log($user);

        if (!$user->save()) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR,
                "Failed to update user after successful login.");
            return null;
        }
        return $user;
    }

    public function savePassword() : User|null
    {
        $user = $this->getLaravelUser();
        if ($user == null) {
            $this->fail(ApiResponse::RESULT_SERVER_ERROR, "No user to log in.");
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
        $user->password = Hash::make($newPassword);

        return $this->finalizeLogin(true);
    }
}
