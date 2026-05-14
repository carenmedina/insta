<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Notification;

class CommentController extends Controller
{
    public function index(Post $post)
    {
        return $post->comments()->with('user.profile')->latest()->get();
    }

    public function store(Request $request, Post $post)
    {
        $data = $request->validate([
            'content' => 'required|string'
        ]);

        $comment = Comment::create([
            'user_id' => $request->user()->id,
            'post_id' => $post->id,
            'content' => $data['content'],
        ]);

        if ($post->user_id !== $request->user()->id) {
            Notification::create([
                'user_id' => $post->user_id,
                'from_user_id' => $request->user()->id,
                'type' => 'comment',
                'message' => $request->user()->profile->username . ' comentó en tu publicación: ' . substr($data['content'], 0, 30),
            ]);
        }

        return $comment->load('user.profile');
    }

    public function destroy(Request $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $comment->delete();
        return response()->json(['message' => 'Comentario eliminado']);
    }
}