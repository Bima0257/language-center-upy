<?php

namespace Database\Seeders;

use App\Enums\JenisPeserta;
use App\Enums\JenisSection;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\CatatanPelanggaran;
use App\Models\Fakultas;
use App\Models\HasilPenilaian;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiPartUjian;
use App\Models\SesiUjian;
use App\Models\SkemaPenilaian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UjianSeeder extends Seeder
{
    private const FOTO_PESERTA = 'photos/demo-peserta.png';

    private const KTM_PESERTA = 'ktm/demo-peserta.png';

    public function run(): void
    {
        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankResmi = BankSoal::where('program_tes_id', $ept->id)
            ->where('nama', 'Bank Soal Ujian Resmi')
            ->firstOrFail();
        $bankTryout = BankSoal::where('program_tes_id', $ept->id)
            ->where('nama', 'Bank Soal Ujian Tryout')
            ->firstOrFail();
        $sectionMenyimak = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::LISTENING->value)
            ->firstOrFail();
        $sectionMembaca = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::READING->value)
            ->firstOrFail();

        [$ujianResmi, $partMenyimakResmi] = $this->buatUjian(
            'Ujian Resmi EPT',
            'official',
            'Ujian resmi EPT dengan 50 soal Listening dan 50 soal Reading.',
            $ept->id,
            $bankResmi,
            $sectionMenyimak,
            $sectionMembaca,
        );

        $this->buatUjian(
            'Ujian Tryout EPT',
            'tryout',
            'Simulasi EPT dengan 50 soal Listening dan 50 soal Reading.',
            $ept->id,
            $bankTryout,
            $sectionMenyimak,
            $sectionMembaca,
        );

        $mahasiswaDemo = $this->buatPesertaDemo();
        $admin = Pengguna::where('email', 'admin@ept.test')->first();
        $peserta = Pengguna::where('email', 'peserta@ept.test')->first();

        if ($peserta !== null) {
            $this->hapusPendaftaranDemoLama($peserta, $ujianResmi);
        }

        $skemaPenilaian = SkemaPenilaian::where('program_tes_id', $ept->id)->first();
        $snapshotPenilaian = $skemaPenilaian !== null
            ? app(LayananAturanPenilaian::class)->snapshot($skemaPenilaian)
            : null;

        $periodeDemo = $this->buatPeriodeUjian(
            $ujianResmi,
            'Gelombang Demo EPT',
            now()->subDay()->toDateString(),
            now()->addDay()->toDateString(),
        );
        $this->buatPeriodePendaftaran(
            $periodeDemo,
            'Pendaftaran Ujian Resmi EPT',
            now()->subDay()->toDateString(),
            now()->addDay()->toDateString(),
            'Data demo untuk pengelolaan periode pendaftaran dan slot peserta.',
        );

        $slotUjian = $this->buatSlotDemo($periodeDemo);

        $periodePendaftaranPeserta = $this->buatPeriodeUjian(
            $ujianResmi,
            'Gelombang Pendaftaran Peserta',
            now()->toDateString(),
            now()->addDays(7)->toDateString(),
        );
        $this->buatPeriodePendaftaran(
            $periodePendaftaranPeserta,
            'Pendaftaran Gelombang Peserta',
            now()->subDay()->toDateString(),
            now()->addDays(7)->toDateString(),
            'Data demo untuk pendaftaran ujian resmi oleh peserta.',
        );
        $this->buatSlotTunggal(
            $periodePendaftaranPeserta,
            now()->addDays(2)->toDateString(),
            '08:00:00',
            '10:00:00',
        );

        $periodeDitandai = $this->buatPeriodeUjian(
            $ujianResmi,
            'Gelombang Flagged EPT',
            now()->subDays(2)->toDateString(),
            now()->toDateString(),
        );
        $slotDitandai = $this->buatSlotTunggal(
            $periodeDitandai,
            now()->subDay()->toDateString(),
            '08:00:00',
            '10:00:00',
        );

        $periodeDiserahkan = $this->buatPeriodeUjian(
            $ujianResmi,
            'Gelombang Submitted EPT',
            now()->subDays(3)->toDateString(),
            now()->subDays(2)->toDateString(),
            false,
        );
        $slotDiserahkan = $this->buatSlotTunggal(
            $periodeDiserahkan,
            now()->subDays(2)->toDateString(),
            '08:00:00',
            '10:00:00',
        );

        if ($admin !== null) {
            $this->buatPendaftaranDemo($slotUjian, $mahasiswaDemo, $admin);
            $this->buatPendaftaranDemo($slotDitandai, $mahasiswaDemo, $admin);
            $this->buatPendaftaranDemo($slotDiserahkan, $mahasiswaDemo, $admin);
        }

        $mahasiswaDemo->profilPeserta?->update(['identitas_terkunci_pada' => now()]);

        $sesiAktif = $this->buatSesiDemo(
            $slotUjian,
            $mahasiswaDemo,
            StatusSesi::IN_PROGRESS,
            $partMenyimakResmi,
            $skemaPenilaian,
            $snapshotPenilaian,
            [
                'dimulai_pada' => now()->subMinutes(25),
                'jumlah_pelanggaran' => 1,
            ],
        );

        SesiPartUjian::where('sesi_ujian_id', $sesiAktif->id)->delete();
        SesiPartUjian::create([
            'sesi_ujian_id' => $sesiAktif->id,
            'part_ujian_id' => $partMenyimakResmi->id,
            'durasi_menit' => $partMenyimakResmi->section->durasi_menit,
            'dimulai_pada' => $sesiAktif->dimulai_pada,
        ]);

        CatatanPelanggaran::where('sesi_ujian_id', $sesiAktif->id)->delete();
        CatatanPelanggaran::create([
            'sesi_ujian_id' => $sesiAktif->id,
            'jenis' => 'tab_switch',
            'tingkat' => 'minor',
            'deskripsi' => 'Peserta pindah tab ke aplikasi lain.',
            'jumlah_pelanggaran' => 1,
        ]);

        $sesiDitandai = $this->buatSesiDemo(
            $slotDitandai,
            $mahasiswaDemo,
            StatusSesi::TERMINATED,
            null,
            null,
            null,
            [
                'dimulai_pada' => now()->subHours(2),
                'dihentikan_pada' => now()->subHour(),
                'alasan_penghentian' => '3 strikes violation',
                'jumlah_pelanggaran' => 3,
                'ditandai' => true,
                'alasan_penandaan' => 'Pelanggaran mencapai 3 strike.',
            ],
        );

        CatatanPelanggaran::where('sesi_ujian_id', $sesiDitandai->id)->delete();
        foreach ([
            ['tab_switch', 'Peserta pindah tab — strike 1.', 1],
            ['fullscreen_exit', 'Peserta keluar dari mode layar penuh — strike 2.', 2],
            ['tab_switch', 'Peserta pindah tab kembali — strike 3. Sesi dihentikan otomatis.', 3],
        ] as [$jenis, $deskripsi, $strike]) {
            CatatanPelanggaran::create([
                'sesi_ujian_id' => $sesiDitandai->id,
                'jenis' => $jenis,
                'tingkat' => 'minor',
                'deskripsi' => $deskripsi,
                'jumlah_pelanggaran' => $strike,
            ]);
        }

        $sesiDiserahkan = $this->buatSesiDemo(
            $slotDiserahkan,
            $mahasiswaDemo,
            StatusSesi::SUBMITTED,
            null,
            $skemaPenilaian,
            $snapshotPenilaian,
            [
                'dimulai_pada' => now()->subDays(1),
                'diserahkan_pada' => now()->subDays(1)->addMinutes(115),
                'jumlah_pelanggaran' => 0,
                'skor_membaca' => 186.0,
                'skor_menyimak' => 174.0,
                'skor_total' => 360.0,
                'skor_total_maksimum' => 400.0,
                'lulus' => true,
                'tingkat_cefr' => 'B2-',
                'label_tingkat' => 'Very Good',
                'deskripsi_tingkat' => 'Independent User',
            ],
        );

        if ($skemaPenilaian !== null) {
            HasilPenilaian::updateOrCreate(
                [
                    'sesi_ujian_id' => $sesiDiserahkan->id,
                    'section_id' => $sectionMembaca->id,
                ],
                [
                    'skema_penilaian_id' => $skemaPenilaian->id,
                    'jumlah_benar' => 43,
                    'jumlah_soal' => 50,
                    'skor_skala' => 186.0,
                ],
            );

            HasilPenilaian::updateOrCreate(
                [
                    'sesi_ujian_id' => $sesiDiserahkan->id,
                    'section_id' => $sectionMenyimak->id,
                ],
                [
                    'skema_penilaian_id' => $skemaPenilaian->id,
                    'jumlah_benar' => 37,
                    'jumlah_soal' => 50,
                    'skor_skala' => 174.0,
                ],
            );
        }

        $this->command->info('UjianSeeder: data demo siap (peserta untuk pendaftaran, demo-peserta untuk pengerjaan).');
    }

    private function buatPesertaDemo(): Pengguna
    {
        $peserta = Pengguna::updateOrCreate(
            ['email' => 'demo-peserta@ept.test'],
            [
                'name' => 'Peserta Demo Proktor',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );
        $peserta->syncRoles(['peserta']);

        $fkip = Fakultas::where('kode', 'FKIP')->first();
        $pbi = ProgramStudi::where('kode', 'PBI')->first();

        if ($fkip !== null && $pbi !== null) {
            $this->simpanDokumenPesertaDemo();
            $peserta->update(['foto' => self::FOTO_PESERTA]);

            ProfilPeserta::updateOrCreate(
                ['pengguna_id' => $peserta->id],
                [
                    'jenis_peserta' => JenisPeserta::MAHASISWA->value,
                    'nomor_identitas' => '2200010099',
                    'lokasi_ktm' => self::KTM_PESERTA,
                    'fakultas_id' => $fkip->id,
                    'program_studi_id' => $pbi->id,
                    'tahun_mulai' => 2022,
                ],
            );
            $peserta->programStudis()->sync([$pbi->id]);
        }

        return $peserta->fresh(['profilPeserta.fakultas', 'profilPeserta.programStudi']);
    }

    private function simpanDokumenPesertaDemo(): void
    {
        $gambar = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=',
        );

        Storage::disk('public')->put(self::FOTO_PESERTA, $gambar);
        Storage::disk('local')->put(self::KTM_PESERTA, $gambar);
    }

    private function hapusPendaftaranDemoLama(Pengguna $peserta, Ujian $ujian): void
    {
        PendaftaranUjian::query()
            ->where('pengguna_id', $peserta->id)
            ->where('catatan_admin', 'like', 'Data demo:%')
            ->whereHas(
                'slotUjian.periodeUjian',
                fn ($query) => $query->where('ujian_id', $ujian->id),
            )
            ->delete();
    }

    private function buatPeriodeUjian(
        Ujian $ujian,
        string $judul,
        string $tanggalMulai,
        string $tanggalSelesai,
        bool $aktif = true,
    ): PeriodeUjian {
        return PeriodeUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'judul' => $judul],
            [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'aktif' => $aktif,
            ],
        );
    }

    private function buatPeriodePendaftaran(
        PeriodeUjian $periode,
        string $nama,
        string $tanggalDibuka,
        string $tanggalDitutup,
        string $catatan,
    ): void {
        PeriodePendaftaranUjian::updateOrCreate(
            ['periode_ujian_id' => $periode->id],
            [
                'nama' => $nama,
                'tanggal_dibuka' => $tanggalDibuka,
                'jam_dibuka' => '00:00:00',
                'tanggal_ditutup' => $tanggalDitutup,
                'jam_ditutup' => '23:59:59',
                'aktif' => true,
                'catatan' => $catatan,
            ],
        );
    }

    private function buatSlotDemo(PeriodeUjian $periode): SlotUjian
    {
        $slots = SlotUjian::where('periode_ujian_id', $periode->id)
            ->orderBy('waktu_mulai')
            ->get();

        $slotUjian = $slots->get(0) ?? new SlotUjian(['periode_ujian_id' => $periode->id]);
        $slotUjian->fill([
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subHour()->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ])->save();

        $slotPengerjaan = $slots->get(1) ?? new SlotUjian(['periode_ujian_id' => $periode->id]);
        $slotPengerjaan->fill([
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 120,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ])->save();

        return $slotUjian;
    }

    private function buatSlotTunggal(
        PeriodeUjian $periode,
        string $tanggal,
        string $mulai,
        string $selesai,
    ): SlotUjian {
        $slot = SlotUjian::where('periode_ujian_id', $periode->id)
            ->orderBy('waktu_mulai')
            ->first() ?? new SlotUjian(['periode_ujian_id' => $periode->id]);

        $slot->fill([
            'tanggal' => $tanggal,
            'waktu_mulai' => $mulai,
            'waktu_selesai' => $selesai,
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ])->save();

        return $slot;
    }

    private function buatPendaftaranDemo(SlotUjian $slot, Pengguna $pengguna, Pengguna $admin): PendaftaranUjian
    {
        return PendaftaranUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $pengguna->id,
            ],
            [
                'status' => StatusPendaftaranUjian::APPROVED,
                'lokasi_bukti_pembayaran' => null,
                'nama_asli_bukti_pembayaran' => null,
                'tipe_mime_bukti_pembayaran' => null,
                'ukuran_bukti_pembayaran' => null,
                'catatan_admin' => 'Data demo: pendaftaran disetujui untuk pengujian sesi ujian resmi.',
                'diproses_oleh_id' => $admin->id,
                'diproses_pada' => now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function buatSesiDemo(
        SlotUjian $slot,
        Pengguna $pengguna,
        StatusSesi $status,
        ?PartUjian $partAktif,
        ?SkemaPenilaian $skema,
        ?array $snapshotPenilaian,
        array $tambahan,
    ): SesiUjian {
        return SesiUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $pengguna->id,
            ],
            [
                'ujian_id' => $slot->periodeUjian->ujian_id,
                'status' => $status,
                'part_ujian_aktif_id' => $partAktif?->id,
                'skema_penilaian_id' => $skema?->id,
                'snapshot_penilaian' => $snapshotPenilaian,
                'snapshot_identitas' => $this->snapshotIdentitas($pengguna),
                'batas_pelanggaran' => $slot->periodeUjian->ujian->programTes->batas_pelanggaran,
                'jenis_perangkat' => 'desktop',
                'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ...$tambahan,
            ],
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

    /**
     * @return array{0: Ujian, 1: PartUjian, 2: PartUjian}
     */
    private function buatUjian(
        string $judul,
        string $mode,
        string $deskripsi,
        string $programTesId,
        BankSoal $bankSoal,
        Section $sectionMenyimak,
        Section $sectionMembaca,
    ): array {
        $ujian = Ujian::updateOrCreate(
            ['judul' => $judul],
            [
                'program_tes_id' => $programTesId,
                'deskripsi' => $deskripsi,
                'mode' => $mode,
                'lingkup' => 'umum',
                'durasi_menit' => 120,
                'aktif' => true,
            ],
        );

        $partMenyimak = PartUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'urutan' => 1],
            [
                'bank_soal_id' => $bankSoal->id,
                'section_id' => $sectionMenyimak->id,
                'judul' => 'Listening Section',
                'jumlah_soal' => 50,
            ],
        );

        $partMembaca = PartUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'urutan' => 2],
            [
                'bank_soal_id' => $bankSoal->id,
                'section_id' => $sectionMembaca->id,
                'judul' => 'Reading Section',
                'jumlah_soal' => 50,
            ],
        );

        $this->lampirkanSoal($partMenyimak, $sectionMenyimak->id, $bankSoal->id);
        $this->lampirkanSoal($partMembaca, $sectionMembaca->id, $bankSoal->id);

        return [$ujian, $partMenyimak, $partMembaca];
    }

    private function lampirkanSoal(PartUjian $part, string $sectionId, string $bankSoalId): void
    {
        $soal = Soal::where('bank_soal_id', $bankSoalId)
            ->where('section_id', $sectionId)
            ->orderBy('urutan')
            ->get();

        DB::table('soal_part_ujian')->where('part_ujian_id', $part->id)->delete();

        $baris = [];

        foreach ($soal as $urutan => $item) {
            $baris[] = [
                'id' => (string) Str::uuid(),
                'part_ujian_id' => $part->id,
                'soal_id' => $item->id,
                'urutan' => $urutan + 1,
            ];
        }

        if ($baris !== []) {
            DB::table('soal_part_ujian')->insert($baris);
        }

        $part->update(['jumlah_soal' => count($baris)]);
    }
}
