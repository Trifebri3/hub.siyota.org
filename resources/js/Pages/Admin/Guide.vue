<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ArrowRight, BookOpenCheck, ShieldCheck, Users } from 'lucide-vue-next';

const scenarios = [
    {
        goal: 'Saya mau buat Kegiatan / Volunteer / Event baru',
        where: 'Menu Operasi HUB -> Kegiatan & event',
        href: '/admin/m/events',
        steps: 'Klik tombol "+ Tambah Baru" di kanan atas, isi nama kegiatan, kategori, divisi, lokasi, dan kuota, lalu klik "Buat Program". Setelah tersimpan, klik "Ubah Status" untuk mempublikasikannya.',
    },
    {
        goal: 'Saya mau menyeleksi pendaftar yang masuk (Lolos / Tolak)',
        where: 'Menu Kontrol -> Pusat persetujuan',
        href: '/admin/approvals',
        steps: 'Centang satu atau beberapa pendaftar, lalu klik "Loloskan" atau "Tolak" (bisa sekaligus banyak atau satu per satu).',
    },
    {
        goal: 'Saya mau mencatat kehadiran peserta di lapangan (QR / Manual)',
        where: 'Menu Operasi HUB -> Presensi & check-in',
        href: '/admin/m/attendance',
        steps: 'Klik "Buka Kamera" untuk scan QR tiket peserta. Jika kamera tidak tersedia, ketik kode tiket (contoh: YT-XXXXXXXX) di kolom Verifikasi Kode Manual lalu klik "Validasi & Check-in".',
    },
    {
        goal: 'Saya mau membuat akun user baru atau masuk sebagai user lain (Impersonate)',
        where: 'Menu Kontrol -> Direktori pengguna (Management User)',
        href: '/admin/directory',
        steps: 'Untuk buat akun baru yang langsung sinkron ke SIYOTA Core SSO, klik "+ Buat Akun (Sinkron Core)". Untuk melihat tampilan akun user tertentu, klik tombol "Impersonate" di baris user tersebut. Klik "Kembali ke Super Admin" di banner kuning atas jika sudah selesai.',
    },
    {
        goal: 'Saya mau mengangkat Admin baru & membatasi menu apa saja yang boleh dibuka',
        where: 'Menu Kontrol -> Akses & delegasi',
        href: '/admin/access',
        steps: 'Ubah peran user menjadi "Admin Program", pilih modul apa saja yang diizinkan (misal: Kegiatan & Presensi saja), pilih program yang didelegasikan, lalu klik "Simpan".',
    },
    {
        goal: 'Saya mau menghubungkan program ke YOTA OS / EDU atau mematikan fitur HUB',
        where: 'Menu Kontrol -> Integrasi eksternal',
        href: '/admin/integrations',
        steps: 'Aktifkan/nonaktifkan fitur global pada bagian Global Feature Control, atau klik status OS/EDU pada program untuk menghubungkan sinkronisasi otomatis.',
    },
];
</script>

<template>
    <Head title="Panduan Admin · SIYOTA Admin" />

    <AdminLayout active-page="guide" breadcrumb="Panduan & Cara Pakai Admin">
        <div class="space-y-6">
            <section class="rounded-2xl border border-emerald-900/15 bg-gradient-to-br from-[#0f4734] to-[#163A35] p-6 text-white">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-200">
                    <BookOpenCheck class="h-4 w-4" />
                    <span>Pusat Bantuan Pengelola</span>
                </div>
                <h1 class="mt-2 text-2xl font-bold">Panduan Cepat SIYOTA Admin</h1>
                <p class="mt-1 max-w-2xl text-xs leading-relaxed text-emerald-100/90">
                    Halaman ini berisi petunjuk langkah demi langkah supaya Anda langsung tahu harus membuka menu mana dan mengklik tombol apa untuk setiap kebutuhan operasional.
                </p>
            </section>

            <!-- Perbedaan Peran -->
            <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center gap-2 text-xs font-bold text-[#0f4734]">
                        <ShieldCheck class="h-4 w-4" />
                        <span>Super Admin</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600">
                        Memegang kendali penuh: bisa mengelola semua folder, membuat/mengimpersonate user, mengatur hak akses admin, mengontrol fitur global, dan memantau integrasi YOTA OS/EDU.
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center gap-2 text-xs font-bold text-sky-700">
                        <Users class="h-4 w-4" />
                        <span>Admin Program</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600">
                        Hanya melihat menu dan program yang didelegasikan oleh Super Admin. Cocok untuk panitia kegiatan, verifikator pendaftaran, dan petugas scan QR presensi.
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                        <BookOpenCheck class="h-4 w-4" />
                        <span>Mode User</span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600">
                        Klik "Mode User" di kiri bawah sidebar untuk kembali ke tampilan peserta biasa YOTA HUB tanpa keluar dari akun Anda.
                    </p>
                </div>
            </section>

            <!-- Tabel Skenario "Mau Ngapain?" -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="mb-4 text-base font-bold text-slate-900">Jika Mau Melakukan Ini, Caranya Bagaimana?</h2>
                <div class="space-y-3">
                    <div
                        v-for="(item, idx) in scenarios"
                        :key="idx"
                        class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-slate-900">{{ idx + 1 }}. {{ item.goal }}</p>
                            <p class="text-xs font-semibold text-[#0f4734]">Lokasi: {{ item.where }}</p>
                            <p class="text-xs leading-relaxed text-slate-600">{{ item.steps }}</p>
                        </div>
                        <Link
                            :href="item.href"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#0f4734] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#0b3828]"
                        >
                            <span>Buka Menu</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
