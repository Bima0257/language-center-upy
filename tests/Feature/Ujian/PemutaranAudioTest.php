<?php

namespace Tests\Feature\Ujian;

use App\Enums\JenisMedia;
use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\MateriSoal;
use App\Models\MediaMateriSoal;
use App\Models\PartUjian;
use App\Models\PemutaranAudioSesi;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemutaranAudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@ept.test')->value('id'))
            ->where('status', StatusSesi::IN_PROGRESS->value)
            ->delete();
    }

    public function test_halaman_kerja_mengirim_daftar_audio_terputar_kosong_dan_soal_audio(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame([], $page['props']['audioTerputar']);
        $this->assertSame('audio', $page['props']['soalBank'][0]['materi']);
        $this->assertSame($data['materiA']->id, $page['props']['soalBank'][0]['materi_soal']['id']);
    }

    public function test_pemutaran_pertama_audio_diterima_dan_dicatat(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiA']->id.'/putar')
            ->assertOk()
            ->assertJsonPath('boleh_diputar', true)
            ->assertJsonPath('sudah_diputar', false);

        $this->assertDatabaseHas('pemutaran_audio_sesi', [
            'sesi_ujian_id' => $sesi->id,
            'materi_soal_id' => $data['materiA']->id,
        ]);
        $this->assertDatabaseCount('pemutaran_audio_sesi', 1);

        $page = $this->get('/ujian/sesi/'.$sesi->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertContains($data['materiA']->id, $page['props']['audioTerputar']);
    }

    public function test_audio_yang_sama_tidak_dapat_diputar_kedua_kali(): void
    {
        [$sesi, $data] = $this->mulaiSesi();
        $url = '/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiA']->id.'/putar';

        $this->postJson($url)->assertOk();

        $this->postJson($url)
            ->assertStatus(409)
            ->assertJsonPath('boleh_diputar', false)
            ->assertJsonPath('sudah_diputar', true);

        $this->assertSame(
            1,
            PemutaranAudioSesi::query()
                ->where('sesi_ujian_id', $sesi->id)
                ->where('materi_soal_id', $data['materiA']->id)
                ->count(),
        );
    }

    public function test_audio_berbeda_dapat_diputar_pada_sesi_yang_sama(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiA']->id.'/putar')
            ->assertOk();
        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiB']->id.'/putar')
            ->assertOk();

        $this->assertDatabaseCount('pemutaran_audio_sesi', 2);
    }

    public function test_materi_audio_di_luar_section_aktif_ditolak(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiLuar']->id.'/putar')
            ->assertStatus(422)
            ->assertJsonValidationErrors('materi_soal_id');

        $this->assertDatabaseMissing('pemutaran_audio_sesi', [
            'sesi_ujian_id' => $sesi->id,
            'materi_soal_id' => $data['materiLuar']->id,
        ]);
    }

    public function test_pengguna_lain_tidak_dapat_memutar_audio_sesi_peserta(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiA']->id.'/putar')
            ->assertForbidden();

        $this->assertDatabaseCount('pemutaran_audio_sesi', 0);
    }

    public function test_sesi_tidak_aktif_menolak_pemutaran_audio(): void
    {
        [$sesi, $data] = $this->mulaiSesi();

        $sesi->update(['status' => StatusSesi::SUBMITTED]);

        $this->postJson('/ujian/sesi/'.$sesi->id.'/audio/'.$data['materiA']->id.'/putar')
            ->assertStatus(409)
            ->assertJsonPath('sesi_aktif', false);

        $this->assertDatabaseCount('pemutaran_audio_sesi', 0);
    }

    /**
     * @return array{0: SesiUjian, 1: array{ujian: Ujian, part1: PartUjian, part2: PartUjian, soalA: Soal, soalB: Soal, materiA: MateriSoal, materiB: MateriSoal, materiLuar: MateriSoal}}
     */
    private function mulaiSesi(): array
    {
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $data = $this->buatUjianUji();

        $this->post('/ujian/tryout/'.$data['ujian']->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $data['ujian']->id)
            ->where('pengguna_id', $pengguna->id)
            ->latest('created_at')
            ->firstOrFail();

        return [$sesi, $data];
    }

    /**
     * @return array{ujian: Ujian, part1: PartUjian, part2: PartUjian, soalA: Soal, soalB: Soal, materiA: MateriSoal, materiB: MateriSoal, materiLuar: MateriSoal}
     */
    private function buatUjianUji(): array
    {
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();
        $listening = Section::where('program_tes_id', $programTes->id)->where('nama', 'Listening')->firstOrFail();
        $reading = Section::where('program_tes_id', $programTes->id)->where('nama', 'Reading')->firstOrFail();

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Audio '.uniqid(),
            'mode' => ModeUjian::TRYOUT->value,
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $part1 = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $listening->id,
            'judul' => 'Listening Audio',
            'urutan' => 1,
            'jumlah_soal' => 2,
        ]);

        $part2 = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $reading->id,
            'judul' => 'Reading',
            'urutan' => 2,
            'jumlah_soal' => 1,
        ]);

        $materiA = $this->buatMateriAudio($bankSoal, 'Audio Pertama');
        $materiB = $this->buatMateriAudio($bankSoal, 'Audio Kedua');
        $materiLuar = $this->buatMateriAudio($bankSoal, 'Audio Luar Section');

        $soalA = $this->buatSoal($bankSoal, $listening, $materiA, 'Soal Audio Pertama', 1);
        $soalB = $this->buatSoal($bankSoal, $listening, $materiB, 'Soal Audio Kedua', 2);
        $soalReading = $this->buatSoal($bankSoal, $reading, null, 'Soal Reading', 1);

        $part1->soalPartUjian()->create(['soal_id' => $soalA->id, 'urutan' => 1]);
        $part1->soalPartUjian()->create(['soal_id' => $soalB->id, 'urutan' => 2]);
        $part2->soalPartUjian()->create(['soal_id' => $soalReading->id, 'urutan' => 1]);

        return [
            'ujian' => $ujian,
            'part1' => $part1,
            'part2' => $part2,
            'soalA' => $soalA,
            'soalB' => $soalB,
            'materiA' => $materiA,
            'materiB' => $materiB,
            'materiLuar' => $materiLuar,
        ];
    }

    private function buatMateriAudio(BankSoal $bankSoal, string $judul): MateriSoal
    {
        $materi = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => $judul,
        ]);

        MediaMateriSoal::create([
            'materi_soal_id' => $materi->id,
            'jenis_media' => JenisMedia::AUDIO,
            'lokasi_berkas' => 'audio/'.$materi->id.'.mp3',
            'nama_asli' => 'audio.mp3',
            'tipe_mime' => 'audio/mpeg',
            'urutan' => 1,
        ]);

        return $materi;
    }

    private function buatSoal(
        BankSoal $bankSoal,
        Section $section,
        ?MateriSoal $materi,
        string $teks,
        int $urutan,
    ): Soal {
        return Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'materi_soal_id' => $materi?->id,
            'section_id' => $section->id,
            'teks_soal' => $teks,
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => $urutan,
        ]);
    }
}
