<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class StorageSummaryController extends Controller
{
    public function index(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $stories = $user->stories()->latest()->get();

        $publicFiles = [];
        $privateFiles = [];
        $totalBytes = 0;

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            $size = Storage::disk('public')->size($user->avatar_path);
            $totalBytes += $size;
            $publicFiles[] = [
                'category' => 'avatar',
                'disk' => 'public',
                'path' => $user->avatar_path,
                'original_name' => $user->avatar_original_name ?: basename($user->avatar_path),
                'size_bytes' => $size,
                'url' => $user->avatar_url,
            ];
        }

        foreach ($stories as $story) {
            if ($story->poster_path && Storage::disk('public')->exists($story->poster_path)) {
                $size = Storage::disk('public')->size($story->poster_path);
                $totalBytes += $size;
                $publicFiles[] = [
                    'category' => 'poster',
                    'story_id' => $story->id,
                    'story_title' => $story->title,
                    'disk' => 'public',
                    'path' => $story->poster_path,
                    'original_name' => $story->poster_original_name ?: basename($story->poster_path),
                    'size_bytes' => $size,
                    'url' => $story->poster_url,
                ];
            }

            if ($story->attachment_path && Storage::disk('local')->exists($story->attachment_path)) {
                $size = Storage::disk('local')->size($story->attachment_path);
                $totalBytes += $size;
                $privateFiles[] = [
                    'category' => 'attachment',
                    'story_id' => $story->id,
                    'story_title' => $story->title,
                    'disk' => 'local (private)',
                    'path' => $story->attachment_path,
                    'original_name' => $story->attachment_original_name ?: basename($story->attachment_path),
                    'size_bytes' => $size,
                    'download_url' => $story->attachment_download_url,
                ];
            }
        }

        return response()->json([
            'summary' => [
                'public_file_count' => count($publicFiles),
                'private_file_count' => count($privateFiles),
                'total_file_count' => count($publicFiles) + count($privateFiles),
                'total_bytes' => $totalBytes,
                'total_kb' => round($totalBytes / 1024, 2),
            ],
            'files' => [
                'public' => $publicFiles,
                'private' => $privateFiles,
            ],
        ]);
    }
}
