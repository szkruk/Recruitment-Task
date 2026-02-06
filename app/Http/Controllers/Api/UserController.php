<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Mail\WelcomeMail;
use App\Models\User;
use DB;
use Mail;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('emails')->get();
        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request)
    {
        // Retry up to 3 times on deadlock
        return DB::transaction(function () use ($request) {
            $user = User::create($request->only(['first_name', 'last_name', 'phone']));

            $emails = collect($request->emails)->map(fn($email) => ['address' => $email]);
            $user->emails()->createMany($emails->toArray());

            return new UserResource($user->load('emails'));
        }, 3);
    }

    public function show(User $user)
    {
        $user->load('emails');
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        return DB::transaction(function () use ($request, $user) {
            // Lock the user row to prevent concurrent updates
            $user = User::lockForUpdate()->findOrFail($user->id);

            $user->update($request->validated());

            if ($request->has('emails')) {
                $currentEmails = $user->emails()->pluck('address')->toArray();
                $newEmails = array_unique($request->emails);

                // 1. Delete emails no longer present in the request
                $user->emails()->whereNotIn('address', $newEmails)->delete();

                // 2. Add only the ones that are truly new
                $emailsToInsert = collect($newEmails)
                    ->diff($currentEmails)
                    ->map(fn($address) => ['address' => $address])
                    ->toArray();

                if (!empty($emailsToInsert)) {
                    $user->emails()->createMany($emailsToInsert);
                }
            }

            return new UserResource($user->load('emails'));
        }, 3);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return response()->noContent();
    }

    public function sendEmails(User $user)
    {
        foreach ($user->emails as $email) {
            Mail::to($email->address)->queue(new WelcomeMail($user));
        }

        return response()->json(['message' => 'Emails have been queued for sending.']);
    }
}