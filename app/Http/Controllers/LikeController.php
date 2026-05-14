<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Like;
use App\Models\Post;
use App\Models\Notification;

class LikeController extends Controller
{
    public function like(Post $post, Request $request)
    {
        $like = Like::firstOrCreate([
            'user_id' => $request->user()->id,
            'post_id' => $post->id,
        ]);

        // notificar al dueño del post si no es el mismo usuario
        if ($post->user_id !== $request->user()->id) {
            Notification::create([
                'user_id' => $post->user_id,
                'from_user_id' => $request->user()->id,
                'type' => 'like',
                'message' => $request->user()->profile->username . ' le dio like a tu publicación',
            ]);
        }

        return response()->json(['liked' => true]);
    }

    public function unlike(Post $post, Request $request)
    {
        Like::where('user_id', $request->user()->id)
            ->where('post_id', $post->id)
            ->delete();

        return response()->json(['liked' => false]);
    }
}