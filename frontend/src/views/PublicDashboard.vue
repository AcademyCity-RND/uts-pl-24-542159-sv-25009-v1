<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api, { type ApiErrorDetail } from '../services/api'
import CardItem from '../components/CardItem.vue'
import { useAuthStore } from '../stores/auth'
import type { LostItem, PaginatedResponse, ItemWatch, WatchListResponse } from '../types/api'

const authStore = useAuthStore()

const items = ref<LostItem[]>([])
const loading = ref(true)
const errorMessage = ref('')
const isNetworkError = ref(false)

// State Pantauan Barang (P11b)
const watches = ref<ItemWatch[]>([])
const watchCount = ref(0)
const watchMaxLimit = ref(3)
const watchLoading = ref(false)
const watchError = ref('')
const removingWatchId = ref<number | null>(null)

// Filter & Search State
const searchQuery = ref('')
const selectedType = ref<'all' | 'lost' | 'found'>('all')

async function fetchPublicItems() {
  loading.value = true
  errorMessage.value = ''
  isNetworkError.value = false

  try {
    const response = await api.get<PaginatedResponse<LostItem>>('/public/items', { params: { per_page: 50 } })
    items.value = response.data.data || []
  } catch (error: unknown) {
    const err = error as ApiErrorDetail
    isNetworkError.value = !!err.isNetworkError
    errorMessage.value = err.message || 'Gagal memuat daftar barang publik.'
  } finally {
    loading.value = false
  }
}

// Client-side search and category filtering
const filteredItems = computed(() => {
  return items.value.filter(item => {
    // Filter kategori lost/found
    if (selectedType.value !== 'all' && item.category !== selectedType.value) {
      return false
    }
    // Filter pencarian nama / lokasi
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.toLowerCase().trim()
      const matchName = item.item_name?.toLowerCase().includes(q)
      const matchLoc = item.location?.toLowerCase().includes(q)
      return matchName || matchLoc
    }
    return true
  })
})

async function fetchWatches() {
  if (!authStore.isAuthenticated) {
    watches.value = []
    watchCount.value = 0
    return
  }

  watchLoading.value = true
  watchError.value = ''
  try {
    const response = await api.get<WatchListResponse>('/watches')
    watches.value = response.data.data || []
    watchCount.value = response.data.meta?.count ?? watches.value.length
    watchMaxLimit.value = response.data.meta?.max_limit ?? 3
  } catch (error: unknown) {
    const err = error as ApiErrorDetail
    watchError.value = err.message || 'Gagal memuat daftar pantauan Anda.'
  } finally {
    watchLoading.value = false
  }
}

async function removeWatch(lostItemId: number) {
  removingWatchId.value = lostItemId
  watchError.value = ''
  try {
    await api.delete(`/items/${lostItemId}/watch`)
    await fetchWatches()
  } catch (error: unknown) {
    const err = error as ApiErrorDetail
    watchError.value = err.message || 'Gagal melepas pantauan barang.'
  } finally {
    removingWatchId.value = null
  }
}

onMounted(() => {
  fetchPublicItems()
  if (authStore.isAuthenticated) {
    fetchWatches()
  }
})
</script>

