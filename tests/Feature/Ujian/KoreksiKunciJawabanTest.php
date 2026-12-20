<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Models\AturanPenilaian;
use App\Models\BankSoal;
use App\Models\HasilPenilaian;
use App\Models\InterpretasiSkor;
use App\Models\Jawaban;
use App\Models\PartSoal;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SkemaPenilaian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Database\Seeders\KebijakanMateriSoalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoreksiKunciJawabanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): void
    {
        $this->post('/login', [
            'email' => $peran.'@ept.test',
            'password' => 'password',
        ]);
    }

    /**
     * @param  array{0: string, 1: string}  $jawaban
     * @return array<string, mixed>
     */
    private function buatSesiTersubmit(array $jawaban, bool $denganSertifikat = false): array
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTes = ProgramTes::create([
            'kode' => '990',
            'nama' => 'Program Tes Koreksi Kunci',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $section = Section::create([
            'program_tes_id' => $programTes->id,
            'kode' => '990001',
            'nama' => 'Reading',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->seed(KebijakanMateriSoalSeeder::class);

        $bankSoal = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Koreksi Kunci',
            'aktif' => true,
        ]);
        $partSoal = PartSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'nama' => 'Part 1',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Koreksi Kunci',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $partUjian = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading',
            'urutan' => 1,
            'jumlah_soal' => 2,
        ]);

        $daftarSoal = collect([1, 2])->map(fn (int $urutan): Soal => Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'part_soal_id' => $partSoal->id,
            'teks_soal' => "Pertanyaan koreksi {$urutan}",
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => $urutan,
        ]))->values();

        foreach ($daftarSoal as $soal) {
            $partUjian->soalPartUjian()->create([
                'soal_id' => $soal->id,
                'urutan' => $soal->urutan,
            ]);
        }

        $skema = SkemaPenilaian::create([
            'program_tes_id' => $programTes->id,
            'metode_total' => 'jumlah',
            'skala_total_minimum' => 10,
            'skala_total_maksimum' => 100,
        ]);

        AturanPenilaian::create([
            'skema_penilaian_id' => $skema->id,
            'program_tes_id' => $programTes->id,
            'section_id' => $section->id,
            'kode_section' => $section->kode,
            'tabel_konversi' => [
                0 => 10,
                1 => 55,
                2 => 100,
            ],
            'skor_mentah_maksimum' => 2,
            'skor_skala_minimum' => 10,
            'skor_skala_maksimum' => 100,
        ]);

        InterpretasiSkor::create([
            'skema_penilaian_id' => $skema->id,
            'program_tes_id' => $programTes->id,
            'skor_minimum' => 0,
            'skor_maksimum' => 60,
            'tingkat_cefr' => 'A1',
            'label_tingkat' => 'Beginning',
            'lulus' => false,
            'deskripsi' => 'Beginner',
        ]);
        InterpretasiSkor::create([
            'skema_penilaian_id' => $skema->id,
            'program_tes_id' => $programTes->id,
            'skor_minimum' => 61,
            'skor_maksimum' => 100,
            'tingkat_cefr' => 'A2',
            'label_tingkat' => 'Basic',
            'lulus' => true,
            'deskripsi' => 'Elementary',
        ]);

        $snapshot = app(LayananAturanPenilaian::class)->snapshotProgram($programTes->id);
        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Koreksi Kunci',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);
        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subHour()->format('H:i:s'),
            'waktu_selesai' => now()->addHour()->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $jumlahBenar = 0;

        foreach ($daftarSoal as $indeks => $soal) {
            if ($jawaban[$indeks] === $soal->kunci_jawaban) {
                $jumlahBenar++;
            }
        }

        $skor = match ($jumlahBenar) {
            2 => 100.0,
            1 => 55.0,
            default => 10.0,
        };
        $lulus = $jumlahBenar === 2;

        $sesi = SesiUjian::create([
            'ujian_id' => $ujian->id,
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now()->subMinutes(5),
            'part_ujian_aktif_id' => $partUjian->id,
            'skema_penilaian_id' => $skema->id,
            'snapshot_penilaian' => $snapshot,
            'skor_membaca' => $skor,
            'skor_menyimak' => 0,
            'skor_total' => $skor,
            'skor_total_maksimum' => 100.0,
            'lulus' => $lulus,
            'tingkat_cefr' => $lulus ? 'A2' : 'A1',
            'label_tingkat' => $lulus ? 'Basic' : 'Beginning',
            'deskripsi_tingkat' => $lulus ? 'Elementary' : 'Beginner',
            'ditandai' => false,
        ]);

        foreach ($daftarSoal as $indeks => $soal) {
            Jawaban::create([
                'sesi_ujian_id' => $sesi->id,
                'soal_id' => $soal->id,
                'teks_jawaban' => $jawaban[$indeks],
                'benar' => $jawaban[$indeks] === $soal->kunci_jawaban,
            ]);
        }

        HasilPenilaian::create([
            'sesi_ujian_id' => $sesi->id,
            'section_id' => $section->id,
            'skema_penilaian_id' => $skema->id,
            'jumlah_benar' => $jumlahBenar,
            'jumlah_soal' => 2,
            'skor_skala' => $skor,
        ]);

        $sertifikat = null;

        if ($denganSertifikat) {
            $sertifikat = Sertifikat::create([
                'sesi_ujian_id' => $sesi->id,
                'nomor_sertifikat' => '0001/990/PB.UPY/'.now()->format('m').'/'.now()->format('Y'),
                'diterbitkan_pada' => now(),
                'berlaku_hingga' => now()->addYear()->toDateString(),
                'status' => 'aktif',
            ]);
        }

        return compact(
            'pengguna',
            'programTes',
            'section',
            'bankSoal',
            'partSoal',
            'ujian',
            'partUjian',
            'daftarSoal',
            'sesi',
            'sertifikat',
        );
    }

    /**
     * @param  array<string, mixed>  $skenario
     */
    private function perbaruiKunciSoal(array $skenario, string $kunciBaru): void
    {
        $soal = $skenario['daftarSoal']->first();

        $this->put(route('pustaka-soal.perbarui', $soal->id), [
            'bank_soal_id' => $skenario['bankSoal']->id,
            'section_id' => $skenario['section']->id,
            'part_soal_id' => $skenario['partSoal']->id,
            'materi_soal_id' => $soal->materi_soal_id,
            'teks_soal' => $soal->teks_soal,
            'pilihan_a' => $soal->pilihan_a,
            'pilihan_b' => $soal->pilihan_b,
            'pilihan_c' => $soal->pilihan_c,
            'pilihan_d' => $soal->pilihan_d,
            'kunci_jawaban' => $kunciBaru,
        ])->assertSessionHasNoErrors();
    }

    public function test_koreksi_kunci_menghitung_ulang_skor_dan_menerbitkan_sertifikat_otomatis(): void
    {
        $skenario = $this->buatSesiTersubmit(['B', 'A']);
        $sesi = $skenario['sesi'];

        $this->assertFalse($sesi->lulus);
        $this->assertNull(Sertifikat::where('sesi_ujian_id', $sesi->id)->first());

        $this->masukSebagai('superadmin');
        $this->perbaruiKunciSoal($skenario, 'B');

        $sesi->refresh();

        $this->assertSame('100.0', $sesi->skor_total);
        $this->assertTrue($sesi->lulus);
        $this->assertSame('A2', $sesi->tingkat_cefr);
        $this->assertDatabaseHas('jawaban', [
            'sesi_ujian_id' => $sesi->id,
            'soal_id' => $skenario['daftarSoal'][0]->id,
            'benar' => true,
        ]);
        $this->assertDatabaseHas('hasil_penilaian', [
            'sesi_ujian_id' => $sesi->id,
            'section_id' => $skenario['section']->id,
            'jumlah_benar' => 2,
            'skor_skala' => 100,
        ]);
        $this->assertDatabaseHas('sertifikat', [
            'sesi_ujian_id' => $sesi->id,
            'status' => 'aktif',
        ]);
    }

    public function test_koreksi_kunci_menurunkan_skor_dan_mencabut_sertifikat_otomatis(): void
    {
        $skenario = $this->buatSesiTersubmit(['A', 'A'], true);
        $sesi = $skenario['sesi'];
        $sertifikat = $skenario['sertifikat'];

        $this->assertTrue($sesi->lulus);
        $this->assertSame('aktif', $sertifikat->status->value);

        $this->masukSebagai('superadmin');
        $this->perbaruiKunciSoal($skenario, 'B');

        $sesi->refresh();
        $sertifikat->refresh();

        $this->assertSame('55.0', $sesi->skor_total);
        $this->assertFalse($sesi->lulus);
        $this->assertSame('A1', $sesi->tingkat_cefr);
        $this->assertSame('dicabut', $sertifikat->status->value);
        $this->assertStringContainsString('koreksi kunci jawaban', strtolower((string) $sertifikat->alasan_pencabutan));
        $this->assertDatabaseHas('jawaban', [
            'sesi_ujian_id' => $sesi->id,
            'soal_id' => $skenario['daftarSoal'][0]->id,
            'benar' => false,
        ]);
        $this->assertDatabaseHas('hasil_penilaian', [
            'sesi_ujian_id' => $sesi->id,
            'section_id' => $skenario['section']->id,
            'jumlah_benar' => 1,
            'skor_skala' => 55,
        ]);
    }
}
