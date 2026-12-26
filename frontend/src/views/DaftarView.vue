<template>
  <div class="min-h-screen bg-slate-50">
    <header class="bg-white border-b border-slate-200">
      <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-slate-800">MyEvent</h1>
          <p class="text-xs text-slate-500">Pendaftaran Peserta</p>
        </div>
        <router-link to="/login" class="text-xs font-medium text-slate-600 hover:text-indigo-600">
          Masuk sebagai admin
        </router-link>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8">
      <h2 class="text-lg font-semibold text-slate-800 mb-4">Pilih event yang ingin kamu ikuti</h2>

      <p v-if="galatMuat" class="p-3 bg-red-50 text-red-600 rounded-lg text-sm border border-red-100">
        {{ galatMuat }}
      </p>
      <p v-else-if="events.length === 0" class="py-8 text-center text-slate-500 text-sm">
        Belum ada event.
      </p>

      <ul class="space-y-3">
        <li
          v-for="item in events"
          :key="item.id"
          class="bg-white rounded-xl border border-slate-200 p-5 flex items-center justify-between gap-4"
        >
          <div>
            <h3 class="font-semibold text-slate-800">{{ item.title }}</h3>
            <p class="text-sm text-slate-600 mt-1">{{ item.description }}</p>
            <p class="text-sm text-slate-500 mt-2">
              {{ formatTanggal(item.event_date) }}, {{ item.location }}
            </p>
            <p class="text-sm text-slate-500">
              {{ Number(item.price) === 0 ? 'Gratis' : 'Rp ' + Number(item.price).toLocaleString('id-ID') }}
            </p>
          </div>

          <div class="text-right shrink-0">
            <p class="text-sm text-slate-600 mb-2">Sisa {{ item.sisa_kuota }} kursi</p>
            <button
              :disabled="!bisaDaftar(item)"
              @click="bukaForm(item)"
              class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition disabled:bg-slate-200 disabled:text-slate-500"
            >
              {{ labelTombol(item) }}
            </button>
          </div>
        </li>
      </ul>
    </main>

    <div v-if="dipilih" class="fixed inset-0 bg-slate-900/40 flex items-center justify-center p-4">
      <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl border border-slate-200">
        <h3 class="text-lg font-bold text-slate-800">Daftar {{ dipilih.title }}</h3>

        <div v-if="berhasil" class="mt-4">
          <p class="p-3 bg-green-50 text-green-700 rounded-lg text-sm border border-green-100">{{ berhasil }}</p>
          <button
            @click="tutupForm"
            class="mt-4 w-full py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700"
          >
            Selesai
          </button>
        </div>

        <form v-else @submit.prevent="kirim" class="space-y-3 mt-4">
          <p v-if="galat" class="p-3 bg-red-50 text-red-600 rounded-lg text-sm border border-red-100">{{ galat }}</p>
          <div>
            <label for="nama" class="block text-sm font-medium text-slate-600 mb-1">Nama</label>
            <input
              id="nama"
              v-model="form.name"
              type="text"
              required
              maxlength="255"
              class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"
            />
          </div>
          <div>
            <label for="email" class="block text-sm font-medium text-slate-600 mb-1">Email</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              maxlength="255"
              class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm"
            />
          </div>
          <div class="flex justify-end space-x-2 pt-2">
            <button
              type="button"
              @click="tutupForm"
              class="px-4 py-2 border rounded-lg text-slate-600 text-sm hover:bg-slate-100"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="mengirim"
              class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50"
            >
              {{ mengirim ? 'Mengirim...' : 'Daftar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import apiClient from '../api/axios';

const events = ref([]);
const galatMuat = ref('');
const dipilih = ref(null);
const form = ref({ name: '', email: '' });
const galat = ref('');
const berhasil = ref('');
const mengirim = ref(false);

const muatEvent = async () => {
  try {
    const response = await apiClient.get('/public/events');
    events.value = response.data;
    galatMuat.value = '';
  } catch (error) {
    galatMuat.value = 'Daftar event gagal dimuat. Coba muat ulang halaman ini.';
  }
};

const bisaDaftar = (item) => item.pendaftaran_dibuka && item.sisa_kuota > 0;

const labelTombol = (item) => {
  if (!item.pendaftaran_dibuka) return 'Ditutup';
  if (item.sisa_kuota === 0) return 'Penuh';
  return 'Daftar';
};

const formatTanggal = (tanggal) =>
  new Date(`${tanggal}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

const bukaForm = (item) => {
  dipilih.value = item;
  form.value = { name: '', email: '' };
  galat.value = '';
  berhasil.value = '';
};

const tutupForm = () => {
  dipilih.value = null;
};

const kirim = async () => {
  mengirim.value = true;
  galat.value = '';
  try {
    const response = await apiClient.post(`/events/${dipilih.value.id}/registrations`, form.value);
    berhasil.value = response.data.message;
  } catch (error) {
    // Alasan penolakan (kuota, email ganda, H-1) dijelaskan oleh backend.
    galat.value =
      error.response?.status === 429
        ? 'Terlalu banyak percobaan. Coba lagi satu menit lagi.'
        : error.response?.data?.message || 'Pendaftaran gagal dikirim. Coba lagi.';
  } finally {
    mengirim.value = false;
    muatEvent();
  }
};

onMounted(muatEvent);
</script>