<template>
  <div class="public-dashboard container">
    <!-- Hero Header -->
    <section class="hero-section">
      <div class="hero-content">
        <h1 class="hero-title">Papan Informasi Lost &amp; Found Kampus</h1>
        <p class="hero-subtitle">
          Temukan barang yang hilang atau laporkan barang temuan Anda. Informasi terverifikasi anti-tenggelam.
        </p>
      </div>
      <a href="/report" class="btn btn-cta hero-report-cta">
        + Laporkan Barang
      </a>

      <!-- Search & Quick Filters -->
      <div class="search-filter-bar">
        <div class="search-input-wrapper">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input
            v-model="searchQuery"
            type="text"
            class="search-input"
            placeholder="Cari nama barang atau lokasi..."
            aria-label="Cari barang"
          />
        </div>

        <!-- Filter Chips (Type) -->
        <div class="filter-chips">
          <button
            type="button"
            :class="['chip', { 'chip-active': selectedType === 'all' }]"
            @click="selectedType = 'all'"
          >
            Semua
          </button>
          <button
            type="button"
            :class="['chip', { 'chip-active': selectedType === 'lost' }]"
            @click="selectedType = 'lost'"
          >
            🔴 Kehilangan
          </button>
          <button
            type="button"
            :class="['chip', { 'chip-active': selectedType === 'found' }]"
            @click="selectedType = 'found'"
          >
            🟢 Ditemukan
          </button>
        </div>
      </div>
    </section>

    <!-- Panel Ringkas Pantauan Saya (Khusus User Login — P11b) -->
    <section v-if="authStore.isAuthenticated" class="watchlist-section" aria-label="Pantauan Saya">
      <div class="watchlist-header">
        <h2 class="watchlist-title">⭐ Pantauan Saya ({{ watchCount }}/{{ watchMaxLimit }})</h2>
        <span class="watchlist-hint">Maksimal 3 barang aktif sekaligus</span>
      </div>

      <div v-if="watchError" class="watchlist-error">{{ watchError }}</div>

      <div v-if="watchLoading" class="watchlist-empty">
        Memuat daftar pantauan...
      </div>

      <div v-else-if="watches.length === 0" class="watchlist-empty">
        Belum ada barang yang dipantau. Buka detail barang milik pengguna lain lalu klik <strong>Pantau Barang</strong>.
      </div>

      <div v-else class="watchlist-grid">
        <div v-for="watch in watches" :key="watch.id" class="watchlist-card">
          <div class="watchlist-card-top">
            <span :class="['badge', watch.lost_item?.category === 'lost' ? 'badge-lost' : 'badge-found']">
              {{ watch.lost_item?.category === 'lost' ? 'Barang Hilang' : 'Barang Temuan' }}
            </span>
            <span class="watchlist-location">{{ watch.lost_item?.location || '-' }}</span>
          </div>

          <h3 class="watchlist-item-name">{{ watch.lost_item?.item_name || `Barang #${watch.lost_item_id}` }}</h3>

          <p v-if="watch.note" class="watchlist-note">Catatan: {{ watch.note }}</p>

          <div class="watchlist-card-actions">
            <a :href="`/detail?id=${watch.lost_item_id}`" class="watchlist-detail-link">
              Detail &rarr;
            </a>
            <button
              type="button"
              class="btn btn-danger watchlist-remove-btn"
              :disabled="removingWatchId === watch.lost_item_id"
              @click="removeWatch(watch.lost_item_id)"
            >
              {{ removingWatchId === watch.lost_item_id ? 'Melepas...' : 'Lepas' }}
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- State: Error Jaringan / 5xx -->
    <div v-if="errorMessage" class="error-banner">
      <div class="error-content">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <p>{{ errorMessage }}</p>
      </div>
      <button type="button" class="btn btn-secondary btn-sm" @click="fetchPublicItems">
        Coba Lagi
      </button>
    </div>

    <!-- State: Loading Shimmer/Skeleton -->
    <div v-else-if="loading" class="items-grid">
      <div v-for="i in 6" :key="i" class="card-skeleton">
        <div class="skeleton-img"></div>
        <div class="skeleton-content">
          <div class="skeleton-line" style="width: 40%;"></div>
          <div class="skeleton-line" style="width: 80%;"></div>
          <div class="skeleton-line" style="width: 60%;"></div>
        </div>
      </div>
    </div>

    <!-- State: Data Kosong -->
    <div v-else-if="filteredItems.length === 0" class="empty-state">
      <div class="empty-icon" aria-hidden="true">📦</div>
      <h3 class="empty-title">Tidak ada barang yang cocok</h3>
      <p class="empty-desc">
        Belum ada laporan barang yang aktif atau sesuai dengan kriteria pencarian Anda.
      </p>
      <a href="/report" class="btn btn-cta">
        Laporkan Barang Sekarang
      </a>
    </div>

    <!-- State: Grid Barang Aktif -->
    <div v-else class="items-grid">
      <CardItem
        v-for="item in filteredItems"
        :key="item.id"
        :item="item"
      />
    </div>
  </div>
</template>

<style scoped>
.public-dashboard {
  padding-top: var(--space-8);
  padding-bottom: var(--space-10);
}

.hero-section {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--space-6);
  margin-bottom: var(--space-8);
}

.hero-content {
  max-width: 680px;
}

.hero-report-cta {
  flex-shrink: 0;
}

.hero-title {
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.03em;
  color: var(--color-text);
  line-height: 1.2;
  margin-bottom: var(--space-2);
}

@media (max-width: 640px) {
  .hero-section {
    align-items: flex-start;
  }

  .hero-title {
    font-size: 24px;
  }

  .hero-report-cta {
    width: 100%;
  }
}

.hero-subtitle {
  font-size: 15px;
  color: var(--color-muted);
}

