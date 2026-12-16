<?php

namespace Tests\Feature\NilaiOffline;

use App\Models\HasilPenilaian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Role;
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

class NilaiOfflineMassalTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private ProgramTes $ept;

    private SlotUjian $slot;

    private PendaftaranUjian $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->seed(UjianOfflineDesemberSeeder::class);

        $this->admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();
        $this->ept = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $ujian = Ujian::where('judul', 'Ujian Resmi Offline EPT Desember 2026')->firstOrFail();
        $this->slot = SlotUjian::whereHas(
            'periodeUjian',
            fn ($query) => $query->where('ujian_id', $ujian->id),
        )->firstOrFail();

        $this->pendaftaran = PendaftaranUjian::where('slot_ujian_id', $this->slot->id)->firstOrFail();
    }

    /**
     * @return array<string, float>
     */
    private function nilaiPerSection(float $listening, float $reading): array
    {
        $snapshot = app(LayananAturanPenilaian::class)->snapshotProgram($this->ept->id);

        return collect($snapshot['aturan'])
            ->mapWithKeys(function (array $aturan) use ($listening, $reading): array {
                $nama = strtolower((string) ($aturan['nama_section'] ?? ''));

                return [
                    (string) $aturan['section_id'] => str_contains($nama, 'listen') ? $listening : $reading,
                ];
            })
            ->all();
    }

    public function test_halaman_massal_menampilkan_peserta_yang_bisa_dinilai(): void
    {
        $page = $this->actingAs($this->admin)
            ->get(route('admin.nilai-offline.massal', [
                'program_tes_id' => $this->ept->id,
            ]))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/NilaiOffline/Massal', $page['component']);
        $this->assertSame($this->ept->id, $page['props']['programTesTerpilih']['id']);
        $this->assertCount(2, $page['props']['sections']);
        $this->assertCount(30, $page['props']['peserta']);
        $this->assertFalse($page['props']['terpotong']);

        foreach ($page['props']['peserta'] as $baris) {
            $this->assertNull($baris['sesi']);
            $this->assertTrue($baris['bisa_dinilai']);
            $this->assertCount(2, $baris['sections']);
        }
    }

    public function test_admin_dapat_menyimpan_nilai_massal_beberapa_peserta(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        try {
            $peserta = PendaftaranUjian::where('slot_ujian_id', $this->slot->id)
                ->orderBy('created_at')
                ->limit(3)
                ->get()
                ->values();

            $response = $this->actingAs($this->admin)
                ->post(route('admin.nilai-offline.simpan-massal'), [
                    'program_tes_id' => $this->ept->id,
                    'nilai' => [
                        $peserta[0]->id => $this->nilaiPerSection(160, 150),
                        $peserta[1]->id => $this->nilaiPerSection(120, 110),
                        $peserta[2]->id => $this->nilaiPerSection(170, 160),
                    ],
                ]);

            $response->assertRedirect(route('admin.nilai-offline.daftar', [
                'program_tes_id' => $this->ept->id,
            ]));
            $response->assertSessionHas(
                'success',
                'Nilai massal berhasil disimpan untuk 3 peserta: 2 lulus, 1 tidak lulus.',
            );

            $this->assertSame(3, SesiUjian::where('slot_ujian_id', $this->slot->id)->count());
            $this->assertSame(6, HasilPenilaian::count());
            $this->assertSame(2, Sertifikat::count());

            $sesiLulus = SesiUjian::where('slot_ujian_id', $this->slot->id)
                ->where('pengguna_id', $peserta[0]->pengguna_id)
                ->firstOrFail();
            $sesiTidakLulus = SesiUjian::where('slot_ujian_id', $this->slot->id)
                ->where('pengguna_id', $peserta[1]->pengguna_id)
                ->firstOrFail();

            $this->assertSame(310.0, (float) $sesiLulus->skor_total);
            $this->assertTrue($sesiLulus->lulus);
            $this->assertDatabaseHas('sertifikat', ['sesi_ujian_id' => $sesiLulus->id]);

            $this->assertSame(230.0, (float) $sesiTidakLulus->skor_total);
            $this->assertFalse($sesiTidakLulus->lulus);
            $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesiTidakLulus->id]);

            $this->assertSame(
                27,
                PendaftaranUjian::where('slot_ujian_id', $this->slot->id)
                    ->whereNotIn('pengguna_id', $peserta->pluck('pengguna_id'))
                    ->whereDoesntHave('pengguna.sesiUjian', fn ($query) => $query->where('slot_ujian_id', $this->slot->id))
                    ->count(),
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_nilai_lama_terisi_dan_peserta_dengan_sertifikat_aktif_dikecualikan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        try {
            $this->actingAs($this->admin)
                ->post(route('admin.nilai-offline.simpan-massal'), [
                    'program_tes_id' => $this->ept->id,
                    'nilai' => [$this->pendaftaran->id => $this->nilaiPerSection(120, 110)],
                ])
                ->assertRedirect();

            $page = $this->actingAs($this->admin)
                ->get(route('admin.nilai-offline.massal', ['program_tes_id' => $this->ept->id]))
                ->assertOk()
                ->inertiaPage();

            $this->assertCount(30, $page['props']['peserta']);

            $baris = collect($page['props']['peserta'])->firstWhere('id', $this->pendaftaran->id);
            $this->assertNotNull($baris['sesi']);

            $sectionListening = collect($baris['sections'])->firstWhere('nama', 'Listening');
            $sectionReading = collect($baris['sections'])->firstWhere('nama', 'Reading');

            $this->assertSame(120.0, (float) $sectionListening['nilai']);
            $this->assertSame(110.0, (float) $sectionReading['nilai']);

            $this->actingAs($this->admin)
                ->post(route('admin.nilai-offline.simpan-massal'), [
                    'program_tes_id' => $this->ept->id,
                    'nilai' => [$this->pendaftaran->id => $this->nilaiPerSection(160, 150)],
                ])
                ->assertRedirect();

            $page = $this->actingAs($this->admin)
                ->get(route('admin.nilai-offline.massal', ['program_tes_id' => $this->ept->id]))
                ->assertOk()
                ->inertiaPage();

            $this->assertCount(29, $page['props']['peserta']);
            $this->assertNull(collect($page['props']['peserta'])->firstWhere('id', $this->pendaftaran->id));
        } finally {
            $this->travelBack();
        }
    }

    public function test_simpan_massal_bersifat_atomic_jika_ada_peserta_tidak_eligible(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));

        try {
            $pending = PendaftaranUjian::create([
                'slot_ujian_id' => $this->slot->id,
                'pengguna_id' => Pengguna::factory()->create()->id,
                'status' => 'pending',
            ]);

            $response = $this->actingAs($this->admin)
                ->from(route('admin.nilai-offline.massal', ['program_tes_id' => $this->ept->id]))
                ->post(route('admin.nilai-offline.simpan-massal'), [
                    'program_tes_id' => $this->ept->id,
                    'nilai' => [
                        $this->pendaftaran->id => $this->nilaiPerSection(160, 150),
                        $pending->id => $this->nilaiPerSection(160, 150),
                    ],
                ]);

            $response->assertRedirect(route('admin.nilai-offline.massal', ['program_tes_id' => $this->ept->id]));
            $response->assertSessionHas('error');

            $this->assertSame(0, SesiUjian::where('slot_ujian_id', $this->slot->id)->count());
            $this->assertSame(0, HasilPenilaian::count());
            $this->assertSame(0, Sertifikat::count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_validasi_nilai_massal_menolak_data_kosong_dan_di_luar_rentang(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.nilai-offline.simpan-massal'), [
                'program_tes_id' => $this->ept->id,
                'nilai' => [],
            ])
            ->assertSessionHasErrors('nilai');

        $this->actingAs($this->admin)
            ->post(route('admin.nilai-offline.simpan-massal'), [
                'program_tes_id' => $this->ept->id,
                'nilai' => [$this->pendaftaran->id => $this->nilaiPerSection(160, 250)],
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertSame(0, SesiUjian::where('slot_ujian_id', $this->slot->id)->count());
    }

    public function test_role_tanpa_izin_massal_ditolak(): void
    {
        $role = Role::create(['name' => 'nilai-offline-satuan', 'guard_name' => 'web']);
        $role->syncPermissions([
            'admin.nilai-offline.daftar',
            'admin.nilai-offline.simpan',
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);

        $this->actingAs($pengguna)
            ->get(route('admin.nilai-offline.massal', ['program_tes_id' => $this->ept->id]))
            ->assertForbidden();

        $this->actingAs($pengguna)
            ->post(route('admin.nilai-offline.simpan-massal'), [
                'program_tes_id' => $this->ept->id,
                'nilai' => [$this->pendaftaran->id => $this->nilaiPerSection(160, 150)],
            ])
            ->assertForbidden();
    }
}
