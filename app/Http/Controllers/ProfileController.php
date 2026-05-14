<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(User $user)
    {
        $user->load('profile');
        $user->posts_count = $user->posts()->count();
        $user->friends_count = $user->friends()->count();
        $user->posts = $user->posts()->latest()->get();
        return response()->json($user);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|max:2048'
        ]);

        $profile = $request->user()->profile;

        if ($profile->avatar) {
            Storage::disk('public')->delete($profile->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $profile->update(['avatar' => $path]);

        return response()->json($profile);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|unique:profiles,username,' . $request->user()->profile->id,
            'bio' => 'nullable|string|max:150',
        ]);

        $profile = $request->user()->profile;
        $profile->update($data);

        return response()->json($profile);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'La contraseña actual es incorrecta'], 400);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['message' => 'Contraseña actualizada correctamente']);
    }
}