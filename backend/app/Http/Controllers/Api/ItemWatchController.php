<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemWatchRequest;
use App\Models\ItemWatch;
use App\Models\LostItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ItemWatchController extends Controller
{
    /**
     * Mengambil daftar pantauan barang milik pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $watches = ItemWatch::with('lostItem')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return response()->json([
            'message' => 'Daftar pantauan barang berhasil diambil.',
            'data' => $watches->map(fn (ItemWatch $watch) => $this->formatWatch($watch))->values(),
            'meta' => [
                'count' => $watches->count(),
                'max_limit' => ItemWatch::MAX_ACTIVE_WATCHES,
            ],
        ]);
    }

    /**
     * Menambahkan barang ke daftar pantauan pengguna (maksimal 3 aktif).
     */
    public function store(StoreItemWatchRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();
        $item = LostItem::findOrFail($id);
        $user = $request->user();

        if ($item->user_id === $user->id) {
            return response()->json([
                'message' => 'Anda tidak dapat memantau laporan barang milik Anda sendiri.',
            ], 422);
        }

        if ($item->status !== 'approved' || $item->is_expired) {
            return response()->json([
                'message' => 'Hanya barang berstatus disetujui (approved) dan belum kedaluwarsa yang dapat dipantau.',
            ], 409);
        }

        $rawNote = $validated['note'] ?? null;
        $trimmedNote = $rawNote !== null ? trim((string) $rawNote) : '';
        $note = $trimmedNote !== '' ? $trimmedNote : null;

        return DB::transaction(function () use ($user, $item, $note): JsonResponse {
            // Kunci baris pengguna untuk mencegah race condition melampaui kuota 3 pantauan
            User::whereKey($user->id)->lockForUpdate()->first();

            $alreadyWatched = ItemWatch::where('user_id', $user->id)
                ->where('lost_item_id', $item->id)
                ->exists();

            if ($alreadyWatched) {
                return response()->json([
                    'message' => 'Barang ini sudah ada dalam daftar pantauan Anda.',
                ], 409);
            }

            $activeCount = ItemWatch::where('user_id', $user->id)->count();
            if ($activeCount >= ItemWatch::MAX_ACTIVE_WATCHES) {
                return response()->json([
                    'message' => 'Maksimal hanya dapat memantau 3 barang sekaligus.',
                    'errors' => [
                        'watch_limit' => [
                            'Kuota maksimal 3 pantauan aktif telah tercapai. Hapus salah satu pantauan terlebih dahulu.',
                        ],
                    ],
                ], 422);
            }

            $watch = new ItemWatch();
            $watch->user_id = $user->id;
            $watch->lost_item_id = $item->id;
            $watch->note = $note;
            $watch->save();
            $watch->setRelation('lostItem', $item);

            Log::info('Barang ditambahkan ke daftar pantauan', [
                'event' => 'item_watch.created',
                'actor_id' => $user->id,
                'actor_role' => $user->role,
                'action' => 'create_item_watch',
                'lost_item_id' => $item->id,
                'has_note' => $note !== null,
            ]);

            return response()->json([
                'message' => 'Barang berhasil ditambahkan ke daftar pantauan.',
                'data' => $this->formatWatch($watch),
            ], 201);
        });
    }

    /**
     * Menghapus barang dari daftar pantauan pengguna.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $watch = ItemWatch::where('user_id', $request->user()->id)
            ->where('lost_item_id', $id)
            ->first();

        if (!$watch) {
            return response()->json([
                'message' => 'Barang tidak ditemukan dalam daftar pantauan Anda.',
            ], 404);
        }

        $watch->delete();

        return response()->json([
            'message' => 'Barang berhasil dihapus dari daftar pantauan.',
        ]);
    }

    /**
     * Format representasi ItemWatch sesuai kontrak OpenAPI tanpa membocorkan kontak privat.
     *
     * @return array<string, mixed>
     */
    private function formatWatch(ItemWatch $watch): array
    {
        $item = $watch->lostItem;

        return [
            'id' => $watch->id,
            'user_id' => $watch->user_id,
            'lost_item_id' => $watch->lost_item_id,
            'note' => $watch->note,
            'created_at' => $watch->created_at?->toIso8601String(),
            'updated_at' => $watch->updated_at?->toIso8601String(),
            'lost_item' => $item ? [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'item_name' => $item->item_name,
                'category' => $item->category,
                'location' => $item->location,
                'status' => $item->status,
                'image_path' => $item->image_path,
                'approved_at' => $item->approved_at?->toIso8601String(),
                'expires_at' => $item->expires_at,
                'is_expired' => $item->is_expired,
                'remaining_seconds' => $item->remaining_seconds,
            ] : null,
        ];
    }
}
