<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required',
            'username' => 'required|unique:profiles,username'
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'last_seen' => now(),
        ]);

        Profile::create([
            'user_id' => $user->id,
            'username' => $data['username']
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user'  => $user->load('profile'),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        $user->update(['last_seen' => now()]);

        $token = $user->createToken('mobile')->plainTextToken;
        return response()->json(['user' => $user, 'token' => $token]);
    }

    public function me(Request $request)
    {
        $request->user()->update(['last_seen' => now()]);
        return $request->user()->load('profile');
    }

    public function goOffline(Request $request)
    {
        $request->user()->update(['last_seen' => now()->subMinutes(10)]);
        return response()->json(['ok' => true]);
    }
}