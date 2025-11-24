<?php
namespace App\Http\Controllers;

/*
 * This is as close to 1:1 as reasonable to the old chat server's userController.
 * The goal here is to replicate the routes used on the old chat server.
 * The chat server is not perfect, but I'd like to make as few changes to the app frontend as possible while
 * doing the server migration. So this is going to duplicate all routes 1:1 and use Resources to structure data
 * in the way the FE expects.
 */

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\ChatterGetByEmailApiRequest;
use App\Http\Requests\Chat\ChatterUpsertApiRequest;
use App\Http\Resources\Chat\ChatterResource;
use App\Models\Chat;
use App\Models\ChatParticipant;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\WpUserRoleService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatterController extends Controller
{
    /*
     * Port of chatController.getUser()
     * Old one let this look up any chat user by firebase_token.
     * It was only ever used to get the chat user of the current API user on the MyAccount screen.
     * So just ignore the params, return the logged in user's chatter.
     *
     * Unlike on the old server, this will lazy-create the current chat user if it wasn't already created by upsert()
     */
    public function getCurrent()
    {
        try {
            $chatter = Chatter::firstOrCreateFor(WpUser::current());
        } catch (\Exception $ex) {
            throw new ChatException('Error saving new chat user. | ' . $ex->getMessage(), 500);
        }
        return new ChatterResource($chatter);
    }

    /*
     * Port of userController.getUserByEmail()
     *
     * Used to get other users when adding them to chat.
     *
     * Unlike on the old server, I believe this needs to create the chatter / chat user if it didn't already exist.
     * The old 'user' table seems to have been populated by some process that is no longer present in code. This is
     * used to get users to add to chats that may not have logged in to the app yet.
     */
    public function getByEmail(ChatterGetByEmailApiRequest $request, WpUserRoleService $roleService)
    {
        $email = $request->input('email');
        /*
        $chatter = Chatter::where('email', $email)->first();
        if ($chatter === null) {
            throw new ChatException('Chat user not found.', 404);   //old message was 'user not exists.'
        }
        */
        $wpUser = WpUser::where('user_email', $email)->inRoles($roleService->getMemberRoleNames())->first();
        try {
            $chatter = Chatter::firstOrCreateFor($wpUser);
        } catch (\Exception $ex) {
            throw new ChatException('Error saving new chat user. | ' . $ex->getMessage(), 500);
        }
        if ($chatter === null) {
            throw new ChatException('User not found.', 404);   //old message was 'user not exists.'
        }
        return new ChatterResource($chatter);
    }

    /*
     * Port of userController.upsertUser()
     *
     * upsertUser is used for several things:
     *      - lazy creating the current app user's chat user, if it doesn't already exist
     *      - lazy creating anonymous users by name, email, firebase_token. Not sure if that's ever used,
     *          but I'm preserving it anyway.
     *
     * Old server would submit an iao_member_id for logged in users,
     * but it was only used from logged-in users and we can just pull it from wpUser. So now the value is ignored.
     */
    public function upsert(ChatterUpsertApiRequest $request)
    {
        $firebase_token = $request->input('firebase_token');
        $name = $request->input('name');
        $email = $request->input('email');

        $wpUser = WpUser::current();

        //Anonymous user
        if ($wpUser === null) {
            //see if we have a previous anonymous user with the same email
            $chatter = Chatter::where('email', $email)->first();
            if ($chatter === null) {
                $chatter = new Chatter();
            } else {
                if (!$chatter->isAnonymous()) {
                    //make sure anonymous users can't impersonate members
                    throw new ChatException("Please log in to use chat.", 409); //TODO test
                }
            }
            $chatter->name = $name;
            $chatter->email = $email;
            try {
                $chatter->saveOrFail();
            } catch (\Exception $ex) {
                throw new ChatException('Error saving anonymous chat user. | ' . $ex->getMessage(), 500);
            }
        }
        //Logged in user
        else {
            //don't let logged in users create chatters as potentially other users.
            if ($wpUser->user_email != $email) {
                throw new ChatException("Requested email does not match the logged in user.", 409);
            }
            try {
                $chatter = Chatter::firstOrCreateFor($wpUser);
            } catch (\Exception $ex) {
                throw new ChatException('Error creating new chat user. | ' . $ex->getMessage(), 500);
            }
        }
        //ok, finally, update the firebase token, the one thing we trust from the frontend
        try {
            $chatter->saveFirebaseToken($firebase_token);
        } catch (\Exception $ex) {
            throw new ChatException('Error assigning token. | ' . $ex->getMessage(), 500);
        }

        return new ChatterResource($chatter);
    }

    /*
     * Port of userController.updateUser()
     *
     * Looks like this one's easy! It's by id and it's always used for a logged in user.
     *
     * Had to add to this to properly handle firebase tokens. The old way didn't have the protections that upsertUser()
     * did to make sure no other user had the token.
     */
    public function update($id, Request $request)
    {
        $user = Auth::user();
        $chatter = Chatter::find($id);
        if ($chatter === null) {
            throw new ChatException('Chat user not found.', 404);
        }
        //Trying to update the wrong user.
        if ($chatter->user_id != $user->id) {
            throw new ChatException("Unauthorized.", 403);
        }
        $chatter->fill($request->input());
        DB::beginTransaction();
        try {
            $chatter->saveOrFail();
            if ($request->has('firebase_token')) {
                $chatter->saveFirebaseToken($request->input('firebase_token'));
            }
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ChatException('Error updating chat user. | ' . $ex->getMessage(), 500);
        }
        return response()->json([ 'message' => 'User updated successfully.' ]);
    }


    /* addUser() - appears unused
     *
     *  Wrote this to port the old addUser() on the assumption that it was for creating the logged-in API user's
     * chatter / chat server user if none existed. Looks like it's unused though, there's an upsertUser() method
     * that's used for that instead.
     *
    public function addUser(ChatterByFirebaseTokenRequest $request)
    {
        $token = $request->input('firebase_token');
        if ($token === null) {
            throw new ChatException("firebase token is required", 400);
        }

        // Here's the old query - yes this is supposed to return all fields.
        // All fields should be the same, with the addition of Laravel's deleted_at
        //   return db.execute(
        //       'SELECT * FROM user WHERE firebase_token = ?',
        //       [firebase_token]
        //   );
        $user = Auth::user();
        $chatter = $user->chatter;
        if ($chatter === null) {
            $wpUser = WpUser::current();
            $chatter = new Chatter([
                'user_id' => $user->id,
                'iao_member_id' => $wpUser?->user_login,
                'name' => $wpUser ? $wpUser->getFullName() : $request->input('name'),
                'email' => $wpUser ? $wpUser->user_email : $request->input('email'),
                'firebase_token' => $token,
            ]);
            if (!$chatter->save()) {
                throw new ChatException("Failed to save new chat user", 500);
            }
        }
        return response()->json([ 'id' => $chatter->id ]);
    }
    */
}
