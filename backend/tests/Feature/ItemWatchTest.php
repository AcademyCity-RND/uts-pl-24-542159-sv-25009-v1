<?php

namespace Tests\Feature;

use App\Models\LostItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemWatchTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email, string $name = 'Mahasiswa Test', string $role = 'user'): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password123'),
            'phone_number' => '081234567890',
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createLostItem(
        User $owner,
        string $status = 'approved',
        int $hoursAgo = 2,
        string $name = 'Barang Kampus'
    ): LostItem {
        $item = new LostItem([
            'item_name' => $name,
            'category' => 'lost',
            'location' => 'Gedung Kuliah Utama',
            'current_storage' => 'Pos Satpam',
            'contact_info' => '081299998888',
            'reporter_contact_info' => null,
            'chronology' => 'Tertinggal di ruang kelas setelah perkuliahan selesai.',
        ]);
        $item->user_id = $owner->id;
        $item->status = $status;

        if ($status === 'approved') {
            $item->approved_at = now()->subHours($hoursAgo);
        } elseif ($status === 'resolved') {
            $item->approved_at = now()->subHours($hoursAgo + 5);
            $item->resolved_at = now()->subHours($hoursAgo);
        }

        $item->save();

        return $item;
    }

    public function test_guest_cannot_access_watch_endpoints(): void
    {
        $owner = $this->createUser('owner@example.com');
        $item = $this->createLostItem($owner);

        $this->getJson('/api/watches')->assertStatus(401);
        $this->postJson("/api/items/{$item->id}/watch", ['note' => 'Cek pos satpam'])
            ->assertStatus(401);
        $this->deleteJson("/api/items/{$item->id}/watch")->assertStatus(401);
    }

    public function test_authenticated_user_can_watch_approved_active_item_with_optional_note_and_list_watches(): void
    {
        $owner = $this->createUser('owner@example.com', 'Pemilik');
        $watcher = $this->createUser('watcher@example.com', 'Pemantau');

        $item1 = $this->createLostItem($owner, 'approved', 2, 'Laptop ASUS ROG');
        $item2 = $this->createLostItem($owner, 'approved', 4, 'Dompet Kulit Coklat');

        $token = $watcher->createToken('auth_token')->plainTextToken;

        $firstResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item1->id}/watch", [
                'note' => 'Sudah dicek ke meja sirkulasi lantai 2',
            ]);

        $firstResponse->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'lost_item_id',
                    'note',
                    'created_at',
                    'updated_at',
                    'lost_item' => [
                        'id',
                        'user_id',
                        'item_name',
                        'category',
                        'location',
                        'status',
                        'is_expired',
                        'remaining_seconds',
                    ],
                ],
            ])
            ->assertJsonPath('data.user_id', $watcher->id)
            ->assertJsonPath('data.lost_item_id', $item1->id)
            ->assertJsonPath('data.note', 'Sudah dicek ke meja sirkulasi lantai 2')
            ->assertJsonPath('data.lost_item.item_name', 'Laptop ASUS ROG');

        $secondResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item2->id}/watch");

        $secondResponse->assertStatus(201)
            ->assertJsonPath('data.note', null);

        $listResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/watches');

        $listResponse->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('meta.max_limit', 3);
    }

    public function test_fourth_watch_is_rejected_with_422_and_deleting_one_frees_slot(): void
    {
        $owner = $this->createUser('owner@example.com', 'Pemilik');
        $watcher = $this->createUser('watcher@example.com', 'Pemantau');

        $item1 = $this->createLostItem($owner, 'approved', 2, 'Barang 1');
        $item2 = $this->createLostItem($owner, 'approved', 2, 'Barang 2');
        $item3 = $this->createLostItem($owner, 'approved', 2, 'Barang 3');
        $item4 = $this->createLostItem($owner, 'approved', 2, 'Barang 4');

        $token = $watcher->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item1->id}/watch")
            ->assertStatus(201);
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item2->id}/watch")
            ->assertStatus(201);
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item3->id}/watch")
            ->assertStatus(201);

        $fourthResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item4->id}/watch");

        $fourthResponse->assertStatus(422);
        $this->assertDatabaseCount('item_watches', 3);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/items/{$item1->id}/watch")
            ->assertStatus(200);

        $this->assertDatabaseCount('item_watches', 2);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item4->id}/watch")
            ->assertStatus(201);

        $this->assertDatabaseCount('item_watches', 3);
        $this->assertDatabaseHas('item_watches', [
            'user_id' => $watcher->id,
            'lost_item_id' => $item4->id,
        ]);
    }

    public function test_owner_cannot_watch_own_item(): void
    {
        $owner = $this->createUser('owner@example.com');
        $ownItem = $this->createLostItem($owner, 'approved', 2, 'Kunci Motor');
        $token = $owner->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$ownItem->id}/watch")
            ->assertStatus(422);

        $this->assertDatabaseCount('item_watches', 0);
    }

    public function test_cannot_watch_non_approved_or_expired_item(): void
    {
        $owner = $this->createUser('owner@example.com');
        $watcher = $this->createUser('watcher@example.com');

        $pendingItem = $this->createLostItem($owner, 'pending', 0, 'Barang Pending');
        $resolvedItem = $this->createLostItem($owner, 'resolved', 10, 'Barang Resolved');
        $expiredItem = $this->createLostItem($owner, 'approved', 73, 'Barang Expired');

        $token = $watcher->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$pendingItem->id}/watch")
            ->assertStatus(409);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$resolvedItem->id}/watch")
            ->assertStatus(409);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$expiredItem->id}/watch")
            ->assertStatus(409);

        $this->assertDatabaseCount('item_watches', 0);
    }

    public function test_duplicate_watch_returns_409_invalid_note_returns_422_and_missing_returns_404(): void
    {
        $owner = $this->createUser('owner@example.com');
        $watcher = $this->createUser('watcher@example.com');

        $item1 = $this->createLostItem($owner, 'approved', 2, 'Barang Satu');
        $item2 = $this->createLostItem($owner, 'approved', 2, 'Barang Dua');

        $token = $watcher->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item1->id}/watch")
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item1->id}/watch")
            ->assertStatus(409);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/items/{$item2->id}/watch", [
                'note' => str_repeat('a', 151),
            ])
            ->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/items/99999/watch')
            ->assertStatus(404);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/items/{$item2->id}/watch")
            ->assertStatus(404);
    }

    public function test_database_enforces_unique_constraint_on_user_and_lost_item(): void
    {
        $owner = $this->createUser('owner@example.com');
        $watcher = $this->createUser('watcher@example.com');
        $item = $this->createLostItem($owner, 'approved', 2, 'Barang Unik');

        DB::table('item_watches')->insert([
            'user_id' => $watcher->id,
            'lost_item_id' => $item->id,
            'note' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('item_watches')->insert([
            'user_id' => $watcher->id,
            'lost_item_id' => $item->id,
            'note' => 'Duplikat langsung di database',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
