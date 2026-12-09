<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:300'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.image' => 'Foto profil harus berupa file gambar yang valid.',
            'avatar.mimes' => 'Format foto profil yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if (array_key_exists('name', $validated)) {
            $user->name = $validated['name'];
        }

        if (array_key_exists('bio', $validated)) {
            $user->bio = $validated['bio'];
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = 'avatar-'.$user->id.'-'.Str::uuid().'.'.$extension;

            // Hapus avatar lama dari public disk agar tidak menyisakan file yatim
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $storedPath = Storage::disk('public')->putFileAs('avatars', $file, $filename);

            $user->avatar_path = $storedPath;
            $user->avatar_original_name = $file->getClientOriginalName();
            $user->avatar_size = $file->getSize();
        }

        $user->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user->fresh()->loadCount('stories'),
        ]);
    }

    public function deleteAvatar(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill([
            'avatar_path' => null,
            'avatar_original_name' => null,
            'avatar_size' => null,
        ])->save();

        return response()->json([
            'message' => 'Foto profil berhasil dihapus dari File Storage.',
            'user' => $user->fresh()->loadCount('stories'),
        ]);
    }
}
