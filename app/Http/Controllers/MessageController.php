<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\User;

class MessageController extends Controller {
    public function conversations(Request $request) {
        $userId = $request->user()->id;

        $messages = Message::with(['sender.profile', 'receiver.profile'])
            ->where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->latest()
            ->get();

        $conversations = [];
        foreach ($messages as $msg) {
            $other = $msg->sender_id === $userId ? $msg->receiver : $msg->sender;
            if (!isset($conversations[$other->id])) {
                $conversations[$other->id] = [
                    'user' => $other->load('profile'),
                    'last_message' => $msg->content,
                    'last_time' => $msg->created_at,
                    'unread' => Message::where('sender_id', $other->id)
                        ->where('receiver_id', $userId)
                        ->where('read', false)->count(),
                ];
            }
        }

        return response()->json(array_values($conversations));
    }

    public function messages(Request $request, User $user) {
        $userId = $request->user()->id;

        Message::where('sender_id', $user->id)
            ->where('receiver_id', $userId)
            ->update(['read' => true]);

        $messages = Message::with(['sender.profile', 'receiver.profile'])
            ->where(function($q) use ($userId, $user) {
                $q->where('sender_id', $userId)->where('receiver_id', $user->id);
            })->orWhere(function($q) use ($userId, $user) {
                $q->where('sender_id', $user->id)->where('receiver_id', $userId);
            })
            ->oldest()
            ->get();

        return response()->json($messages);
    }

    public function send(Request $request, User $user) {
        $request->validate(['content' => 'required|string']);

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $user->id,
            'content' => $request->content,
        ]);

        return response()->json($message->load('sender.profile', 'receiver.profile'));
    }

    public function unreadCount(Request $request) {
        $count = Message::where('receiver_id', $request->user()->id)
            ->where('read', false)->count();
        return response()->json(['count' => $count]);
    }
}