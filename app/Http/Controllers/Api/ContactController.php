<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'topic' => ['required', Rule::in(['general', 'partnership', 'feedback'])],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,txt', 'max:3072'],
        ], [
            'attachment.mimes' => 'Lampiran kontak harus berupa gambar (JPG/PNG/WEBP), PDF, atau TXT.',
            'attachment.max' => 'Ukuran lampiran maksimal 3 MB.',
        ]);

        $attachmentPath = null;
        $attachmentOriginal = null;
        $attachmentSize = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $attachmentPath = Storage::disk('local')->putFileAs(
                'contact-attachments',
                $file,
                'contact-'.Str::uuid().'.'.$ext
            );
            $attachmentOriginal = $file->getClientOriginalName();
            $attachmentSize = $file->getSize();
        }

        $record = ContactMessage::create([
            'user_id' => auth('api')->check() ? auth('api')->id() : null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'attachment_path' => $attachmentPath,
            'attachment_original_name' => $attachmentOriginal,
            'attachment_size' => $attachmentSize,
        ]);

        return response()->json([
            'message' => 'Pesan diterima dan tersimpan di server. Kami akan segera menghubungimu.',
            'data' => [
                'id' => $record->id,
                'has_attachment' => ! empty($record->attachment_path),
                'attachment_name' => $record->attachment_original_name,
            ],
        ], 201);
    }
}
