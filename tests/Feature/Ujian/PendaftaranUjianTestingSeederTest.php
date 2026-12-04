<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusPendaftaranUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\Ujian;
use Database\Seeders\PendaftaranUjianTestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendaftaranUjianTestingSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(PendaftaranUjianTestingSeeder::class);
    }

    public function test_bukti_pembayaran_disimpan_di_disk_privat_dengan_format_gambar_yang_didukung(): void
    {
        $pendaftaran = PendaftaranUjian::whereNotNull('lokasi_bukti_pembayaran')->firstOrFail();

        Storage::disk('local')->assertExists($pendaftaran->lokasi_bukti_pembayaran);

        $this->assertSame('image/png', $pendaftaran->tipe_mime_bukti_pembayaran);
        $this->assertStringStartsWith('payments/', $pendaftaran->lokasi_bukti_pembayaran);
        $this->assertGreaterThan(0, $pendaftaran->ukuran_bukti_pembayaran);
        $this->assertSame(
            Storage::disk('local')->size($pendaftaran->lokasi_bukti_pembayaran),
            $pendaftaran->ukuran_bukti_pembayaran,
        );
    }

    public function test_distribusi_status_mencakup_pendaftaran_hangus(): void
    {
        $ujian = Ujian::where('judul', 'Ujian Bulk Approval Testing')->firstOrFail();

        $jumlah = PendaftaranUjian::query()
            ->whereHas('slotUjian.periodeUjian', fn ($query) => $query->where('ujian_id', $ujian->id))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $this->assertSame(18, (int) ($jumlah[StatusPendaftaranUjian::PENDING->value] ?? 0));
        $this->assertSame(4, (int) ($jumlah[StatusPendaftaranUjian::APPROVED->value] ?? 0));
        $this->assertSame(2, (int) ($jumlah[StatusPendaftaranUjian::REJECTED->value] ?? 0));
        $this->assertSame(2, (int) ($jumlah[StatusPendaftaranUjian::CANCELLED->value] ?? 0));
        $this->assertSame(1, (int) ($jumlah[StatusPendaftaranUjian::EXPIRED->value] ?? 0));

        $hangus = PendaftaranUjian::where('status', StatusPendaftaranUjian::EXPIRED)->firstOrFail();

        $this->assertTrue($hangus->slotUjian->tanggal->lt(now()->startOfDay()));
        $this->assertNull($hangus->diproses_oleh_id);
        $this->assertNotNull($hangus->diproses_pada);
    }

    public function test_identitas_hanya_terkunci_untuk_pendaftaran_disetujui_atau_hangus(): void
    {
        $disetujui = PendaftaranUjian::where('status', StatusPendaftaranUjian::APPROVED)->firstOrFail();
        $hangus = PendaftaranUjian::where('status', StatusPendaftaranUjian::EXPIRED)->firstOrFail();
        $pending = PendaftaranUjian::where('status', StatusPendaftaranUjian::PENDING)->firstOrFail();

        $this->assertNotNull($disetujui->pengguna->profilPeserta->identitas_terkunci_pada);
        $this->assertNotNull($hangus->pengguna->profilPeserta->identitas_terkunci_pada);
        $this->assertNull($pending->pengguna->profilPeserta->identitas_terkunci_pada);
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_membuat_duplikat(): void
    {
        $jumlahPendaftaran = PendaftaranUjian::count();
        $jumlahPengguna = Pengguna::count();

        $this->seed(PendaftaranUjianTestingSeeder::class);

        $this->assertSame($jumlahPendaftaran, PendaftaranUjian::count());
        $this->assertSame($jumlahPengguna, Pengguna::count());
    }
}
