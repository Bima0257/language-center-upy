function guide(title, steps, rules) {
    return { title, steps, rules };
}

const dashboardGuides = [
    {
        prefix: "dasbor",
        guide: guide(
            "Panduan Dasbor Admin",
            [
                {
                    title: "Baca ringkasan operasional",
                    desc: "Gunakan kartu statistik dan grafik untuk melihat kondisi pendaftaran, sesi ujian, kelulusan, dan sertifikat.",
                },
                {
                    title: "Prioritaskan pekerjaan",
                    desc: "Buka pendaftaran yang menunggu approval, sesi yang sedang berjalan, atau sesi yang ditandai dari kartu tindakan cepat.",
                },
                {
                    title: "Lanjutkan ke fitur terkait",
                    desc: "Gunakan jadwal mendatang, sesi perlu tinjauan, dan aktivitas terbaru untuk membuka halaman detail yang relevan.",
                },
            ],
            [
                "Angka pada dasbor merupakan ringkasan dari data operasional yang tersimpan.",
                "Widget, menu, dan aksi yang tersedia mengikuti role serta permission akun yang sedang login.",
                "Superadmin melihat statistik sistem dan ringkasan operasional; log aktivitas superadmin hanya terlihat oleh superadmin.",
            ],
        ),
    },
    {
        prefix: "notifikasi",
        guide: guide(
            "Panduan Notifikasi",
            [
                {
                    title: "Buka notifikasi",
                    desc: "Klik notifikasi untuk menandainya sudah dibaca dan membuka halaman tujuan bila tautan internal tersedia. Notifikasi tanpa tautan valid hanya ditandai dibaca.",
                },
                {
                    title: "Gunakan filter status",
                    desc: "Pilih Semua atau Belum dibaca untuk menemukan notifikasi yang belum ditindaklanjuti.",
                },
                {
                    title: "Tandai semua dibaca",
                    desc: "Gunakan tombol Tandai semua dibaca setelah memastikan Anda telah meninjau notifikasi.",
                },
            ],
            [
                "Notifikasi hanya dapat dilihat dan diubah oleh pemilik akun.",
                "Tautan notifikasi hanya boleh menuju halaman internal aplikasi.",
                "Notifikasi yang sudah dibaca akan dibersihkan otomatis setelah 90 hari.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.fakultas",
        guide: guide(
            "Panduan Fakultas",
            [
                {
                    title: "Kelola data fakultas",
                    desc: "Tambahkan, ubah, atau nonaktifkan fakultas yang menjadi induk program studi.",
                },
                {
                    title: "Periksa status sebelum mengaktifkan",
                    desc: "Pastikan data fakultas valid sebelum digunakan sebagai referensi program studi.",
                },
                {
                    title: "Periksa relasi sebelum menghapus",
                    desc: "Gunakan detail data untuk memastikan fakultas tidak lagi memiliki program studi.",
                },
            ],
            [
                "Fakultas yang masih memiliki program studi tidak dapat dihapus.",
                "Menonaktifkan data induk dapat membatasi penggunaannya pada pilihan data berikutnya.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.program-studi",
        guide: guide(
            "Panduan Program Studi",
            [
                {
                    title: "Pilih fakultas induk",
                    desc: "Setiap program studi harus ditempatkan pada fakultas yang sesuai.",
                },
                {
                    title: "Atur status dan identitas",
                    desc: "Lengkapi nama, kode, dan status aktif sebelum menyimpan perubahan.",
                },
                {
                    title: "Cek penggunaan sebelum menghapus",
                    desc: "Pastikan program studi tidak dipakai pada lingkup ujian, profil peserta, atau pengguna lain.",
                },
            ],
            [
                "Program studi hanya dapat diaktifkan jika fakultas induknya aktif.",
                "Program studi yang masih digunakan pada data operasional tidak dapat dihapus.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.program-tes",
        guide: guide(
            "Panduan Program Tes",
            [
                {
                    title: "Buat definisi program tes",
                    desc: "Tetapkan nama, kode, batas pelanggaran, deskripsi, dan status program tes.",
                },
                {
                    title: "Lengkapi konfigurasi turunannya",
                    desc: "Setelah program tes tersedia, lanjutkan ke section, aturan penilaian, interpretasi skor, dan bank soal.",
                },
                {
                    title: "Periksa penggunaan sebelum mengubah",
                    desc: "Tinjau konfigurasi dan ujian yang menggunakannya sebelum menonaktifkan atau menghapus data.",
                },
            ],
            [
                "Program tes menjadi konteks untuk bank soal, aturan penilaian, interpretasi skor, dan ujian.",
                "Program tes yang dipakai ujian aktif tidak dapat diubah.",
                "Program tes yang masih digunakan konfigurasi ujian tidak dapat dihapus.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.section",
        guide: guide(
            "Panduan Section",
            [
                {
                    title: "Pilih program tes",
                    desc: "Kelola section pada konteks program tes yang sesuai.",
                },
                {
                    title: "Atur urutan dan status",
                    desc: "Susun urutan section serta pastikan section aktif sesuai struktur ujian.",
                },
                {
                    title: "Periksa dependensi",
                    desc: "Tinjau penggunaan section pada bank soal atau ujian sebelum mengubah atau menghapusnya.",
                },
            ],
            [
                "Section merupakan bagian dari struktur program tes dan memengaruhi penyusunan materi soal.",
                "Section yang dipakai ujian aktif tidak dapat diubah atau dihapus.",
                "Section dengan part soal, soal, atau aturan penilaian terkait tidak dapat dinonaktifkan sembarangan.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.aturan-penilaian",
        guide: guide(
            "Panduan Aturan Penilaian",
            [
                {
                    title: "Pilih program tes",
                    desc: "Buka aturan penilaian berdasarkan program tes yang akan dinilai.",
                },
                {
                    title: "Tetapkan aturan setiap section",
                    desc: "Atur komponen, bobot, atau ketentuan penilaian sesuai struktur ujian.",
                },
                {
                    title: "Validasi sebelum digunakan",
                    desc: "Pastikan aturan lengkap dan konsisten sebelum program tes dipakai pada ujian.",
                },
            ],
            [
                "Aturan penilaian menjadi dasar pengolahan hasil ujian pada program tes terkait.",
                "Perubahan aturan dapat memengaruhi proses penilaian sehingga harus dilakukan dengan hati-hati.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.interpretasi-skor",
        guide: guide(
            "Panduan Interpretasi Skor",
            [
                {
                    title: "Pilih program tes",
                    desc: "Kelola rentang interpretasi pada skema penilaian program tes yang sesuai.",
                },
                {
                    title: "Susun rentang skor",
                    desc: "Tambahkan atau ubah batas skor dan label interpretasi dengan urutan yang konsisten.",
                },
                {
                    title: "Gunakan validasi rentang",
                    desc: "Periksa agar rentang tidak tumpang tindih, tidak menyisakan gap, dan sesuai penggunaan ujian.",
                },
            ],
            [
                "Rentang yang overlap atau menyisakan gap ditolak oleh sistem.",
                "Interpretasi skor yang terkait ujian aktif tidak boleh diubah atau dihapus sembarangan.",
            ],
        ),
    },
    {
        prefix: "admin.data-induk.part-soal",
        guide: guide(
            "Panduan Part Soal",
            [
                {
                    title: "Susun bagian soal",
                    desc: "Buat part soal sesuai section dan kebutuhan materi ujian.",
                },
                {
                    title: "Lengkapi petunjuk",
                    desc: "Tulis petunjuk pengerjaan yang akan dibaca peserta pada part terkait.",
                },
                {
                    title: "Kelola isi part",
                    desc: "Tambahkan materi, media, dan soal melalui alur pengelolaan yang tersedia.",
                },
            ],
            [
                "Petunjuk part ditampilkan kepada peserta saat mengerjakan ujian.",
                "Metadata dan urutan part yang dipakai ujian aktif tidak dapat diubah.",
                "Part yang sedang dipakai ujian aktif tidak dapat dihapus.",
            ],
        ),
    },
    {
        prefix: "pustaka-soal.bank-soal",
        guide: guide(
            "Panduan Bank Soal",
            [
                {
                    title: "Buat bank soal",
                    desc: "Tentukan program tes dan identitas bank soal sebelum mengisi komponennya.",
                },
                {
                    title: "Isi struktur dan konten",
                    desc: "Kelola section, part, materi, media, dan soal sampai bank siap digunakan.",
                },
                {
                    title: "Gunakan pratinjau",
                    desc: "Periksa susunan dan pengalaman pengerjaan sebelum bank soal dipasang pada ujian.",
                },
            ],
            [
                "Bank soal yang masih memiliki soal, materi, part, atau digunakan pada ujian tidak dapat dihapus.",
                "Kesiapan bank soal harus sesuai dengan mode dan kebutuhan ujian yang menggunakannya.",
            ],
        ),
    },
    {
        prefix: "admin.ujian",
        guide: guide(
            "Panduan Daftar Ujian",
            [
                {
                    title: "Buat konteks ujian",
                    desc: "Pilih program tes, bank soal, mode ujian, lingkup peserta, dan data pendukungnya.",
                },
                {
                    title: "Susun part dan soal",
                    desc: "Pastikan struktur ujian berisi part serta soal yang sesuai sebelum diaktifkan.",
                },
                {
                    title: "Periksa status sebelum mengubah",
                    desc: "Gunakan halaman detail untuk melihat kesiapan, jadwal, dan sesi yang sudah terbentuk.",
                },
            ],
            [
                "Ujian resmi harus memenuhi kesiapan penilaian dan memiliki soal sebelum diaktifkan.",
                "Mode atau lingkup ujian tidak dapat diubah setelah memiliki jadwal atau sesi.",
                "Ujian yang sudah memiliki jadwal atau sesi tidak dapat dihapus.",
            ],
        ),
    },
    {
        prefix: "admin.demo-ujian",
        guide: guide(
            "Panduan Demo Ujian",
            [
                {
                    title: "Pilih demo yang tersedia",
                    desc: "Gunakan demo untuk melihat alur pengerjaan dan tampilan ujian dari sisi peserta.",
                },
                {
                    title: "Periksa setiap section",
                    desc: "Pastikan petunjuk, materi, media, navigasi, dan soal tampil sesuai rancangan.",
                },
                {
                    title: "Kembali ke konfigurasi",
                    desc: "Jika ada masalah, perbaiki struktur ujian atau bank soal lalu ulangi pratinjau.",
                },
            ],
            [
                "Demo digunakan untuk pemeriksaan pengalaman pengerjaan, bukan untuk menggantikan proses ujian resmi.",
                "Perubahan pada sumber data ujian perlu diperiksa kembali melalui demo.",
            ],
        ),
    },
    {
        prefix: "admin.periode-ujian",
        guide: guide(
            "Panduan Penjadwalan Ujian",
            [
                {
                    title: "Pilih ujian resmi",
                    desc: "Buat periode dan slot hanya untuk ujian yang memang akan dilaksanakan secara resmi.",
                },
                {
                    title: "Atur periode dan slot",
                    desc: "Tentukan judul, tanggal, waktu, kapasitas, dan status aktif jadwal.",
                },
                {
                    title: "Periksa konflik dan status",
                    desc: "Tinjau jadwal sebelum dibuka agar peserta dapat mendaftar pada slot yang benar.",
                },
            ],
            [
                "Penjadwalan hanya tersedia untuk ujian resmi.",
                "Tanggal periode tidak dapat diubah setelah memiliki slot.",
                "Tanggal slot harus berada dalam periode dan waktunya tidak boleh bertabrakan.",
                "Slot yang sudah memiliki sesi atau pendaftaran tidak dapat dihapus.",
            ],
        ),
    },
    {
        prefix: "admin.pendaftaran-ujian",
        guide: guide(
            "Panduan Pendaftaran Ujian",
            [
                {
                    title: "Buka periode pendaftaran",
                    desc: "Tentukan program tes, periode, slot, biaya, dan status pendaftaran.",
                },
                {
                    title: "Periksa pengajuan peserta",
                    desc: "Tinjau identitas, pilihan jadwal, dan bukti pembayaran pada pengajuan yang masuk.",
                },
                {
                    title: "Proses status secara berurutan",
                    desc: "Gunakan approval, penolakan, pembatalan, atau status hangus sesuai kondisi pengajuan.",
                },
            ],
            [
                "Peserta harus memiliki profil identitas yang lengkap sebelum mengajukan pendaftaran.",
                "Bukti pembayaran diproses melalui validasi file dan pemeriksaan admin.",
                "Perubahan status harus mengikuti kondisi pendaftaran dan riwayat prosesnya.",
            ],
        ),
    },
    {
        prefix: "admin.pendaftaran-ujian.daftar",
        guide: guide(
            "Panduan Periode Pendaftaran",
            [
                {
                    title: "Buat periode pendaftaran",
                    desc: "Tentukan program tes, rentang waktu, biaya, dan status periode pendaftaran.",
                },
                {
                    title: "Kelola slot ujian",
                    desc: "Tambahkan jadwal dan kapasitas yang dapat dipilih peserta pada periode tersebut.",
                },
                {
                    title: "Buka sesuai kesiapan",
                    desc: "Pastikan jadwal, biaya, dan informasi pembayaran benar sebelum periode diaktifkan.",
                },
            ],
            [
                "Periode yang sudah memiliki sesi ujian tidak dapat dihapus.",
                "Perubahan periode aktif dapat memengaruhi pendaftaran yang sedang berjalan.",
            ],
        ),
    },
    {
        prefix: "admin.pendaftaran-ujian.approval",
        guide: guide(
            "Panduan Approval Pendaftaran",
            [
                {
                    title: "Buka pengajuan yang menunggu",
                    desc: "Tinjau daftar pendaftaran berdasarkan status dan periode ujian.",
                },
                {
                    title: "Verifikasi data pengajuan",
                    desc: "Periksa identitas peserta, pilihan slot, dan bukti pembayaran sebelum memprosesnya.",
                },
                {
                    title: "Tetapkan keputusan",
                    desc: "Setujui, tolak, batalkan, atau buka kembali status sesuai kondisi pengajuan dan catatan admin.",
                },
            ],
            [
                "Pengajuan harus memiliki identitas peserta yang lengkap.",
                "Pendaftaran hanya dapat disetujui jika masih menunggu dan bukti pembayaran tersedia.",
                "Setiap perubahan status harus mengikuti transisi status yang diizinkan sistem.",
                "Gunakan catatan admin untuk menjelaskan keputusan, terutama pada penolakan massal atau pembukaan status hangus.",
            ],
        ),
    },
    {
        prefix: "admin.pendaftaran-ujian.peserta-semua",
        guide: guide(
            "Panduan Peserta Ujian",
            [
                {
                    title: "Cari peserta atau ujian",
                    desc: "Gunakan filter program tes, periode, dan status untuk menemukan data yang dibutuhkan.",
                },
                {
                    title: "Buka ringkasan peserta",
                    desc: "Periksa riwayat pendaftaran, ujian yang diikuti, status, dan detail pengajuan.",
                },
                {
                    title: "Tindak lanjuti dari konteksnya",
                    desc: "Gunakan detail pendaftaran atau riwayat ujian untuk melanjutkan proses yang sesuai.",
                },
            ],
            [
                "Data peserta harus digunakan hanya untuk kebutuhan operasional ujian.",
                "Riwayat peserta menampilkan data sesuai status dan relasi pendaftaran yang tersedia.",
            ],
        ),
    },
    {
        prefix: "pengawas",
        guide: guide(
            "Panduan Monitoring Ujian",
            [
                {
                    title: "Pantau sesi berjalan",
                    desc: "Gunakan dasbor pengawas untuk melihat sesi aktif dan kondisi peserta secara berkala.",
                },
                {
                    title: "Tinjau pelanggaran",
                    desc: "Buka detail sesi untuk memeriksa pelanggaran, catatan, dan sesi yang ditandai.",
                },
                {
                    title: "Ambil tindakan sesuai bukti",
                    desc: "Hentikan atau proses sesi hanya setelah memeriksa konteks dan aturan pelanggaran yang berlaku.",
                },
            ],
            [
                "Tindakan pengawasan memengaruhi status sesi dan hasil peserta.",
                "Setiap keputusan harus memiliki dasar dari catatan atau bukti yang tersedia.",
            ],
        ),
    },
    {
        prefix: "admin.sertifikat",
        guide: guide(
            "Panduan Sertifikat",
            [
                {
                    title: "Tinjau kandidat sertifikat",
                    desc: "Periksa sesi yang memenuhi syarat berdasarkan hasil, status peninjauan, dan kondisi kelulusan.",
                },
                {
                    title: "Terbitkan sertifikat",
                    desc: "Pastikan data peserta, skor, dan konfigurasi sertifikat benar sebelum menerbitkan.",
                },
                {
                    title: "Cabut bila diperlukan",
                    desc: "Gunakan tindakan pencabutan hanya untuk sertifikat yang memang perlu dibatalkan dan sertakan alasannya.",
                },
            ],
            [
                "Sertifikat hanya dapat diterbitkan untuk ujian resmi dengan hasil lulus.",
                "Sesi yang ditandai harus berstatus sah setelah tinjauan pengawas; sesi tidak sah tidak dapat diterbitkan.",
                "Penerbitan sertifikat menghasilkan dokumen resmi yang harus diperiksa sebelum dikonfirmasi.",
            ],
        ),
    },
    {
        prefix: "admin.nilai-offline",
        guide: guide(
            "Panduan Nilai Offline",
            [
                {
                    title: "Pilih program tes",
                    desc: "Pilih program tes untuk melihat peserta ujian offline resmi yang sudah disetujui dan siap dinilai.",
                },
                {
                    title: "Isi nilai per section",
                    desc: "Masukkan nilai akhir setiap section sesuai rentang, lalu periksa total sebelum menyimpan.",
                },
                {
                    title: "Tinjau dampak sertifikat",
                    desc: "Nilai yang memenuhi batas kelulusan otomatis menerbitkan sertifikat; nilai terkunci selama sertifikat aktif dan dapat diubah setelah sertifikat dicabut.",
                },
            ],
            [
                "Hanya pendaftaran ujian resmi offline yang sudah disetujui dan melewati waktu mulai ujian yang dapat dinilai.",
                "Semua section wajib diisi dan harus berada dalam rentang nilai.",
                "Sertifikat aktif mengunci nilai sampai sertifikat dicabut.",
            ],
        ),
    },
    {
        prefix: "admin.laporan.hasil",
        guide: guide(
            "Panduan Rekap Hasil Ujian",
            [
                {
                    title: "Filter hasil ujian",
                    desc: "Gunakan program tes, ujian, dan periode ujian untuk menemukan sesi peserta.",
                },
                {
                    title: "Baca hasil peserta",
                    desc: "Periksa tanggal mulai dan selesai, skor, tingkat CEFR, kelulusan, serta jumlah pelanggaran.",
                },
                {
                    title: "Ekspor bila diperlukan",
                    desc: "Gunakan ekspor Excel setelah filter dan data yang ditampilkan sudah sesuai.",
                },
            ],
            [
                "Data berasal dari sesi ujian yang tersimpan.",
                "Skor dan kelulusan dapat kosong untuk sesi yang belum selesai atau hasil yang tidak sah.",
            ],
        ),
    },
    {
        prefix: "admin.laporan.sesi",
        guide: guide(
            "Panduan Laporan Sesi",
            [
                {
                    title: "Pilih filter laporan",
                    desc: "Gunakan filter program tes, ujian, periode, status, atau rentang waktu sesuai kebutuhan.",
                },
                {
                    title: "Tinjau hasil dan pelanggaran",
                    desc: "Baca ringkasan skor, status sesi, dan catatan peninjauan sebelum mengambil kesimpulan.",
                },
                {
                    title: "Ekspor data bila diperlukan",
                    desc: "Gunakan ekspor untuk kebutuhan pelaporan setelah filter dan data yang ditampilkan sudah benar.",
                },
            ],
            [
                "Laporan mengikuti data sesi dan status peninjauan yang tersimpan.",
                "Pastikan filter sudah benar sebelum membagikan atau mengekspor laporan.",
            ],
        ),
    },
    {
        prefix: "admin.cms.hero-carousel",
        guide: guide(
            "Panduan Hero Carousel",
            [
                {
                    title: "Kelola slide utama",
                    desc: "Tambahkan atau ubah gambar, teks, tautan, dan status tampil pada hero halaman publik.",
                },
                {
                    title: "Atur urutan tampil",
                    desc: "Susun prioritas slide agar informasi utama muncul sesuai kebutuhan.",
                },
                {
                    title: "Periksa tampilan publik",
                    desc: "Pastikan gambar, teks, tautan, dan status aktif tampil baik pada ukuran layar yang berbeda.",
                },
            ],
            [
                "Hanya konten aktif yang ditampilkan pada halaman publik.",
                "Gunakan gambar dan teks yang sudah sesuai standar konten sebelum dipublikasikan.",
            ],
        ),
    },
    {
        prefix: "admin.cms.alur-tes",
        guide: guide(
            "Panduan Alur Tes",
            [
                {
                    title: "Susun tahapan",
                    desc: "Buat langkah yang menjelaskan proses tes dari awal sampai selesai.",
                },
                {
                    title: "Lengkapi penjelasan",
                    desc: "Gunakan judul, deskripsi, ikon, atau media agar calon peserta memahami setiap tahap.",
                },
                {
                    title: "Atur status dan urutan",
                    desc: "Periksa urutan langkah dan aktifkan hanya konten yang siap ditampilkan.",
                },
            ],
            [
                "Urutan alur memengaruhi pemahaman pengguna pada halaman publik.",
                "Konten aktif harus mengikuti proses pendaftaran dan ujian yang benar-benar tersedia.",
            ],
        ),
    },
    {
        prefix: "admin.cms.faq",
        guide: guide(
            "Panduan FAQ",
            [
                {
                    title: "Kelompokkan pertanyaan",
                    desc: "Buat pertanyaan yang menjawab kebingungan umum calon peserta dan peserta.",
                },
                {
                    title: "Tulis jawaban yang operasional",
                    desc: "Jelaskan langkah, syarat, dan status menggunakan istilah yang sama dengan aplikasi.",
                },
                {
                    title: "Periksa sebelum diterbitkan",
                    desc: "Pastikan jawaban masih sesuai flow pendaftaran, pembayaran, dan ujian terbaru.",
                },
            ],
            [
                "FAQ adalah informasi publik dan tidak boleh berisi data pribadi atau informasi internal.",
                "Perbarui jawaban ketika flow bisnis berubah.",
            ],
        ),
    },
    {
        prefix: "admin.cms.keunggulan",
        guide: guide(
            "Panduan Keunggulan",
            [
                {
                    title: "Kelola poin keunggulan",
                    desc: "Tambahkan manfaat atau nilai utama layanan yang ingin ditampilkan di halaman publik.",
                },
                {
                    title: "Gunakan bahasa yang konsisten",
                    desc: "Pastikan judul dan deskripsi mudah dipahami serta tidak bertentangan dengan layanan aktual.",
                },
                {
                    title: "Atur urutan dan status",
                    desc: "Tampilkan poin yang paling relevan dan aktifkan setelah konten diperiksa.",
                },
            ],
            [
                "Konten aktif akan terlihat oleh pengguna publik.",
                "Jangan menampilkan klaim yang belum didukung oleh fitur atau proses aplikasi.",
            ],
        ),
    },
    {
        prefix: "admin.cms.tentang",
        guide: guide(
            "Panduan Tentang",
            [
                {
                    title: "Perbarui informasi institusi",
                    desc: "Kelola narasi, gambar, dan informasi tentang penyelenggara layanan.",
                },
                {
                    title: "Gunakan konten yang terverifikasi",
                    desc: "Pastikan identitas, deskripsi, dan media yang ditampilkan sudah disetujui.",
                },
                {
                    title: "Periksa halaman publik",
                    desc: "Simpan perubahan lalu tinjau hasil tampilannya sebelum dianggap selesai.",
                },
            ],
            [
                "Perubahan ditampilkan pada halaman publik sesuai status konten.",
                "Konten publik harus bebas dari data pribadi dan informasi internal.",
            ],
        ),
    },
    {
        prefix: "admin.cms.visi-misi",
        guide: guide(
            "Panduan Visi & Misi",
            [
                {
                    title: "Kelola visi dan misi",
                    desc: "Perbarui pernyataan visi, misi, dan elemen pendukung yang ditampilkan kepada publik.",
                },
                {
                    title: "Jaga struktur informasi",
                    desc: "Gunakan urutan dan format yang mudah dibaca oleh pengunjung.",
                },
                {
                    title: "Tinjau hasil publikasi",
                    desc: "Pastikan perubahan tersimpan dan tampil pada halaman yang benar.",
                },
            ],
            [
                "Informasi visi dan misi bersifat publik dan harus menggunakan konten yang telah disetujui.",
                "Jangan memasukkan data operasional atau informasi rahasia.",
            ],
        ),
    },
    {
        prefix: "admin.cms.kontak",
        guide: guide(
            "Panduan Kontak",
            [
                {
                    title: "Perbarui kanal kontak",
                    desc: "Kelola alamat, nomor telepon, email, tautan, dan informasi kontak resmi.",
                },
                {
                    title: "Validasi setiap kanal",
                    desc: "Pastikan nomor, email, tautan, dan jam layanan dapat digunakan pengguna.",
                },
                {
                    title: "Periksa halaman publik",
                    desc: "Tinjau tampilan dan tautan kontak setelah menyimpan perubahan.",
                },
            ],
            [
                "Informasi kontak harus selalu aktif dan dapat dipertanggungjawabkan.",
                "Gunakan kanal resmi, bukan akun atau nomor pribadi.",
            ],
        ),
    },
    {
        prefix: "admin.cms.pesan-kontak",
        guide: guide(
            "Panduan Pesan Kontak",
            [
                {
                    title: "Baca pesan masuk",
                    desc: "Cari pesan berdasarkan nama, email, atau isi, lalu gunakan filter status untuk menemukan pesan baru.",
                },
                {
                    title: "Gunakan status tindak lanjut",
                    desc: "Tandai pesan sesuai proses internal agar tidak ada permintaan yang terlewat.",
                },
                {
                    title: "Jaga kerahasiaan data",
                    desc: "Buka detail pesan hanya untuk kebutuhan layanan dan tindak lanjut yang sah.",
                },
            ],
            [
                "Pesan kontak dapat berisi data pribadi dan harus diperlakukan sebagai informasi terbatas.",
                "Jangan menghapus atau mengubah isi pesan tanpa alasan operasional yang jelas.",
            ],
        ),
    },
    {
        prefix: "admin.identity.permissions",
        guide: guide(
            "Panduan Permission",
            [
                {
                    title: "Sinkronkan permission",
                    desc: "Gunakan pemindaian route untuk menemukan permission yang tersedia dari route aplikasi. Scan juga menyinkronkan ulang permission role default admin dan peserta.",
                },
                {
                    title: "Periksa kategori",
                    desc: "Kelompokkan permission agar mudah dipahami dan dikelola pada role.",
                },
                {
                    title: "Tinjau dampak perubahan",
                    desc: "Pastikan perubahan permission tidak membuka atau menutup akses operasional secara tidak sengaja.",
                },
            ],
            [
                "Permission menentukan visibilitas menu dan akses route.",
                "Perubahan permission dapat memengaruhi banyak role dan pengguna sekaligus.",
                "Scan Permission dapat menimpa perubahan manual permission/deny pada role default admin dan peserta.",
            ],
        ),
    },
    {
        prefix: "admin.identity.roles",
        guide: guide(
            "Panduan Role",
            [
                {
                    title: "Pilih role yang akan dikelola",
                    desc: "Tinjau role default, system, atau custom sebelum mengubah parent dan permission-nya. Role custom wajib memiliki minimal satu parent.",
                },
                {
                    title: "Atur permission secara bertahap",
                    desc: "Berikan hanya akses yang dibutuhkan oleh tanggung jawab role tersebut.",
                },
                {
                    title: "Uji dampak akses",
                    desc: "Setelah perubahan, periksa menu dan route yang terlihat oleh pengguna dengan role tersebut.",
                },
            ],
            [
                "Role adalah kumpulan permission yang menentukan akses pengguna.",
                "Hindari memberikan permission berisiko kepada role yang tidak membutuhkannya.",
            ],
        ),
    },
    {
        prefix: "admin.identity.users",
        guide: guide(
            "Panduan Pengguna",
            [
                {
                    title: "Kelola akun dan identitas",
                    desc: "Buat atau ubah data akun, role, status aktif, dan informasi pengguna sesuai kebutuhan.",
                },
                {
                    title: "Periksa status akun",
                    desc: "Pastikan status aktif, verifikasi, dan role sesuai sebelum pengguna mengakses aplikasi.",
                },
                {
                    title: "Lindungi data pengguna",
                    desc: "Gunakan akses administrasi hanya untuk kebutuhan pengelolaan akun dan dukungan layanan.",
                },
            ],
            [
                "Role dan status akun memengaruhi menu serta kemampuan pengguna.",
                "Riwayat ujian atau relasi penting dapat membatasi penghapusan akun.",
                "Jangan membagikan password atau data pribadi pengguna.",
            ],
        ),
    },
    {
        prefix: "admin.catatan-aktivitas",
        guide: guide(
            "Panduan Catatan Aktivitas",
            [
                {
                    title: "Cari aktivitas",
                    desc: "Gunakan filter dan pencarian untuk menemukan perubahan atau tindakan tertentu.",
                },
                {
                    title: "Baca konteks perubahan",
                    desc: "Gunakan kolom Objek, Event, rentang tanggal, dan tombol detail untuk memeriksa detail perubahan sebelum melakukan tindak lanjut.",
                },
                {
                    title: "Gunakan sebagai audit",
                    desc: "Jadikan catatan aktivitas sebagai referensi pemeriksaan, bukan sebagai tempat mengubah data.",
                },
            ],
            [
                "Catatan aktivitas bersifat audit dan mengikuti tindakan yang berhasil dicatat sistem.",
                "Data audit harus diperlakukan sebagai informasi internal.",
            ],
        ),
    },
    {
        prefix: "admin.komponen",
        guide: guide(
            "Panduan Pratinjau Komponen",
            [
                {
                    title: "Pilih komponen",
                    desc: "Gunakan katalog untuk melihat komponen UI yang tersedia dan status dukungannya.",
                },
                {
                    title: "Periksa variasi dan state",
                    desc: "Tinjau contoh default, hover, error, loading, modal, tooltip, dan pola interaksi lainnya.",
                },
                {
                    title: "Gunakan sebagai referensi",
                    desc: "Ikuti komponen yang sudah tersedia sebelum membuat pola UI baru pada fitur lain.",
                },
            ],
            [
                "Halaman ini adalah referensi internal untuk konsistensi UI.",
                "Perubahan komponen dasar dapat berdampak pada banyak halaman.",
            ],
        ),
    },
];

const fallbackGuide = guide(
    "Panduan Fitur Admin",
    [
        {
            title: "Pahami konteks halaman",
            desc: "Gunakan judul, breadcrumb, filter, dan informasi ringkasan untuk memahami data yang sedang dikelola.",
        },
        {
            title: "Ikuti alur yang tersedia",
            desc: "Gunakan tombol aksi sesuai urutan proses dan lengkapi validasi sebelum menyimpan perubahan.",
        },
        {
            title: "Periksa hasil tindakan",
            desc: "Pastikan notifikasi, status, dan data terkait sudah sesuai setelah setiap tindakan.",
        },
    ],
    [
        "Aksi yang tersedia mengikuti role dan permission akun.",
        "Validasi dan pembatasan relasi data tetap berlaku meskipun tombol aksi terlihat.",
    ],
);

export function getDashboardGuide(routeName) {
    if (!routeName) {
        return null;
    }

    const matchingGuide = dashboardGuides
        .filter(
            ({ prefix }) =>
                routeName === prefix || routeName.startsWith(`${prefix}.`),
        )
        .sort((first, second) => second.prefix.length - first.prefix.length)[0];

    if (matchingGuide) {
        return matchingGuide.guide;
    }

    if (routeName.startsWith("admin.") || routeName.startsWith("pengawas.")) {
        return fallbackGuide;
    }

    return null;
}
