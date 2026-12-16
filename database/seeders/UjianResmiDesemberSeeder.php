<?php

namespace Database\Seeders;

use App\Enums\AlasanSelesaiPart;
use App\Enums\JenisSection;
use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\HasilPenilaian;
use App\Models\InterpretasiSkor;
use App\Models\Jawaban;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiPartUjian;
use App\Models\SesiUjian;
use App\Models\SkemaPenilaian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class UjianResmiDesemberSeeder extends Seeder
{
    private const JUDUL_UJIAN = 'Ujian Resmi EPT Desember 2026';

    private const JUDUL_PERIODE = 'Periode Ujian Resmi EPT 7-11 Desember 2026';

    private const NAMA_PENDAFTARAN = 'Pendaftaran Ujian Resmi EPT Desember 2026';

    private const PREFIKS_NIM = '240001';

    private const JUMLAH_PESERTA = 30;

    private const JUMLAH_SOAL_PER_SECTION = 50;

    private const BUKTI_PATH = 'payments/ujian-desember-simulasi.png';

    /**
     * @var array<int, string>
     */
    private const AGEN_PERANGKAT = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('UjianResmiDesemberSeeder hanya untuk testing. Dibatalkan di production.');

            return;
        }

        $this->call(PesertaAngkatanTestingSeeder::class);
        $this->call(BankSoalLengkapSeeder::class);

        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $pbi = ProgramStudi::where('kode', 'PBI')->firstOrFail();
        $bank = BankSoal::where('program_tes_id', $ept->id)
            ->where('nama', 'Bank Soal Ujian Resmi')
            ->firstOrFail();
        $listening = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::LISTENING->value)
            ->firstOrFail();
        $reading = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::READING->value)
            ->firstOrFail();
        $skema = SkemaPenilaian::where('program_tes_id', $ept->id)->firstOrFail();
        $snapshotPenilaian = app(LayananAturanPenilaian::class)->snapshot($skema);
        $admin = $this->buatAdmin();
        $buktiPath = $this->buatBuktiPembayaran();

        $ujian = $this->buatUjian($ept, $pbi);
        $partListening = $this->buatPart($ujian, $bank, $listening, 1, 'Listening Section');
        $partReading = $this->buatPart($ujian, $bank, $reading, 2, 'Reading Section');

        $this->lampirkanSoal($partListening, $listening, $bank);
        $this->lampirkanSoal($partReading, $reading, $bank);

        $this->aturWaktu($partListening, '2026-11-01 09:05:00');
        $this->aturWaktu($partReading, '2026-11-01 09:05:00');

        $periode = $this->buatPeriode($ujian);
        $slot = $this->buatSlot($periode);

        $peserta = $this->ambilPeserta($pbi);
        $this->aturWaktuPeserta($peserta);

        $soalListening = $this->soalUntukPart($partListening);
        $soalReading = $this->soalUntukPart($partReading);

        foreach ($peserta->values() as $index => $pengguna) {
            $this->buatSimulasiPeserta(
                index: $index,
                pengguna: $pengguna,
                ujian: $ujian,
                slot: $slot,
                admin: $admin,
                skema: $skema,
                snapshotPenilaian: $snapshotPenilaian,
                buktiPath: $buktiPath,
                partListening: $partListening,
                partReading: $partReading,
                soalListening: $soalListening,
                soalReading: $soalReading,
            );
        }

        $this->command->info('UjianResmiDesemberSeeder selesai.');
        $this->command->info(
            'Ujian: '.self::JUDUL_UJIAN
            .' | Peserta: '.self::JUMLAH_PESERTA
            .' | Sesi: '.self::JUMLAH_PESERTA
            .' | Sertifikat: '.self::JUMLAH_PESERTA,
        );
    }

    private function buatAdmin(): Pengguna
    {
        $admin = Pengguna::firstOrCreate(
            ['email' => 'admin@ept.test'],
            [
                'name' => 'Admin Ujian Desember',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );

        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function buatUjian(ProgramTes $ept, ProgramStudi $pbi): Ujian
    {
        $ujian = Ujian::updateOrCreate(
            ['judul' => self::JUDUL_UJIAN],
            [
                'program_tes_id' => $ept->id,
                'deskripsi' => 'Data simulasi ujian resmi EPT periode 7-11 Desember 2026 untuk pengujian laporan dan dokumentasi.',
                'mode' => ModeUjian::OFFICIAL->value,
                'lingkup' => LingkupUjian::PRODI->value,
                'durasi_menit' => 120,
                'aktif' => true,
            ],
        );

        $ujian->programStudi()->sync([$pbi->id]);
        $this->aturWaktu($ujian, '2026-11-01 09:00:00');

        return $ujian;
    }

    private function buatPart(
        Ujian $ujian,
        BankSoal $bank,
        Section $section,
        int $urutan,
        string $judul,
    ): PartUjian {
        $part = PartUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'urutan' => $urutan],
            [
                'bank_soal_id' => $bank->id,
                'section_id' => $section->id,
                'judul' => $judul,
                'jumlah_soal' => self::JUMLAH_SOAL_PER_SECTION,
            ],
        );

        return $part;
    }

    private function lampirkanSoal(PartUjian $part, Section $section, BankSoal $bank): void
    {
        $soal = Soal::query()
            ->where('bank_soal_id', $bank->id)
            ->where('section_id', $section->id)
            ->orderBy('urutan')
            ->limit(self::JUMLAH_SOAL_PER_SECTION)
            ->get();

        DB::table('soal_part_ujian')->where('part_ujian_id', $part->id)->delete();

        $baris = $soal->values()
            ->map(fn (Soal $item, int $urutan): array => [
                'id' => (string) Str::uuid(),
                'part_ujian_id' => $part->id,
                'soal_id' => $item->id,
                'urutan' => $urutan + 1,
            ])
            ->all();

        if ($baris !== []) {
            DB::table('soal_part_ujian')->insert($baris);
        }

        $part->update(['jumlah_soal' => count($baris)]);
    }

    private function buatPeriode(Ujian $ujian): PeriodeUjian
    {
        $periode = PeriodeUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'judul' => self::JUDUL_PERIODE],
            [
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-11',
                'aktif' => false,
            ],
        );

        PeriodePendaftaranUjian::updateOrCreate(
            ['periode_ujian_id' => $periode->id],
            [
                'nama' => self::NAMA_PENDAFTARAN,
                'tanggal_dibuka' => '2026-12-07',
                'jam_dibuka' => '08:00:00',
                'tanggal_ditutup' => '2026-12-09',
                'jam_ditutup' => '23:59:59',
                'aktif' => false,
                'catatan' => 'Data simulasi pendaftaran ujian resmi Desember 2026.',
            ],
        );

        $this->aturWaktu($periode, '2026-11-01 09:10:00');

        return $periode;
    }

    private function buatSlot(PeriodeUjian $periode): SlotUjian
    {
        $slot = SlotUjian::query()
            ->where('periode_ujian_id', $periode->id)
            ->whereDate('tanggal', '2026-12-10')
            ->where('waktu_mulai', '08:00:00')
            ->first();

        if ($slot === null) {
            $slot = new SlotUjian([
                'periode_ujian_id' => $periode->id,
                'tanggal' => '2026-12-10',
                'waktu_mulai' => '08:00:00',
            ]);
        }

        $slot->fill([
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => self::JUMLAH_PESERTA,
            'aktif' => false,
        ])->save();

        $this->aturWaktu($slot, '2026-11-01 09:15:00');

        return $slot;
    }

    /**
     * @return Collection<int, Pengguna>
     */
    private function ambilPeserta(ProgramStudi $pbi): Collection
    {
        $peserta = Pengguna::query()
            ->whereHas(
                'profilPeserta',
                fn ($query) => $query
                    ->where('program_studi_id', $pbi->id)
                    ->where('nomor_identitas', 'like', self::PREFIKS_NIM.'%'),
            )
            ->orderBy('name')
            ->get();

        if ($peserta->count() !== self::JUMLAH_PESERTA) {
            throw new RuntimeException(
                'Jumlah peserta PBI angkatan 2024 harus '.self::JUMLAH_PESERTA
                .', ditemukan '.$peserta->count().'. Jalankan PesertaAngkatanTestingSeeder terlebih dahulu.',
            );
        }

        return $peserta;
    }

    /**
     * @param  Collection<int, Pengguna>  $peserta
     */
    private function aturWaktuPeserta(Collection $peserta): void
    {
        $ids = $peserta->pluck('id')->all();

        DB::table('users')
            ->whereIn('id', $ids)
            ->update([
                'created_at' => '2024-08-01 08:00:00',
                'updated_at' => '2026-12-08 17:30:00',
            ]);
    }

    /**
     * @param  Collection<int, Soal>  $soalListening
     * @param  Collection<int, Soal>  $soalReading
     */
    private function buatSimulasiPeserta(
        int $index,
        Pengguna $pengguna,
        Ujian $ujian,
        SlotUjian $slot,
        Pengguna $admin,
        SkemaPenilaian $skema,
        array $snapshotPenilaian,
        string $buktiPath,
        PartUjian $partListening,
        PartUjian $partReading,
        Collection $soalListening,
        Collection $soalReading,
    ): void {
        $waktuDaftar = Carbon::parse('2026-12-08 08:00:00')->addMinutes($index * 15);
        $waktuProses = Carbon::parse('2026-12-08 16:30:00')->addMinutes($index * 2);

        $pendaftaran = PendaftaranUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $pengguna->id,
            ],
            [
                'status' => StatusPendaftaranUjian::APPROVED->value,
                'lokasi_bukti_pembayaran' => $buktiPath,
                'nama_asli_bukti_pembayaran' => 'bukti-pembayaran-simulasi.png',
                'tipe_mime_bukti_pembayaran' => 'image/png',
                'ukuran_bukti_pembayaran' => Storage::disk('local')->size($buktiPath),
                'catatan_admin' => 'Data simulasi: berkas lengkap, pendaftaran disetujui.',
                'diproses_oleh_id' => $admin->id,
                'diproses_pada' => $waktuProses,
            ],
        );

        $this->aturWaktu(
            $pendaftaran,
            $waktuDaftar->format('Y-m-d H:i:s'),
            $waktuProses->format('Y-m-d H:i:s'),
        );

        $profil = $pengguna->profilPeserta;
        $profil?->update(['identitas_terkunci_pada' => $waktuProses]);

        if ($profil !== null) {
            $this->aturWaktu(
                $profil,
                '2024-08-01 08:10:00',
                $waktuProses->format('Y-m-d H:i:s'),
            );
        }

        $mulai = Carbon::parse('2026-12-10 08:00:00');
        $selesaiListening = $mulai->copy()->addMinutes(40 + ($index % 6));
        $mulaiReading = $selesaiListening->copy();
        $selesaiReading = Carbon::parse('2026-12-10 09:45:00')->addMinutes($index % 16);
        $diserahkan = $selesaiReading->copy();

        $benarMenyimak = 25 + ($index % 15);
        $benarMembaca = 30 + intdiv($index, 15) + ($index % 15);
        $skorMenyimak = 100.0 + (2 * $benarMenyimak);
        $skorMembaca = 100.0 + (2 * $benarMembaca);
        $skorTotal = $skorMenyimak + $skorMembaca;

        $interpretasi = InterpretasiSkor::query()
            ->where('skema_penilaian_id', $skema->id)
            ->where('skor_minimum', '<=', $skorTotal)
            ->where('skor_maksimum', '>=', $skorTotal)
            ->first();

        if ($interpretasi === null || ! $interpretasi->lulus) {
            throw new RuntimeException(
                'Interpretasi skor lulus tidak ditemukan untuk total '.$skorTotal.'.',
            );
        }

        $sesi = SesiUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $pengguna->id,
            ],
            [
                'ujian_id' => $ujian->id,
                'status' => StatusSesi::SUBMITTED->value,
                'dimulai_pada' => $mulai,
                'diserahkan_pada' => $diserahkan,
                'dihentikan_pada' => null,
                'alasan_penghentian' => null,
                'part_ujian_aktif_id' => null,
                'skema_penilaian_id' => $skema->id,
                'snapshot_penilaian' => $snapshotPenilaian,
                'snapshot_identitas' => $this->snapshotIdentitas($pengguna),
                'keaktifan_terakhir_pada' => $diserahkan,
                'status_tinjauan' => null,
                'catatan_tinjauan' => null,
                'peninjau_id' => null,
                'ditinjau_pada' => null,
                'sertifikat_gagal_pada' => null,
                'sertifikat_error' => null,
                'skor_membaca' => $skorMembaca,
                'skor_menyimak' => $skorMenyimak,
                'skor_berbicara' => null,
                'skor_menulis' => null,
                'skor_total' => $skorTotal,
                'skor_total_maksimum' => 400.0,
                'lulus' => true,
                'tingkat_cefr' => $interpretasi->tingkat_cefr,
                'label_tingkat' => $interpretasi->label_tingkat,
                'deskripsi_tingkat' => $interpretasi->deskripsi,
                'ditandai' => false,
                'alasan_penandaan' => null,
                'jumlah_pelanggaran' => 0,
                'batas_pelanggaran' => $ujian->programTes->batas_pelanggaran,
                'jenis_perangkat' => $index % 2 === 0 ? 'desktop' : 'laptop',
                'agen_pengguna_perangkat' => self::AGEN_PERANGKAT[$index % count(self::AGEN_PERANGKAT)],
            ],
        );

        $this->aturWaktu(
            $sesi,
            $mulai->format('Y-m-d H:i:s'),
            $diserahkan->format('Y-m-d H:i:s'),
        );

        $partSesiListening = SesiPartUjian::updateOrCreate(
            [
                'sesi_ujian_id' => $sesi->id,
                'part_ujian_id' => $partListening->id,
            ],
            [
                'durasi_menit' => $partListening->section->durasi_menit,
                'dimulai_pada' => $mulai,
                'selesai_pada' => $selesaiListening,
                'alasan_selesai' => AlasanSelesaiPart::DISERAHKAN->value,
            ],
        );

        $partSesiReading = SesiPartUjian::updateOrCreate(
            [
                'sesi_ujian_id' => $sesi->id,
                'part_ujian_id' => $partReading->id,
            ],
            [
                'durasi_menit' => $partReading->section->durasi_menit,
                'dimulai_pada' => $mulaiReading,
                'selesai_pada' => $selesaiReading,
                'alasan_selesai' => AlasanSelesaiPart::DISERAHKAN->value,
            ],
        );

        $this->aturWaktu(
            $partSesiListening,
            $mulai->format('Y-m-d H:i:s'),
            $selesaiListening->format('Y-m-d H:i:s'),
        );
        $this->aturWaktu(
            $partSesiReading,
            $mulaiReading->format('Y-m-d H:i:s'),
            $selesaiReading->format('Y-m-d H:i:s'),
        );

        $hasilListening = HasilPenilaian::updateOrCreate(
            [
                'sesi_ujian_id' => $sesi->id,
                'section_id' => $partListening->section_id,
            ],
            [
                'skema_penilaian_id' => $skema->id,
                'jumlah_benar' => $benarMenyimak,
                'jumlah_soal' => self::JUMLAH_SOAL_PER_SECTION,
                'skor_skala' => $skorMenyimak,
                'rincian' => null,
            ],
        );

        $hasilReading = HasilPenilaian::updateOrCreate(
            [
                'sesi_ujian_id' => $sesi->id,
                'section_id' => $partReading->section_id,
            ],
            [
                'skema_penilaian_id' => $skema->id,
                'jumlah_benar' => $benarMembaca,
                'jumlah_soal' => self::JUMLAH_SOAL_PER_SECTION,
                'skor_skala' => $skorMembaca,
                'rincian' => null,
            ],
        );

        $this->aturWaktu($hasilListening, $diserahkan->format('Y-m-d H:i:s'));
        $this->aturWaktu($hasilReading, $diserahkan->format('Y-m-d H:i:s'));

        $this->buatJawaban(
            $sesi,
            $soalListening,
            $benarMenyimak,
            $selesaiListening->format('Y-m-d H:i:s'),
        );
        $this->buatJawaban(
            $sesi,
            $soalReading,
            $benarMembaca,
            $selesaiReading->format('Y-m-d H:i:s'),
        );

        $testNowSebelumnya = Carbon::getTestNow();
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:05:00'));

        try {
            $sertifikat = app(TerbitkanSertifikat::class)->execute($sesi);

            if ($sertifikat === null) {
                throw new RuntimeException(
                    'Sertifikat gagal diterbitkan untuk sesi '.$sesi->id.'.',
                );
            }
        } finally {
            Carbon::setTestNow($testNowSebelumnya);
        }
    }

    /**
     * @param  Collection<int, Soal>  $soal
     */
    private function buatJawaban(
        SesiUjian $sesi,
        Collection $soal,
        int $jumlahBenar,
        string $waktu,
    ): void {
        $indeksBenar = $this->indeksBenar($sesi->id, $soal->count(), $jumlahBenar);

        foreach ($soal->values() as $index => $item) {
            $benar = in_array($index, $indeksBenar, true);

            $jawaban = Jawaban::updateOrCreate(
                [
                    'sesi_ujian_id' => $sesi->id,
                    'soal_id' => $item->id,
                ],
                [
                    'teks_jawaban' => $benar
                        ? $item->kunci_jawaban
                        : $this->jawabanSalah($item->kunci_jawaban, $index),
                    'benar' => $benar,
                ],
            );

            $this->aturWaktu($jawaban, $waktu);
        }
    }

    /**
     * @return array<int, int>
     */
    private function indeksBenar(string $sesiId, int $jumlahSoal, int $jumlahBenar): array
    {
        return collect(range(0, $jumlahSoal - 1))
            ->sortBy(fn (int $index): int => crc32($sesiId.'-'.$index))
            ->take($jumlahBenar)
            ->sort()
            ->values()
            ->all();
    }

    private function jawabanSalah(string $kunciJawaban, int $index): string
    {
        $pilihan = ['A', 'B', 'C', 'D'];
        $kunci = strtoupper(trim($kunciJawaban));
        $indeksKunci = array_search($kunci, $pilihan, true);
        $indeksSalah = (($indeksKunci === false ? 0 : $indeksKunci) + 1 + ($index % 3)) % 4;

        return $pilihan[$indeksSalah];
    }

    /**
     * @return Collection<int, Soal>
     */
    private function soalUntukPart(PartUjian $part): Collection
    {
        $ids = DB::table('soal_part_ujian')
            ->where('part_ujian_id', $part->id)
            ->orderBy('urutan')
            ->pluck('soal_id')
            ->all();

        $soal = Soal::query()->whereIn('id', $ids)->get()->keyBy('id');

        return new Collection(
            collect($ids)
                ->map(fn (string $id): ?Soal => $soal->get($id))
                ->filter()
                ->values()
                ->all(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotIdentitas(Pengguna $pengguna): array
    {
        $pengguna->loadMissing(['profilPeserta.fakultas', 'profilPeserta.programStudi']);
        $profil = $pengguna->profilPeserta;

        return [
            'nama' => $pengguna->name,
            'jenis_peserta' => $profil?->jenis_peserta?->value,
            'nomor_identitas' => $profil?->nomor_identitas,
            'fakultas' => $profil?->fakultas?->nama,
            'program_studi' => $profil?->programStudi?->nama,
            'tahun_mulai' => $profil?->tahun_mulai,
        ];
    }

    private function buatBuktiPembayaran(): string
    {
        $binary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=',
        );

        Storage::disk('local')->put(self::BUKTI_PATH, $binary);

        return self::BUKTI_PATH;
    }

    private function aturWaktu(Model $model, string $dibuat, ?string $diperbarui = null): void
    {
        DB::table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->update([
                'created_at' => $dibuat,
                'updated_at' => $diperbarui ?? $dibuat,
            ]);
    }
}
