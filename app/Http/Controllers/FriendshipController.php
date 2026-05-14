<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Friendship;
use App\Models\User;
use App\Models\Notification;

class FriendshipController extends Controller
{
    public function send(Request $request, User $user)
    {
        if ($user->id == $request->user()->id) {
            return response()->json(['message'=>'No puedes agregarte'], 400);
        }

        $friendship = Friendship::firstOrCreate([
            'user_id' => $request->user()->id,
            'friend_id' => $user->id,
        ], [
            'status' => 'pending'
        ]);

        if ($friendship->wasRecentlyCreated) {
            Notification::create([
                'user_id' => $user->id,
                'from_user_id' => $request->user()->id,
                'type' => 'friend_request',
                'message' => $request->user()->profile->username . ' te envió una solicitud de amistad',
            ]);
        }

        return $friendship;
    }

    public function accept(Request $request, Friendship $friendship)
    {
        if ($friendship->friend_id !== $request->user()->id) {
            return response()->json(['message'=>'No autorizado'], 403);
        }

        // aceptar la solicitud original
        $friendship->update(['status' => 'accepted']);

        // crear la relación inversa para que sea bidireccional
        Friendship::firstOrCreate([
            'user_id' => $request->user()->id,
            'friend_id' => $friendship->user_id,
        ], [
            'status' => 'accepted'
        ]);

        // notificar al que envió la solicitud
        Notification::create([
            'user_id' => $friendship->user_id,
            'from_user_id' => $request->user()->id,
            'type' => 'friend_accepted',
            'message' => $request->user()->profile->username . ' aceptó tu solicitud de amistad',
        ]);

        return $friendship;
    }

    public function myFriends(Request $request)
    {
        $friends = $request->user()->friends()->with('profile')->get();

        $friends->each(function($friend) {
            $friend->posts_count = $friend->posts()->count();
            $friend->is_online = $friend->isOnline();
        });

        return $friends;
    }

    public function pending(Request $request)
    {
        return \App\Models\Friendship::with('user.profile')
            ->where('friend_id', $request->user()->id)
            ->where('status', 'pending')
            ->get();
    }
}