<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class UserController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->query('q');

        if (!$query) {
            return response()->json([]);
        }

        $users = User::with('profile')
            ->where('name', 'like', "%$query%")
            ->orWhereHas('profile', function($q) use ($query) {
                $q->where('username', 'like', "%$query%");
            })
            ->where('id', '!=', $request->user()->id)
            ->limit(10)
            ->get();

        return response()->json($users);
    }
}