# GDPS 6 Jam via GitHub Actions + Cloudflare Tunnel (database persist)

Kit ini bikin GDPS (Geometry Dash Private Server) pake [GMDprivateServer](https://github.com/Cvolton/GMDprivateServer)
jalan di dalam GitHub Actions runner selama ~6 jam, terus dibikin bisa diakses publik lewat
Cloudflare Quick Tunnel (`*.trycloudflare.com`) — tanpa perlu VPS/hosting.

Plus ada halaman web buat upload musik custom (mp3/ogg/wav) yang otomatis kedaftar ke
database server, jadi bisa langsung dipake sebagai song ID di level GD.

**Beda dari versi awal:** database MySQL (akun, level, komentar, dll) sekarang di-backup
otomatis ke file `data/database.sql` **di dalam repo ini sendiri**, dan di-commit + push
otomatis tiap ~25 menit (plus sekali lagi di akhir run, walau run-nya gagal/timeout/dibatalin).
Run berikutnya bakal baca `data/database.sql` itu duluan buat restore datanya — jadi akun
yang udah register **gak ilang** lagi tiap kali workflow di-restart.

## Cara pakai

1. Bikin repo baru di GitHub (boleh public atau private, bebas).
2. Upload/push semua isi folder ini (`.github/workflows/gdps.yml`, `extra-files/musicupload.php`,
   dan folder `data/`) ke repo itu, dengan struktur folder yang sama persis.
3. Buka **Settings → Actions → General → Workflow permissions** di repo kamu, pastikan
   di-set ke **"Read and write permissions"**. Ini wajib, soalnya workflow perlu nge-push
   commit backup database balik ke repo.
4. Buka tab **Actions** di repo kamu → pilih workflow **"GDPS 6 Hour Server"** →
   klik **Run workflow**. Kalau mau, ganti `upload_secret` (kode rahasia buat halaman upload
   musik), default-nya `ganti-aku`.
5. Tunggu ±1-2 menit. Buka job yang lagi jalan, lihat bagian **Summary** —
   di situ bakal muncul:
   - URL server GDPS kamu (format `https://xxxxx.trycloudflare.com`)
   - URL halaman upload musik (`.../musicupload.php`)
   - Kode rahasia upload musik

## Pakai server-nya di Geometry Dash

GDPS butuh aplikasi "GDPS switcher" (GDPS.ninja, atau yang lain) buat ganti server link
GD ke URL tunnel kamu. Server URL yang dipakai adalah URL tunnel dari langkah 5 di atas.

## Upload musik custom

1. Buka `https://xxxxx.trycloudflare.com/musicupload.php`
2. Masukin kode rahasia yang kamu set (atau default `ganti-aku`)
3. Upload file musik, kasih nama/author (opsional)
4. Bakal muncul **Song ID** — itu yang dipakai di `songID` pas publish level di GDPS kamu

## Soal database yang sekarang persist

- Tiap ~25 menit (dan sekali di akhir run, apapun yang terjadi), workflow nge-`mysqldump`
  database yang lagi jalan, bandingin sama `data/database.sql` yang ada di repo, dan kalau
  beda → commit + push ke repo kamu otomatis (pesan commit `chore: backup database GDPS ...`).
- Run berikutnya, step import database bakal cek: kalau `data/database.sql` ada isinya,
  itu yang dipakai buat restore (akun/level lama balik). Kalau belum ada (run pertama kali),
  baru pakai `database.sql` bawaan dari GMDprivateServer (server kosong/baru).
- Ada `concurrency` group di workflow biar gak ada 2 run GDPS yang jalan bareng rebutan
  nulis `data/database.sql` ke repo yang sama — run kedua bakal nunggu run pertama kelar.
- Karena backup-nya nge-commit ke repo, tiap kali database berubah bakal nambah 1 commit
  baru tiap ~25 menit selama server hidup. Itu normal, gak ngaruh ke performa server.

## Penting / batasan

- **6 jam itu batas keras** job runner GitHub Actions (standar/publik), jadi server + tunnel
  otomatis mati setelah itu. Mau lanjut? Run workflow lagi — tapi **URL tunnel bakal ganti**
  tiap kali run baru (quick tunnel gak bisa pakai domain tetap tanpa akun Cloudflare + domain
  sendiri). Datanya sendiri sekarang tetap kebawa (lihat bagian di atas).
- URL `*.trycloudflare.com` itu **publik** — siapapun yang tau linknya bisa akses server &
  halaman upload musik. Makanya halaman upload dikasih proteksi kode rahasia. Jangan share
  URL ke orang yang gak dipercaya kalau gak mau server-nya dipakein sembarangan — apalagi
  sekarang datanya ke-commit ke repo, jadi isi database (termasuk hash password akun) ikut
  tersimpan di riwayat git repo kamu. Kalau repo-nya public, siapapun bisa lihat isi
  `data/database.sql` itu juga.
- Kalau run gagal pas tahap buka tunnel, cek log di artifact **"gdps-logs"** yang ke-upload
  otomatis tiap run (ada `php-server.log` dan `tunnel.log`).
- Kalau GitHub kasih limit menit Actions abis (akun gratis/limited), run bakal gagal atau
  ke-cancel duluan sebelum 6 jam — itu limit dari GitHub, bukan dari workflow ini. Step
  backup final tetap jalan (`if: always()`) walau ini kejadian, jadi data sampai titik
  terakhir tetap ke-save selama MySQL service-nya masih hidup pas step itu jalan.

## Isi folder

```
.github/workflows/gdps.yml   -> workflow utama (clone GMDprivateServer, setup DB, PHP, tunnel, backup DB)
extra-files/musicupload.php  -> halaman upload musik custom (otomatis disalin ke dalam server)
data/database.sql            -> backup database (kosong di awal, keisi otomatis tiap run)
```
