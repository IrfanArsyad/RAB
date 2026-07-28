---
name: erp-task
description: Menjaga task.md tetap sinkron dengan kode. Pakai setiap kali menyelesaikan perubahan yang mengubah bentuk atau kemampuan sistem — modul baru, tabel baru, aturan arsitektur berubah, utang teknis ditemukan, atau keputusan arsitektur diambil. Juga dipakai saat perlu tahu status proyek atau apa yang harus dikerjakan berikutnya.
---

# Menjaga task.md

`task.md` adalah dokumen kendali proyek. Kalau isinya tidak lagi mencerminkan kode, dokumen itu berubah dari sumber kebenaran menjadi jebakan.

## Baca dulu sebelum kerja

Sebelum memulai tugas apa pun di repo ini, baca `task.md` untuk tahu:
- modul mana yang sudah ada dan statusnya (§5)
- utang teknis yang sudah diketahui (§6) — jangan laporkan ulang sebagai temuan baru
- urutan pengerjaan & ketergantungan antar modul (§7.0) — jangan mulai modul yang prasyaratnya belum siap
- keputusan arsitektur yang sudah diambil (§9) — jangan usulkan yang bertentangan tanpa menulis ADR baru
- istilah domain yang berlaku (§2) — pakai persis, jangan bikin sinonim

## Kapan wajib update

| Perubahan | Bagian |
|---|---|
| Modul baru / status modul berubah | §5 Peta modul, §6 Status |
| Item backlog selesai | §7 — **centang**, jangan hapus |
| Tabel atau kolom database berubah | §5, dan ADR bila menyangkut keputusan |
| Aturan/larangan arsitektur berubah | §4 + `docs/ARCHITECTURE.md` |
| Utang teknis ditemukan | §6 tabel utang teknis, beri ID `UT-n` |
| Utang teknis dibereskan | §6 — hapus barisnya, catat di §11 |
| Keputusan arsitektur diambil/berubah | §9 — **tambah ADR baru**, jangan timpa yang lama |
| Istilah domain baru dipakai di kode | §2 Glosarium |

**Tidak perlu update:** typo, penyesuaian gaya, rename variabel lokal, atau perubahan yang tidak mengubah perilaku.

## Cara update

1. Ubah bagian yang relevan **di commit yang sama** dengan perubahan kodenya. Dokumen yang menyusul di commit terpisah hampir selalu terlupakan.
2. Perbarui tanggal *Terakhir diperbarui* di tabel kepala dokumen.
3. Tambahkan satu baris ke §11 Riwayat perubahan — tanggal + kalimat yang menyebut *apa yang berubah untuk pengguna atau pengembang*, bukan nama file yang disentuh.

Sebuah task hanya boleh dicentang kalau seluruh **Definition of Done (§8)** terpenuhi. Kalau ada syarat yang dilewati, tulis alasannya dan biarkan tetap terbuka.

## Gaya penulisan

- Bahasa Indonesia, kalimat pendek, hindari istilah teknis yang tidak perlu.
- Status pakai lambang yang sudah dipakai: ✅ selesai · 🚧 dikerjakan · 📋 direncanakan · 💤 backlog.
- Tabel untuk hal yang bisa dibandingkan; daftar centang untuk pekerjaan.
- Setiap utang teknis menyebut **dampaknya**, bukan hanya gejalanya. "Uang di-cast float" kurang berguna; "penjumlahan bisa menyimpang beberapa rupiah pada nilai miliaran, tidak bisa diterima di buku besar" bisa dipakai untuk memutuskan prioritas.
- ADR wajib memuat: Status, Konteks, Keputusan, Konsekuensi. ADR yang belum diputuskan ditandai 🔴 dan menyebut kapan harus diputuskan.

## Kesalahan yang harus dihindari

- Menghapus item backlog yang selesai. Riwayat kerja itu dokumentasi.
- Menandai selesai padahal verifikasi belum dijalankan atau ada bagian yang dilewati. Kalau ada yang dilewati, tulis apa dan kenapa.
- Menimpa ADR lama saat keputusan berubah. Tulis ADR baru yang menyebut ADR mana yang digantikan.
- Menulis status optimis. Kalau test gagal atau satu modul cuma separuh jalan, itu yang ditulis.
