<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComplaintApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniWithRoom;
    private User $penghuniWithoutRoom;
    private Room $room;
    private string $adminToken;
    private string $penghuniWithRoomToken;
    private string $penghuniWithoutRoomToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->room = Room::create([
            'room_number' => 'B202',
            'type' => 'Deluxe',
            'price' => 1800000,
            'capacity' => 2,
            'facilities' => 'AC, WiFi, Kamar Mandi Dalam',
            'status' => 'available',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Kost',
            'email' => 'admin@kost.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        $this->adminToken = $this->admin->createToken('admin_token')->plainTextToken;

        $this->penghuniWithRoom = User::create([
            'name' => 'Penghuni Berkamar',
            'email' => 'penghuni1@kost.com',
            'password' => Hash::make('password'),
            'role' => 'penghuni',
            'room_id' => $this->room->id,
        ]);
        $this->penghuniWithRoomToken = $this->penghuniWithRoom->createToken('penghuni1_token')->plainTextToken;

        $this->penghuniWithoutRoom = User::create([
            'name' => 'Penghuni Tanpa Kamar',
            'email' => 'penghuni2@kost.com',
            'password' => Hash::make('password'),
            'role' => 'penghuni',
            'room_id' => null,
        ]);
        $this->penghuniWithoutRoomToken = $this->penghuniWithoutRoom->createToken('penghuni2_token')->plainTextToken;
    }

    /**
     * AC-1: Penghuni yang belum menempati kamar (room_id = null) ditolak 422.
     */
    public function test_penghuni_without_room_cannot_create_complaint_returns_422(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithoutRoomToken)
            ->postJson('/api/complaints', [
                'title' => 'Lampu koridor mati',
                'category' => 'listrik',
                'description' => 'Lampu depan kamar mati total sejak sore hari kemarin.',
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('complaints', 0);
    }

    /**
     * AC-3: Penghuni berkamar dapat membuat keluhan (201) dengan ticket_code unik & status open.
     */
    public function test_penghuni_with_room_can_create_complaint_and_returns_201(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
            ->postJson('/api/complaints', [
                'title' => 'AC kamar tidak dingin',
                'category' => 'listrik',
                'description' => 'AC sudah dinyalakan suhu 16C tetapi anginnya tidak dingin sejak semalam.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'AC kamar tidak dingin')
            ->assertJsonPath('data.category', 'listrik')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.room_id', $this->room->id)
            ->assertJsonPath('data.user_id', $this->penghuniWithRoom->id);

        $ticketCode = $response->json('data.ticket_code');
        $this->assertNotEmpty($ticketCode);
        $this->assertStringStartsWith('CMP-', $ticketCode);

        $this->assertDatabaseHas('complaints', [
            'ticket_code' => $ticketCode,
            'user_id' => $this->penghuniWithRoom->id,
            'room_id' => $this->room->id,
            'status' => 'open',
        ]);
    }

    /**
     * AC-2: Batas maksimal 2 keluhan open per penghuni; pengajuan ke-3 ditolak 422.
     */
    public function test_penghuni_cannot_have_more_than_two_open_complaints_returns_422(): void
    {
        for ($i = 1; $i <= 2; $i++) {
            $res = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
                ->postJson('/api/complaints', [
                    'title' => "Keluhan ke-{$i}",
                    'category' => 'perabotan',
                    'description' => "Deskripsi lengkap untuk keluhan fasilitas kamar nomor {$i}.",
                ]);
            $res->assertStatus(201);
        }

        // Keluhan ke-3 saat 2 keluhan masih open harus ditolak 422
        $thirdResponse = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
            ->postJson('/api/complaints', [
                'title' => 'Keluhan ke-3 yang harus ditolak',
                'category' => 'internet',
                'description' => 'WiFi kamar sering terputus setiap sepuluh menit sekali.',
            ]);

        $thirdResponse->assertStatus(422);
        $this->assertDatabaseCount('complaints', 2);
    }

    /**
     * AC-4: Penghuni tidak boleh menandai keluhan resolved (403); hanya admin yang boleh (200),
     * dan keluhan yang sudah resolved tidak bisa di-resolve ulang (422).
     */
    public function test_only_admin_can_resolve_complaint_and_cannot_resolve_twice(): void
    {
        $createRes = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
            ->postJson('/api/complaints', [
                'title' => 'Keran kamar mandi bocor',
                'category' => 'air',
                'description' => 'Keran air menetes terus menerus meskipun sudah ditutup rapat.',
            ]);
        $createRes->assertStatus(201);
        $complaintId = $createRes->json('data.id');

        // Penghuni mencoba resolve -> 403 Forbidden
        $penghuniResolve = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
            ->patchJson("/api/complaints/{$complaintId}/resolve");
        $penghuniResolve->assertStatus(403);

        // Admin resolve -> 200 OK
        $adminResolve = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/complaints/{$complaintId}/resolve");
        $adminResolve->assertStatus(200)
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolved_by', $this->admin->id);

        // Admin resolve ulang -> 422 Unprocessable Entity
        $secondResolve = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->patchJson("/api/complaints/{$complaintId}/resolve");
        $secondResolve->assertStatus(422);
    }

    /**
     * GET /api/complaints: Penghuni hanya melihat miliknya, Admin melihat seluruh keluhan.
     */
    public function test_index_returns_own_complaints_for_penghuni_and_all_for_admin(): void
    {
        $otherRoom = Room::create([
            'room_number' => 'C301',
            'type' => 'Standard',
            'price' => 1200000,
            'capacity' => 1,
            'facilities' => 'Kasur, Kipas',
            'status' => 'available',
        ]);

        $otherPenghuni = User::create([
            'name' => 'Penghuni Lain',
            'email' => 'other@kost.com',
            'password' => Hash::make('password'),
            'role' => 'penghuni',
            'room_id' => $otherRoom->id,
        ]);

        Complaint::create([
            'ticket_code' => 'CMP-20261129-0001',
            'user_id' => $this->penghuniWithRoom->id,
            'room_id' => $this->room->id,
            'title' => 'Keluhan Saya',
            'category' => 'listrik',
            'description' => 'Stop kontak tidak berfungsi dengan baik.',
            'status' => 'open',
        ]);

        Complaint::create([
            'ticket_code' => 'CMP-20261129-0002',
            'user_id' => $otherPenghuni->id,
            'room_id' => $otherRoom->id,
            'title' => 'Keluhan Orang Lain',
            'category' => 'air',
            'description' => 'Air shower mengalir sangat kecil.',
            'status' => 'open',
        ]);

        $penghuniList = $this->withHeader('Authorization', 'Bearer ' . $this->penghuniWithRoomToken)
            ->getJson('/api/complaints');
        $penghuniList->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Keluhan Saya');

        $adminList = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/complaints');
        $adminList->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
