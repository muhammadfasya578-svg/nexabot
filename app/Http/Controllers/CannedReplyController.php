<?php

namespace App\Http\Controllers;

use App\Models\CannedReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CannedReplyController extends Controller
{
    /**
     * Get user's canned replies.
     */
    public function index()
    {
        $count = CannedReply::where('user_id', Auth::id())->count();
        if ($count === 0) {
            CannedReply::create([
                'user_id' => Auth::id(),
                'shortcut' => 'halo',
                'text' => 'Halo! Terima kasih telah menghubungi kami. Ada yang bisa kami bantu hari ini?',
            ]);
            CannedReply::create([
                'user_id' => Auth::id(),
                'shortcut' => 'bayar',
                'text' => 'Silakan lakukan pembayaran ke rekening BCA 123-456-7890 a/n NexaBot. Kirimkan bukti pembayaran ke sini jika sudah selesai. Terima kasih!',
            ]);
            CannedReply::create([
                'user_id' => Auth::id(),
                'shortcut' => 'harga',
                'text' => "Daftar Paket NexaBot:\n1. Starter: Rp 99k/bln\n2. Pro: Rp 199k/bln\n3. Enterprise: Hubungi kami",
            ]);
        }

        $replies = CannedReply::where('user_id', Auth::id())
            ->orderBy('shortcut', 'asc')
            ->get();

        return response()->json($replies);
    }

    /**
     * Store a new canned reply.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'shortcut' => 'required|string|max:50|alpha_dash',
            'text' => 'required|string|max:2048',
        ]);

        // Clean shortcut to remove leading '/' if entered
        $shortcut = ltrim(strtolower($validated['shortcut']), '/');

        // Check for uniqueness for this user
        $exists = CannedReply::where('user_id', Auth::id())
            ->where('shortcut', $shortcut)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'error' => 'Shortcut sudah digunakan.'
            ], 422);
        }

        $reply = CannedReply::create([
            'user_id' => Auth::id(),
            'shortcut' => $shortcut,
            'text' => $validated['text'],
        ]);

        return response()->json([
            'success' => true,
            'reply' => $reply,
        ]);
    }

    /**
     * Delete a canned reply.
     */
    public function destroy(CannedReply $cannedReply)
    {
        if ($cannedReply->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized.'
            ], 403);
        }

        $cannedReply->delete();

        return response()->json([
            'success' => true
        ]);
    }
}
