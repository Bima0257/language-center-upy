<?php

namespace Tests\Feature\Ujian;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSertifikat;
use App\Enums\StatusSesi;
use App\Enums\TipeNotifikasi;
use App\Models\HasilPenilaian;
use App\Models\Jawaban;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\Sertifikat;
use App\Models\SesiPartUjian;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Database\Seeders\UjianResmiDesemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UjianResmiDesemberSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_seeder_membuat_simulasi_ujian_desember_lengkap(): void
    {
        $this->seed(UjianResmiDesemberSeeder::class);

        $ujian = Ujian::where('judul', 'Ujian Resmi EPT Desember 2026')->firstOrFail();

        $this->assertSame(ModeUjian::OFFICIAL, $ujian->mode);
        $this->assertSame(LingkupUjian::PRODI, $ujian->lingkup);
        $this->assertTrue($ujian->programStudi()->where('kode', 'PBI')->exists());

        $periode = PeriodeUjian::where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame('2026-12-07', $periode->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-11', $periode->tanggal_selesai->toDateString());

        $pendaftaranPeriode = PeriodePendaftaranUjian::where('periode_ujian_id', $periode->id)->firstOrFail();
        $this->assertSame('2026-12-07', $pendaftaranPeriode->tanggal_dibuka->toDateString());
        $this->assertSame('2026-12-09', $pendaftaranPeriode->tanggal_ditutup->toDateString());

        $slot = SlotUjian::where('periode_ujian_id', $periode->id)->firstOrFail();
        $this->assertSame('2026-12-10', $slot->tanggal->toDateString());
        $this->assertSame('08:00:00', $slot->waktu_mulai);
        $this->assertSame('10:00:00', $slot->waktu_selesai);

        $pendaftaran = PendaftaranUjian::where('slot_ujian_id', $slot->id)->get();
        $this->assertCount(30, $pendaftaran);
        $this->assertTrue($pendaftaran->every(
            fn (PendaftaranUjian $item): bool => $item->status === StatusPendaftaranUjian::APPROVED,
        ));
        $this->assertTrue($pendaftaran->every(
            fn (PendaftaranUjian $item): bool => $item->created_at->between(
                Carbon::parse('2026-12-07 00:00:00'),
                Carbon::parse('2026-12-11 23:59:59'),
            ),
        ));
        $this->assertTrue($pendaftaran->every(
            fn (PendaftaranUjian $item): bool => $item->diproses_pada !== null
                && $item->diproses_pada->greaterThan($item->created_at),
        ));

        $sesi = SesiUjian::where('slot_ujian_id', $slot->id)->get();
        $this->assertCount(30, $sesi);
        $this->assertTrue($sesi->every(
            fn (SesiUjian $item): bool => $item->status === StatusSesi::SUBMITTED
                && $item->lulus === true,
        ));
        $this->assertTrue($sesi->every(
            fn (SesiUjian $item): bool => $item->dimulai_pada?->toDateString() === '2026-12-10'
                && $item->diserahkan_pada?->toDateString() === '2026-12-10',
        ));

        $skor = $sesi->pluck('skor_total')->map(fn (mixed $nilai): float => (float) $nilai);
        $this->assertCount(30, $skor->unique());
        $this->assertTrue($skor->every(
            fn (float $nilai): bool => $nilai >= 300.0 && $nilai <= 400.0,
        ));

        $this->assertSame(60, HasilPenilaian::count());
        $this->assertSame(60, SesiPartUjian::count());
        $this->assertSame(3000, Jawaban::count());

        $sesi->each(function (SesiUjian $item): void {
            $this->assertSame(2, $item->hasilPenilaian()->count());
            $this->assertSame(2, $item->sesiPartUjian()->count());
            $this->assertSame(100, $item->jawaban()->count());
        });

        $partListening = PartUjian::where('ujian_id', $ujian->id)->where('urutan', 1)->firstOrFail();
        $sesiPertama = $sesi->sortBy(fn (SesiUjian $item): float => (float) $item->skor_total)->first();
        $hasilListening = HasilPenilaian::where('sesi_ujian_id', $sesiPertama->id)
            ->where('section_id', $partListening->section_id)
            ->firstOrFail();
        $jumlahBenarListening = Jawaban::where('sesi_ujian_id', $sesiPertama->id)
            ->whereHas('soal', fn ($query) => $query->where('section_id', $partListening->section_id))
            ->where('benar', true)
            ->count();

        $this->assertSame($hasilListening->jumlah_benar, $jumlahBenarListening);

        $sertifikat = Sertifikat::all();
        $this->assertCount(30, $sertifikat);
        $this->assertCount(30, $sertifikat->pluck('nomor_sertifikat')->unique());
        $this->assertTrue($sertifikat->every(
            fn (Sertifikat $item): bool => $item->status === StatusSertifikat::AKTIF,
        ));
        $this->assertTrue($sertifikat->every(
            fn (Sertifikat $item): bool => $item->diterbitkan_pada->toDateString() === '2026-12-10',
        ));
        $this->assertTrue($sertifikat->every(
            fn (Sertifikat $item): bool => $item->berlaku_hingga->toDateString() === '2027-12-10',
        ));

        $this->assertSame(30, DB::table('notifikasi')
            ->where('tipe', TipeNotifikasi::SERTIFIKAT_TERBIT->value)
            ->count());
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_membuat_duplikat(): void
    {
        $this->seed(UjianResmiDesemberSeeder::class);
        $this->seed(UjianResmiDesemberSeeder::class);

        $this->assertSame(30, PendaftaranUjian::count());
        $this->assertSame(30, SesiUjian::count());
        $this->assertSame(60, HasilPenilaian::count());
        $this->assertSame(60, SesiPartUjian::count());
        $this->assertSame(3000, Jawaban::count());
        $this->assertSame(30, Sertifikat::count());
        $this->assertSame(30, DB::table('notifikasi')
            ->where('tipe', TipeNotifikasi::SERTIFIKAT_TERBIT->value)
            ->count());
    }
}
