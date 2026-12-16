<?php

namespace Tests\Feature\NilaiOffline;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Models\HasilPenilaian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Database\Seeders\UjianOfflineDesemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UjianOfflineDesemberSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_seeder_menyiapkan_peserta_ujian_offline_siap_dinilai(): void
    {
        $this->seed(UjianOfflineDesemberSeeder::class);

        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Resmi Offline EPT Desember 2026')->firstOrFail();

        $this->assertSame($ept->id, $ujian->program_tes_id);
        $this->assertSame(ModeUjian::OFFICIAL, $ujian->mode);
        $this->assertSame(PelaksanaanUjian::OFFLINE, $ujian->pelaksanaan);
        $this->assertSame(LingkupUjian::PRODI, $ujian->lingkup);
        $this->assertTrue($ujian->programStudi()->where('kode', 'PBI')->exists());

        $periode = PeriodeUjian::where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame('2026-12-07', $periode->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-11', $periode->tanggal_selesai->toDateString());

        $slot = SlotUjian::where('periode_ujian_id', $periode->id)->firstOrFail();
        $this->assertSame('2026-12-11', $slot->tanggal->toDateString());
        $this->assertSame('09:00:00', $slot->waktu_mulai);
        $this->assertSame('12:00:00', $slot->waktu_selesai);

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)->get();
        $this->assertCount(30, $pendaftaran);
        $this->assertTrue($pendaftaran->every(
            fn (PendaftaranUjian $item): bool => $item->status === StatusPendaftaranUjian::APPROVED
                && $item->diproses_oleh_id === $admin->id,
        ));
        $this->assertTrue($pendaftaran->every(
            fn (PendaftaranUjian $item): bool => $item->diproses_pada !== null
                && $item->diproses_pada->greaterThan($item->created_at),
        ));

        $this->assertSame(0, SesiUjian::where('slot_ujian_id', $slot->id)->count());
        $this->assertSame(0, HasilPenilaian::count());
        $this->assertSame(0, Sertifikat::count());

        $page = $this->actingAs($admin)
            ->get(route('admin.nilai-offline.daftar', [
                'program_tes_id' => $ept->id,
                'per_page' => 100,
            ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/NilaiOffline/index', $page['component']);
        $this->assertSame($ept->id, $page['props']['programTesTerpilih']['id']);
        $this->assertSame(30, $page['props']['pendaftaranUjian']['total']);

        $data = $page['props']['pendaftaranUjian']['data'];
        $this->assertCount(30, $data);

        foreach ($data as $baris) {
            $this->assertNull($baris['sesi']);
            $this->assertTrue($baris['bisa_dinilai']);
            $this->assertCount(2, $baris['sections']);
        }
    }

    public function test_admin_dapat_menginput_nilai_manual_dari_data_seeder(): void
    {
        $this->seed(UjianOfflineDesemberSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        try {
            $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
            $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();
            $ujian = Ujian::where('judul', 'Ujian Resmi Offline EPT Desember 2026')->firstOrFail();
            $slot = SlotUjian::whereHas(
                'periodeUjian',
                fn ($query) => $query->where('ujian_id', $ujian->id),
            )->firstOrFail();
            $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)->firstOrFail();

            $snapshot = app(LayananAturanPenilaian::class)->snapshotProgram($ept->id);
            $nilai = collect($snapshot['aturan'])->mapWithKeys(function (array $aturan): array {
                $nama = strtolower((string) ($aturan['nama_section'] ?? ''));

                return [
                    (string) $aturan['section_id'] => str_contains($nama, 'listen') ? 160 : 150,
                ];
            })->all();

            $this->actingAs($admin)
                ->post(route('admin.nilai-offline.simpan', $pendaftaran->id), [
                    'nilai' => $nilai,
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $sesi = SesiUjian::where('slot_ujian_id', $slot->id)
                ->where('pengguna_id', $pendaftaran->pengguna_id)
                ->firstOrFail();

            $this->assertSame(StatusSesi::SUBMITTED, $sesi->status);
            $this->assertTrue($sesi->lulus);
            $this->assertSame(310.0, (float) $sesi->skor_total);
            $this->assertDatabaseHas('sertifikat', [
                'sesi_ujian_id' => $sesi->id,
                'status' => StatusSertifikat::AKTIF->value,
            ]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_duplikat(): void
    {
        $this->seed(UjianOfflineDesemberSeeder::class);
        $this->seed(UjianOfflineDesemberSeeder::class);

        $ujian = Ujian::where('judul', 'Ujian Resmi Offline EPT Desember 2026')->firstOrFail();

        $this->assertSame(1, Ujian::where('judul', 'Ujian Resmi Offline EPT Desember 2026')->count());
        $this->assertSame(1, PeriodeUjian::where('ujian_id', $ujian->id)->count());
        $this->assertSame(1, SlotUjian::whereHas(
            'periodeUjian',
            fn ($query) => $query->where('ujian_id', $ujian->id),
        )->count());
        $this->assertSame(30, PendaftaranUjian::count());
        $this->assertSame(0, SesiUjian::count());
        $this->assertSame(0, HasilPenilaian::count());
        $this->assertSame(0, Sertifikat::count());
    }
}
