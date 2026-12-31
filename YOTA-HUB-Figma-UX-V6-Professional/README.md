# YOTA HUB · IMPACT V6 — Professional
Redesain menyeluruh V5. Semua fungsi dan rute sebelumnya dipertahankan, dengan desain profesional yang lebih matang, tanpa emotikon. Palet netral, hijau hutan gelap, aksen metalik terbatas, grid dan hierarki modern, foto konseptual editorial, serta ikon vektor Lucide yang konsisten. Foto merupakan ilustrasi AI, bukan dokumentasi kegiatan asli YOTA. Wordmark dan simbol dalam prototipe adalah contoh, bukan logo resmi.

## Sistem desain
- Forest #163A35 (navigasi/hero); Action #17644E (tombol aktif); Ink #182B2A.
- Surface #FFFFFF; Canvas #F3F5F4; Line #D8E0DD; aksen #B38B45.
- Inter; hierarki judul, isi, metadata, dan elemen aksi; kontras lebih tegas.
- Corners 7–14 px, elevasi minimal, tanpa shadow tebal, confetti, mascot, ilustrasi kartun, atau warna neon. Transisi ringan dan dukungan pengurangan animasi.
- 73 definisi ikon vektor Lucide, SVG offline pada HTML dan layer vektor native editable pada Figma. Tidak ada ikon emoji dalam tampilan.
- Desktop: navigasi kiri gelap, pusat aktivitas, panel ringkasan kanan; admin workspace dengan sidebar yang konsisten. Mobile: navigasi bawah 5 menu.
- Level, misi, progres, penghargaan dan peta perjalanan tetap ada sebagai mekanisme gamifikasi, bukan dekorasi kekanak-kanakan.

## Layar
115 frame native: 84 mobile, 26 admin desktop, dan 5 desktop anggota (Beranda, Jelajah, Ruang, Saya, Siaga). Seluruh 110 frame V5 dipertahankan, ditambah lima frame desktop. Simulasi Figma menggunakan navigasi antarlayar/contoh state. HTML pendamping 100 rute dan interaksi lokal, responsif. Desain searah, bukan pixel-identik.

## Fitur dipertahankan
- Beranda: misi, XP, portofolio, kegiatan, banner interaktif; admin Banner Manager.
- Jelajah: volunteer, event situasional, seminar, lomba, quest, quiz, reward dan akses EDU/OS. Pendaftaran sinkron profil (rancangan), form dan seleksi bertahap, tiket, QR/geotag dengan konfigurasi checkpoint, piagam.
- Ruang: feed, chat, ide dan kolaborasi, undangan/join, proyek, official collaborator, mentorship opsional, portal dan resource.
- Saya: profil, portofolio, credential, rekam jejak dan reward.
- Siaga: cek harian wajib tersedia untuk seluruh akun, pilihan sudah/belum/perlu bantuan, checklist Tas Siaga, P3K, rencana rumah, quiz, riwayat 7 hari, dukungan, Siaga Mission Studio admin. Periksa perlengkapan sesuai kebutuhan, tidak harus membongkar tas setiap hari. Data rumah privat dan tidak digunakan dalam ranking; tidak ada penalti.
- HUB: aktivitas situasional, komunitas, kesiapan pribadi; EDU: pembelajaran formal; OS: manajemen proyek strategis.

## Buka prototype Figma — file baru
1. Ekstrak ZIP dan buka Figma Desktop (akun dengan akses edit).
2. Buat Design file baru: YOTA HUB · Impact V6. Plugins → Development → Import new plugin from manifest → pilih manifest.json → Run **YOTA HUB — Impact V6 Professional**.
3. Jika ID manifest ditolak, buat plugin development baru melalui Figma untuk memperoleh ID, arahkan main file ke code.js paket, gunakan editorType figma dan documentAccess dynamic-page.
4. Plugin menambah frame native ke halaman aktif tanpa menghapus versi sebelumnya. Pilih frame **V6 · START HERE** → Present. Start guide mengarah ke Beranda Desktop, Peta perjalanan, Siaga, Banner Manager, serta Admin.
5. Halaman desktop anggota menautkan antar lima menu desktop; untuk detail yang kompleks tautan menuju frame mobile yang telah tersedia. Pilih frame V6 · 32 Basecamp untuk alur mobile. Jika error parsial, Undo lalu ulangi di halaman baru.
6. Gunakan HTML pendamping untuk interaksi state dinamis seperti checklist, pencatatan, carousel serta jadwal demo. Jangan isi informasi pribadi sensitif.

## Uji mock dan batasan
- Figma mock: 115 frame; 1.433 tautan antar-frame + 5 start-guide; 1.204 layer vektor; semua frame punya tautan masuk; target hilang 0; overflow teks 0 dalam pemeriksaan aproksimasi.
- Visual QA hasil render aproksimasi pada Beranda mobile, desktop, Siaga, dan Mission Studio; memperbaiki overlap pada hero mobile.
- HTML DOM simulasi: 100 rute; 0 target hilang. Seluruh 13 uji state Siaga lolos. Pemeriksaan 100 rute tidak menemukan emotikon atau token ikon yang tampil mentah.
- Browser asli dan editor Figma asli belum dapat diuji. Figma online lama tidak diubah; paket ini adalah plugin development untuk Figma Desktop, bukan file .fig. Semua data, server, GPS, pembayaran, integrasi akun, hadiah, notif push dan e-ticket nyata bersifat simulasi/purwarupa.
- Visual dalam aset bersifat konseptual. Pustaka ikon Lucide dan font Inter didistribusikan dengan lisensi terlampir; file HTML menyertakan aset yang diperlukan secara offline.
