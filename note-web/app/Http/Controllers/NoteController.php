<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
class NoteController extends Controller
{
    public function index(Request $request)
    {
        // Lay id cua nguoi dang dang nhap
        $userId = $request->user()->id;

        // Tao key rieng cho danh sach note cua tung user
        $cacheKey = 'user_notes_' . $userId;

        // Kiem tra Cache truoc, neu chua co thi lay tu database
        $notes = Cache::remember($cacheKey, 300, function () use ($userId) {
            return DB::table('notes')
                ->where('user_id', $userId)
                ->get();
        });

        return response()->json($notes, 200);
    }

    public function update(Request $request, $id)
    {
        // Lay id user dang dang nhap qua Sanctum
        $userId = $request->user()->id;

        // Tim note theo id cua user (khong co hoac khong phai cua user dang tim thi tra ve 404)
        $note = Note::where('id', $id)
            ->where('user_id', $userId)
            ->firstOrFail();

        // Kiem tra du lieu gui len
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
        ]);

        // Gan gia tri moi vao note va luu xuong database
        $note->fill($validated);
        $note->save();
        Cache::forget('user_notes_' . $userId);
        
        // Tra ve note da cap nhat kem ma 200
        return response()->json($note, 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $note = Note::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        // Xoa Cache cu sau khi tao note moi
        Cache::forget('user_notes_' . $request->user()->id);

        return response()->json($note, 201);
    }

    public function destroy(Request $request, $id)
        {
            // Tìm note theo id và user đang đăng nhập (không tồn tại hoặc không phải của user sẽ trả về 404)
            $note = Note::where('id', $id)
                ->where('user_id', $request->user()->id)
                ->firstOrFail();

            $note->delete();
            Cache::forget('user_notes_' . $request->user()->id);
            
            return response()->json([
                'message' => 'Note deleted successfully.'
            ], 200);
        }
}

