<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    /**
     * Batas maksimal keluhan berstatus open per penghuni dalam satu waktu.
     */
    private const MAX_OPEN_COMPLAINTS = 2;

    /**
     * Menampilkan daftar laporan keluhan.
     * Admin melihat seluruh keluhan; Penghuni hanya melihat miliknya sendiri.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Complaint::with(['user:id,name', 'room:id,room_number,type', 'resolver:id,name'])
            ->latest();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'message' => 'Daftar keluhan berhasil dimuat',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * Mengajukan laporan keluhan fasilitas kamar baru.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->room_id) {
            return response()->json([
                'message' => 'Anda harus menempati kamar terlebih dahulu sebelum mengajukan keluhan.',
            ], 422);
        }

        $openCount = Complaint::where('user_id', $user->id)
            ->where('status', 'open')
            ->count();

        if ($openCount >= self::MAX_OPEN_COMPLAINTS) {
            return response()->json([
                'message' => 'Batas maksimal 2 keluhan aktif (open) telah tercapai. Harap tunggu admin menyelesaikan keluhan sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'category' => 'required|string|in:listrik,air,internet,perabotan,lainnya',
            'description' => 'required|string|min:10',
        ]);

        $ticketCode = $this->generateUniqueTicketCode();

        $complaint = Complaint::create([
            'ticket_code' => $ticketCode,
            'user_id' => $user->id,
            'room_id' => $user->room_id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'status' => 'open',
        ]);

        Log::info('Berhasil menyimpan laporan keluhan kamar', [
            'who' => [
                'user_id' => $user->id,
                'role' => $user->role,
            ],
            'doing' => 'simpan_data_keluhan',
            'reason' => 'Penghuni melaporkan kendala fasilitas pada kamar yang ditempati',
            'complaint_id' => $complaint->id,
            'ticket_code' => $complaint->ticket_code,
            'room_id' => $complaint->room_id,
            'category' => $complaint->category,
        ]);

        return response()->json([
            'message' => 'Laporan keluhan berhasil dikirim',
            'data' => $complaint->load(['user:id,name', 'room:id,room_number,type']),
        ], 201);
    }

    /**
     * Menandai keluhan sebagai selesai (Admin Only).
     */
    public function resolve(Request $request, string|int $id): JsonResponse
    {
        $complaint = Complaint::find($id);

        if (! $complaint) {
            return response()->json([
                'message' => 'Keluhan tidak ditemukan',
            ], 404);
        }

        if ($complaint->status === 'resolved') {
            return response()->json([
                'message' => 'Keluhan ini sudah berstatus resolved sebelumnya.',
            ], 422);
        }

        $admin = $request->user();

        $complaint->update([
            'status' => 'resolved',
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
        ]);

        Log::info('Berhasil menyelesaikan laporan keluhan kamar', [
            'who' => [
                'user_id' => $admin->id,
                'role' => $admin->role,
            ],
            'doing' => 'resolve_keluhan',
            'reason' => 'Admin menandai laporan keluhan fasilitas kamar telah selesai ditangani',
            'complaint_id' => $complaint->id,
            'ticket_code' => $complaint->ticket_code,
        ]);

        return response()->json([
            'message' => 'Keluhan berhasil ditandai selesai',
            'data' => $complaint->fresh()->load(['user:id,name', 'room:id,room_number,type', 'resolver:id,name']),
        ], 200);
    }

    /**
     * Menghasilkan kode tiket unik berformat CMP-YYYYMMDD-XXXX.
     */
    private function generateUniqueTicketCode(): string
    {
        do {
            $code = 'CMP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (Complaint::where('ticket_code', $code)->exists());

        return $code;
    }
}
