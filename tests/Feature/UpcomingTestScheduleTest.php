<?php

namespace Tests\Feature;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpcomingTestScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $slotOverride
     * @param  array<string, mixed>  $periodeOverride
     * @param  array<string, mixed>  $pendaftaranOverride
     * @param  array<string, mixed>  $programOverride
     * @param  array<string, mixed>  $ujianOverride
     */
    private function buatJadwal(
        array $slotOverride = [],
        array $periodeOverride = [],
        array $pendaftaranOverride = [],
        array $programOverride = [],
        array $ujianOverride = [],
    ): SlotUjian {
        $programTes = ProgramTes::create([
            'kode' => 'PT-'.Str::upper(Str::random(6)),
            'nama' => 'Program Tes '.Str::upper(Str::random(4)),
            'batas_pelanggaran' => 3,
            'aktif' => true,
            ...$programOverride,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian '.$programTes->nama,
            'mode' => ModeUjian::OFFICIAL->value,
            'lingkup' => LingkupUjian::UMUM->value,
            'durasi_menit' => 120,
            'aktif' => true,
            ...$ujianOverride,
        ]);

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Gelombang '.$programTes->kode,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'aktif' => true,
            ...$periodeOverride,
        ]);

        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran '.$programTes->kode,
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => '00:00:00',
            'tanggal_ditutup' => now()->addWeek()->toDateString(),
            'jam_ditutup' => '23:59:59',
            'aktif' => true,
            ...$pendaftaranOverride,
        ]);

        return SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
            ...$slotOverride,
        ]);
    }

    private function daftarkan(SlotUjian $slot, StatusPendaftaranUjian $status): void
    {
        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => Pengguna::factory()->create()->id,
            'status' => $status,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function jadwalLanding(): array
    {
        return $this->get('/')->assertOk()->inertiaPage()['props']['jadwalTes'];
    }

    public function test_landing_menampilkan_jadwal_resmi_mendatang_lengkap(): void
    {
        $slot = $this->buatJadwal(
            periodeOverride: ['judul' => 'Gelombang Desember'],
            programOverride: [
                'kode' => 'EPT',
                'nama' => 'English Proficiency Test',
            ],
            ujianOverride: ['judul' => 'Ujian Resmi EPT'],
        );

        $jadwal = collect($this->jadwalLanding());

        $this->assertCount(1, $jadwal);

        $item = $jadwal->first();

        $this->assertSame($slot->id, $item['id']);
        $this->assertSame('2026-12-07', $item['tanggal']);
        $this->assertSame('7 Desember 2026', $item['tanggal_label']);
        $this->assertSame('Senin', $item['hari_label']);
        $this->assertSame('08.00–10.00 WIB', $item['waktu_label']);
        $this->assertSame('EPT', $item['program_kode']);
        $this->assertSame('English Proficiency Test', $item['program_nama']);
        $this->assertSame('Gelombang Desember', $item['periode_judul']);
        $this->assertSame(30, $item['kapasitas']);
        $this->assertSame(30, $item['kuota_tersedia']);
        $this->assertSame('tersedia', $item['kuota_status']);
        $this->assertSame('30 kuota tersedia', $item['label_kuota']);
        $this->assertSame('open', $item['status_pendaftaran']);
        $this->assertSame('Daftar Sekarang', $item['label_tombol']);
        $this->assertTrue($item['bisa_daftar']);
    }

    public function test_landing_menampilkan_kuota_penuh(): void
    {
        $slot = $this->buatJadwal(slotOverride: ['kapasitas_peserta' => 2]);

        $this->daftarkan($slot, StatusPendaftaranUjian::PENDING);
        $this->daftarkan($slot, StatusPendaftaranUjian::APPROVED);

        $item = collect($this->jadwalLanding())->firstWhere('id', $slot->id);

        $this->assertSame(0, $item['kuota_tersedia']);
        $this->assertSame('penuh', $item['kuota_status']);
        $this->assertSame('Kuota penuh', $item['label_kuota']);
        $this->assertSame('Kuota Penuh', $item['label_tombol']);
        $this->assertFalse($item['bisa_daftar']);
    }

    public function test_landing_menampilkan_kuota_hampir_penuh(): void
    {
        $slot = $this->buatJadwal(slotOverride: ['kapasitas_peserta' => 10]);

        foreach (range(1, 9) as $ignored) {
            $this->daftarkan($slot, StatusPendaftaranUjian::APPROVED);
        }

        $item = collect($this->jadwalLanding())->firstWhere('id', $slot->id);

        $this->assertSame(1, $item['kuota_tersedia']);
        $this->assertSame('hampir_penuh', $item['kuota_status']);
        $this->assertSame('1 kuota tersedia', $item['label_kuota']);
        $this->assertSame('Daftar Sekarang', $item['label_tombol']);
        $this->assertTrue($item['bisa_daftar']);
    }

    public function test_landing_menampilkan_state_pendaftaran_belum_dibuka_dan_ditutup(): void
    {
        $upcoming = $this->buatJadwal(pendaftaranOverride: [
            'tanggal_dibuka' => now()->addDay()->toDateString(),
            'jam_dibuka' => '00:00:00',
        ]);
        $closed = $this->buatJadwal(pendaftaranOverride: [
            'tanggal_ditutup' => now()->subDay()->toDateString(),
            'jam_ditutup' => '23:59:59',
        ]);

        $jadwal = collect($this->jadwalLanding());

        $upcomingItem = $jadwal->firstWhere('id', $upcoming->id);
        $closedItem = $jadwal->firstWhere('id', $closed->id);

        $this->assertSame('upcoming', $upcomingItem['status_pendaftaran']);
        $this->assertSame('Belum Dibuka', $upcomingItem['label_tombol']);
        $this->assertFalse($upcomingItem['bisa_daftar']);

        $this->assertSame('closed', $closedItem['status_pendaftaran']);
        $this->assertSame('Pendaftaran Ditutup', $closedItem['label_tombol']);
        $this->assertFalse($closedItem['bisa_daftar']);
    }

    public function test_landing_menyaring_jadwal_yang_tidak_memenuhi_ketentuan_publik(): void
    {
        $valid = $this->buatJadwal();

        $tryout = $this->buatJadwal(ujianOverride: [
            'mode' => ModeUjian::TRYOUT->value,
        ]);
        $prodi = $this->buatJadwal(ujianOverride: [
            'lingkup' => LingkupUjian::PRODI->value,
        ]);
        $sudahMulai = $this->buatJadwal(slotOverride: [
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
        ]);
        $ujianNonaktif = $this->buatJadwal(ujianOverride: ['aktif' => false]);
        $periodeNonaktif = $this->buatJadwal(periodeOverride: ['aktif' => false]);
        $slotNonaktif = $this->buatJadwal(slotOverride: ['aktif' => false]);
        $programNonaktif = $this->buatJadwal(programOverride: ['aktif' => false]);
        $pendaftaranNonaktif = $this->buatJadwal(pendaftaranOverride: ['aktif' => false]);

        $ids = collect($this->jadwalLanding())->pluck('id');

        $this->assertTrue($ids->contains($valid->id));

        foreach ([
            $tryout,
            $prodi,
            $sudahMulai,
            $ujianNonaktif,
            $periodeNonaktif,
            $slotNonaktif,
            $programNonaktif,
            $pendaftaranNonaktif,
        ] as $tidakTampil) {
            $this->assertFalse($ids->contains($tidakTampil->id));
        }
    }

    public function test_landing_mengurutkan_jadwal_terdekat_dan_membatasi_lima(): void
    {
        $idPerHari = [];

        foreach (range(1, 6) as $hari) {
            $slot = $this->buatJadwal(slotOverride: [
                'tanggal' => now()->addDays($hari)->toDateString(),
            ]);
            $idPerHari[$hari] = $slot->id;
        }

        $jadwal = collect($this->jadwalLanding());

        $this->assertCount(5, $jadwal);
        $this->assertSame([
            $idPerHari[1],
            $idPerHari[2],
            $idPerHari[3],
            $idPerHari[4],
            $idPerHari[5],
        ], $jadwal->pluck('id')->all());
    }

    public function test_landing_mengembalikan_daftar_kosong_jika_tidak_ada_jadwal(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Welcome/index')
                ->where('jadwalTes', []));
    }
}
