---
name: erp-review
description: Periksa sendiri perubahan sebelum dinyatakan selesai atau di-commit di repo ERP ini — kebenaran angka uang, kebocoran izin, integritas dokumen keuangan, lapisan arsitektur, dan kelengkapan pengujian. Pakai setelah menulis atau mengubah kode modul, sebelum melapor ke pengguna.
---

# Review perubahan ERP

Urutkan dari yang paling mahal kalau salah. Di sistem ERP, kesalahan angka dan izin lebih merusak daripada kode yang jelek bentuknya.

## 1. Angka & uang

- [ ] Nilai yang **disimpan** dihitung di server, bukan dikirim dari frontend. Frontend boleh menghitung untuk tampilan, tidak untuk disimpan.
- [ ] Rumus di frontend yang mencerminkan rumus server ditandai komentar yang menyebut method server-nya, dan hasilnya diuji dengan angka yang sama di kedua sisi.
- [ ] Setiap pembulatan disengaja dan konsisten — pembulatan di tengah rantai hitung menghasilkan angka berbeda dari pembulatan di akhir.
- [ ] Nilai negatif, nol, dan nilai yang melebihi batas ditangani. Diskon tidak boleh membuat total negatif; pajak tidak dihitung dari dasar negatif.
- [ ] Kolom uang `decimal`, bukan `float`, di migrasi.
- [ ] Test memverifikasi angka konkret hasil hitung, bukan sekadar "tidak null".

## 2. Izin & keamanan

- [ ] Setiap route dilindungi `module.permission:{modul},{aksi}` dengan aksi yang benar — jangan semua `read`.
- [ ] `FormRequest::authorize()` mengecek izin, bukan `return true`.
- [ ] Tombol di UI dibungkus `can()`, **dan** backend tetap memeriksa. UI menyembunyikan, backend menolak.
- [ ] Tidak ada kredensial, kunci, atau host yang di-hardcode.
- [ ] Input pengguna divalidasi; tidak ada query yang merangkai string mentah.
- [ ] Data yang tidak boleh dilihat user lain tidak bocor lewat props Inertia atau Resource.

## 3. Integritas dokumen

- [ ] Dokumen yang sudah diposting ke jurnal tidak bisa diubah — hanya dibatalkan lewat jurnal balik.
- [ ] Operasi tulis yang menyentuh lebih dari satu tabel dibungkus `DB::transaction()`.
- [ ] Nomor dokumen unik dan tidak bisa bentrok saat dua user menyimpan bersamaan.
- [ ] Penghapusan induk tidak meninggalkan anak yatim — FK punya `cascadeOnDelete` atau operasi menolak menghapus.
- [ ] Aturan alur dokumen ditegakkan di server: invoice tidak melebihi sisa nilai kontrak, termin tidak melebihi 100%, dan seterusnya.

## 4. Lapisan arsitektur

- [ ] Controller tidak berisi query Eloquent atau aturan bisnis.
- [ ] Query Eloquent hanya di Repository.
- [ ] Operasi tulis ada di Action, satu Action satu operasi, transaksional.
- [ ] Modul tidak meng-query Model milik modul lain secara langsung.
- [ ] Efek samping (jurnal, notifikasi, stok) lewat domain event, bukan disisipkan di tengah Action.
- [ ] Model tidak memuat aturan bisnis lintas entity.
- [ ] Tidak ada `Model::shouldBeStrict()` yang dilanggar: relasi di-eager-load, atribut yang diakses memang ter-hydrate, `fill()` tidak menerima key di luar `$fillable`.

## 5. Frontend

- [ ] Teks lewat `t()`, key ada di `id.ts` **dan** `en.ts`.
- [ ] Warna dari CSS variable, bukan hardcode — cek tampilan mode gelap.
- [ ] Tidak ada mutasi properti prop langsung.
- [ ] Tidak ada library UI pihak ketiga yang baru masuk.
- [ ] Tabel lebar bisa di-scroll sendiri, halaman tidak ikut geser horizontal.

## 6. Verifikasi

Jalankan dan laporkan hasilnya apa adanya. Kalau ada yang gagal atau dilewati, sebutkan.

```bash
./vendor/bin/pint --test modules tests
./vendor/bin/phpstan analyse --memory-limit=1G
npm run type-check
npx eslint modules resources/js
npx vitest run
DB_CONNECTION=pgsql DB_DATABASE=erp_test DB_USERNAME=postgres DB_PASSWORD=f1r3c0d3 \
  php artisan test
```

Patokan: **0 error** ESLint, **0 error baru** Larastan, semua test terkait hijau. Warning gaya indentasi ESLint dan 64 error Larastan di kode inti adalah kondisi eksisting — tidak boleh bertambah, tidak wajib diberesi dalam perubahan yang tidak berhubungan.

## 7. Sebelum melapor

- [ ] `task.md` sudah diperbarui sesuai skill `erp-task`.
- [ ] Bagian yang **tidak** dikerjakan disebutkan eksplisit beserta alasannya.
- [ ] Perubahan di luar lingkup permintaan tidak diselundupkan. Kalau menemukan bug lain, laporkan; jangan diam-diam diperbaiki bersama.
- [ ] Klaim "selesai" hanya untuk yang sudah dijalankan dan terbukti, bukan yang seharusnya jalan.