.search-filter-bar {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

@media (min-width: 768px) {
  .search-filter-bar {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
  }
}

.search-input-wrapper {
  position: relative;
  flex: 1;
  max-width: 520px;
}

.search-icon {
  position: absolute;
  top: 50%;
  left: 14px;
  transform: translateY(-50%);
  color: var(--color-muted);
  pointer-events: none;
}

.search-input {
  width: 100%;
  height: 44px;
  padding-left: 42px;
  padding-right: 14px;
  background-color: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  color: var(--color-text);
}

.search-input:focus {
  border-color: var(--color-primary);
  box-shadow: var(--ring-focus);
}

.filter-chips {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  overflow-x: auto;
  padding-bottom: 4px;
}

.chip {
  padding: 8px 16px;
  border-radius: var(--radius-full);
  font-size: 13px;
  font-weight: 500;
  border: 1px solid var(--color-border);
  background-color: var(--color-card);
  color: var(--color-text);
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.15s ease;
}

.chip:hover {
  background-color: var(--color-surface-soft);
}

.chip-active {
  background-color: var(--color-primary);
  color: #FFFFFF;
  border-color: var(--color-primary);
}

[data-theme="dark"] .chip-active {
  color: #0F172A;
}

/* Responsif Grid: 1 col mobile, 2 col tablet, 3 col desktop */
.items-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: var(--space-4);
}

@media (min-width: 640px) {
  .items-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (min-width: 1024px) {
  .items-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

/* Error Banner */
.error-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: var(--space-4) var(--space-6);
  border-radius: var(--radius-md);
  border: 1px solid var(--color-danger);
  background-color: rgba(185, 28, 28, 0.08);
  color: var(--color-danger);
  margin-bottom: var(--space-6);
}

.error-content {
  display: flex;
  align-items: center;
  gap: var(--space-3);
  font-weight: 500;
}

/* Empty State */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: var(--space-10) var(--space-4);
  background-color: var(--color-card);
  border: 1px dashed var(--color-border);
  border-radius: var(--radius-lg);
}

.empty-icon {
  font-size: 48px;
  margin-bottom: var(--space-2);
}

.empty-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--color-text);
  margin-bottom: var(--space-1);
}

.empty-desc {
  font-size: 14px;
  color: var(--color-muted);
  max-width: 400px;
  margin-bottom: var(--space-6);
}

/* Shimmer Loading Skeleton */
.card-skeleton {
  background-color: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  overflow: hidden;
  height: 280px;
  display: flex;
  flex-direction: column;
}

.skeleton-img {
  height: 140px;
  background-color: var(--color-surface-soft);
  animation: pulse 1.5s infinite;
}

.skeleton-content {
  padding: var(--space-4);
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
}

.skeleton-line {
  height: 12px;
  background-color: var(--color-surface-soft);
  border-radius: var(--radius-sm);
  animation: pulse 1.5s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Watchlist Section (P11b) */
.watchlist-section {
  background-color: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  padding: var(--space-4) var(--space-6);
  margin-bottom: var(--space-8);
  box-shadow: var(--shadow-card);
}

.watchlist-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-2);
  margin-bottom: var(--space-4);
}

.watchlist-title {
  font-size: 17px;
  font-weight: 700;
  color: var(--color-text);
}

.watchlist-hint {
  font-size: 12px;
  color: var(--color-muted);
}

.watchlist-error {
  padding: var(--space-3);
  border-radius: var(--radius-md);
  border: 1px solid var(--color-danger);
  background-color: rgba(185, 28, 28, 0.08);
  color: var(--color-danger);
  font-size: 13px;
  margin-bottom: var(--space-3);
}

.watchlist-empty {
  font-size: 13px;
  color: var(--color-muted);
  padding: var(--space-3);
  border-radius: var(--radius-md);
  background-color: var(--color-surface-soft);
}

.watchlist-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: var(--space-4);
}

@media (min-width: 768px) {
  .watchlist-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

.watchlist-card {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  padding: var(--space-4);
  background-color: var(--color-surface-soft);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
}

.watchlist-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-2);
}

.watchlist-location {
  font-size: 12px;
  color: var(--color-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.watchlist-item-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--color-text);
}

.watchlist-note {
  font-size: 12px;
  color: var(--color-muted);
  word-break: break-word;
}

.watchlist-card-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-2);
  margin-top: auto;
  padding-top: var(--space-2);
  border-top: 1px solid var(--color-border);
}

.watchlist-detail-link {
  font-size: 13px;
  font-weight: 600;
  color: var(--color-primary);
}

.watchlist-detail-link:hover {
  text-decoration: underline;
}

.watchlist-remove-btn {
  min-height: 34px;
  padding: 6px 12px;
  font-size: 12px;
}
</style>
