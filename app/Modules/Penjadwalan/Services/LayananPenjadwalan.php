<?php

namespace App\Modules\Penjadwalan\Services;

use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Exceptions\PesanPenggunaException;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\SlotUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LayananPenjadwalan
{
    public function __construct(
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private SlotUjianRepositoryInterface $slotRepo,
        private UjianRepositoryInterface $ujianRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataDaftar(array $filters = []): array
    {
        $programTesId = $filters['f_program_tes_id'] ?? $filters['program_tes_id'] ?? null;
        $ujianId = $filters['f_ujian_id'] ?? $filters['ujian_id'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 15);
        $tableFilters = [
            'search' => $filters['q'] ?? $filters['search'] ?? null,
            'aktif' => $filters['f_aktif'] ?? $filters['aktif'] ?? null,
            'sort' => $filters['sort'] ?? 'tanggal_mulai',
            'dir' => $filters['dir'] ?? 'desc',
        ];

        $programTes = $this->programTesRepo->semuaAktifBerurutan();
        $ujianAktif = $this->ujianRepo->semuaAktifDenganProgramTes()
            ->filter(fn (Ujian $ujian): bool => $ujian->mode === ModeUjian::OFFICIAL)
            ->values();
        $pelaksanaanTerpilih = PelaksanaanUjian::tryFrom(
            (string) ($filters['pelaksanaan'] ?? ''),
        ) ?? PelaksanaanUjian::ONLINE;
        $jumlahUjianPerProgramTes = $ujianAktif->groupBy('program_tes_id')->map->count();
        $jumlahPeriodePerProgramTes = $this->penjadwalanRepo->jumlahPeriodePerProgramTes();
        $ringkasanProgramTes = $programTes
            ->filter(fn (ProgramTes $jenis): bool => $jumlahUjianPerProgramTes->has($jenis->id))
            ->map(fn (ProgramTes $jenis): array => [
                'id' => $jenis->id,
                'kode' => $jenis->kode,
                'nama' => $jenis->nama,
                'jumlahUjian' => (int) $jumlahUjianPerProgramTes->get($jenis->id, 0),
                'jumlahPeriode' => (int) $jumlahPeriodePerProgramTes->get($jenis->id, 0),
            ])
            ->values()
            ->all();

        $programTesTerpilih = $programTes->first(
            fn (ProgramTes $jenis): bool => $jenis->id === $programTesId
                && $jumlahUjianPerProgramTes->has($jenis->id),
        );
        $ujianUntukProgramTes = $programTesTerpilih !== null
            ? $ujianAktif
                ->where('program_tes_id', $programTesTerpilih->id)
                ->where('pelaksanaan', $pelaksanaanTerpilih)
                ->values()
            : new Collection;
        $jumlahPeriodePerUjian = $programTesTerpilih !== null
            ? $this->penjadwalanRepo->jumlahPeriodePerUjian($programTesTerpilih->id)
            : collect();
        $ringkasanUjian = $ujianUntukProgramTes
            ->map(fn (Ujian $ujian): array => [
                'id' => $ujian->id,
                'programTesId' => $ujian->program_tes_id,
                'judul' => $ujian->judul,
                'mode' => $ujian->mode->value,
                'pelaksanaan' => $ujian->pelaksanaan->value,
                'jumlahPeriode' => (int) $jumlahPeriodePerUjian->get($ujian->id, 0),
            ])
            ->values()
            ->all();
        $ujianTerpilih = $ujianUntukProgramTes->firstWhere('id', $ujianId);

        return [
            'periodeUjian' => $ujianTerpilih !== null
                ? $this->penjadwalanRepo->paginateSemua($tableFilters, $perPage, $programTesTerpilih->id, $ujianTerpilih->id)
                : $this->penjadwalanRepo->paginatorKosong($perPage),
            'ringkasanProgramTes' => $ringkasanProgramTes,
            'ringkasanUjian' => $ringkasanUjian,
            'programTesTerpilih' => $programTesTerpilih,
            'programTesTerpilihId' => $programTesTerpilih?->id,
            'ujianTerpilih' => $ujianTerpilih,
            'ujianTerpilihId' => $ujianTerpilih?->id,
            'pelaksanaanTerpilih' => $pelaksanaanTerpilih->value,
        ];
    }

    public function dataDetail(PeriodeUjian $periode): array
    {
        return [
            'periodeUjian' => $this->penjadwalanRepo->findOrFail($periode->id),
            'slotUjian' => $this->slotRepo->temukanDenganPeriodeUjian($periode->id),
        ];
    }

    public function buat(array $data): PeriodeUjian
    {
        return DB::transaction(function () use ($data): PeriodeUjian {
            $ujian = $this->ujianRepo->temukanDenganProgramTes($data['ujian_id']);

            if ($ujian->mode !== ModeUjian::OFFICIAL) {
                throw new PesanPenggunaException('Penjadwalan hanya tersedia untuk ujian resmi.');
            }

            if (! $ujian->aktif) {
                throw new PesanPenggunaException('Ujian harus aktif sebelum dijadwalkan.');
            }

            if (! $ujian->adalahOffline() && ! $this->ujianRepo->memilikiSoal($ujian)) {
                throw new PesanPenggunaException('Ujian belum memiliki soal sehingga tidak dapat dijadwalkan.');
            }

            $akanAktif = array_key_exists('aktif', $data) ? (bool) $data['aktif'] : true;

            if ($akanAktif) {
                $this->pastikanTidakAdaTanggalTumpangTindih($data);
            }

            return $this->penjadwalanRepo->create($data);
        });
    }

    public function perbarui(PeriodeUjian $periode, array $data): PeriodeUjian
    {
        return DB::transaction(function () use ($periode, $data): PeriodeUjian {
            $tanggalBerubah = Carbon::parse($data['tanggal_mulai'])->toDateString() !== $periode->tanggal_mulai->toDateString()
                || Carbon::parse($data['tanggal_selesai'])->toDateString() !== $periode->tanggal_selesai->toDateString();
            $aktifMenjadiTrue = array_key_exists('aktif', $data)
                && (bool) $data['aktif']
                && ! (bool) $periode->aktif;
            $akanAktif = array_key_exists('aktif', $data)
                ? (bool) $data['aktif']
                : (bool) $periode->aktif;

            if ($tanggalBerubah && $this->penjadwalanRepo->memilikiSlot($periode)) {
                throw new PesanPenggunaException('Tanggal periode tidak dapat diubah karena sudah memiliki slot.');
            }

            if ($akanAktif && ($tanggalBerubah || $aktifMenjadiTrue)) {
                $this->pastikanTidakAdaTanggalTumpangTindih(
                    [...$data, 'ujian_id' => $periode->ujian_id],
                    $periode->id,
                );
            }

            if (array_key_exists('aktif', $data)
                && ! (bool) $data['aktif']
                && ($this->penjadwalanRepo->memilikiSlot($periode)
                    || $this->penjadwalanRepo->memilikiSesiUntukPeriodeUjian($periode->id))) {
                throw new PesanPenggunaException('Periode tidak dapat dinonaktifkan karena sudah memiliki slot atau sesi.');
            }

            return $this->penjadwalanRepo->update($periode, $data);
        });
    }

    public function hapus(PeriodeUjian $periode): void
    {
        if ($this->penjadwalanRepo->memilikiSlot($periode)) {
            throw new PesanPenggunaException('Periode tidak bisa dihapus karena sudah memiliki slot atau sesi.');
        }

        $this->penjadwalanRepo->delete($periode);
    }

    public function buatSlot(PeriodeUjian $periode, array $data): SlotUjian
    {
        return DB::transaction(function () use ($periode, $data): SlotUjian {
            $tanggal = Carbon::parse($data['tanggal']);
            $waktuSelesai = $this->tentukanWaktuSelesai(
                $periode,
                $tanggal,
                (string) $data['waktu_mulai'],
                $data['waktu_selesai'] ?? null,
            );
            $akanAktif = array_key_exists('aktif', $data) ? (bool) $data['aktif'] : true;

            $this->pastikanTanggalDalamPeriode($periode, $tanggal);

            if ($akanAktif) {
                $this->pastikanTidakAdaWaktuTumpangTindih(
                    $periode->id,
                    $tanggal,
                    (string) $data['waktu_mulai'],
                    $waktuSelesai,
                );
            }

            return $this->slotRepo->create([
                ...$data,
                'periode_ujian_id' => $periode->id,
                'waktu_selesai' => $waktuSelesai,
                'toleransi_keterlambatan_menit' => $data['toleransi_keterlambatan_menit'] ?? 15,
                'kapasitas_peserta' => $data['kapasitas_peserta'] ?? 30,
            ]);
        });
    }

    public function perbaruiSlot(SlotUjian $slotUjian, array $data): SlotUjian
    {
        return DB::transaction(function () use ($slotUjian, $data): SlotUjian {
            $tanggal = Carbon::parse($data['tanggal']);
            $periode = $slotUjian->periodeUjian;
            $data['toleransi_keterlambatan_menit'] = $data['toleransi_keterlambatan_menit']
                ?? $slotUjian->toleransi_keterlambatan_menit;
            $data['kapasitas_peserta'] = $data['kapasitas_peserta'] ?? $slotUjian->kapasitas_peserta;

            if ($this->slotRepo->memilikiSesi($slotUjian)) {
                throw new PesanPenggunaException('Slot tidak dapat diubah karena sudah memiliki sesi.');
            }

            $tanggalBerubah = $tanggal->toDateString() !== $slotUjian->tanggal->toDateString();
            $waktuMulaiBerubah = substr((string) $data['waktu_mulai'], 0, 5) !== substr((string) $slotUjian->waktu_mulai, 0, 5);
            $offline = $periode->ujian->adalahOffline();
            $hitungUlangWaktuSelesai = ! $offline && ($tanggalBerubah || $waktuMulaiBerubah);
            $waktuSelesai = $offline || $hitungUlangWaktuSelesai
                ? $this->tentukanWaktuSelesai(
                    $periode,
                    $tanggal,
                    (string) $data['waktu_mulai'],
                    $data['waktu_selesai'] ?? null,
                )
                : (string) $slotUjian->waktu_selesai;

            $waktuSelesaiBerubah = substr($waktuSelesai, 0, 5) !== substr((string) $slotUjian->waktu_selesai, 0, 5);
            $waktuManualBerubah = $offline
                ? ($waktuMulaiBerubah || $waktuSelesaiBerubah)
                : $waktuMulaiBerubah;
            $kapasitasBerubah = (int) $data['kapasitas_peserta'] !== (int) $slotUjian->kapasitas_peserta;
            $aktifBerubah = array_key_exists('aktif', $data) && (bool) $data['aktif'] !== (bool) $slotUjian->aktif;
            $akanAktif = array_key_exists('aktif', $data)
                ? (bool) $data['aktif']
                : (bool) $slotUjian->aktif;

            if ($this->slotRepo->memilikiPendaftaran($slotUjian)) {
                if ($tanggalBerubah || $waktuManualBerubah) {
                    throw new PesanPenggunaException('Tanggal dan waktu slot tidak dapat diubah karena sudah memiliki pendaftaran.');
                }

                $jumlahDisetujui = $this->slotRepo->hitungPendaftaranDisetujui($slotUjian);

                if ($kapasitasBerubah && (int) $data['kapasitas_peserta'] < $jumlahDisetujui) {
                    throw new PesanPenggunaException('Kapasitas slot tidak boleh lebih kecil dari jumlah peserta yang sudah disetujui.');
                }

                if ($aktifBerubah && ! (bool) $data['aktif']) {
                    throw new PesanPenggunaException('Slot tidak dapat dinonaktifkan karena sudah memiliki pendaftaran.');
                }
            }

            $this->pastikanTanggalDalamPeriode($periode, $tanggal);

            if ($akanAktif) {
                $this->pastikanTidakAdaWaktuTumpangTindih(
                    $slotUjian->periode_ujian_id,
                    $tanggal,
                    (string) $data['waktu_mulai'],
                    $waktuSelesai,
                    $slotUjian->id,
                );
            }

            return $this->slotRepo->update($slotUjian, [
                ...$data,
                'waktu_selesai' => $waktuSelesai,
            ]);
        });
    }

    public function hapusSlot(SlotUjian $slotUjian): void
    {
        if ($this->slotRepo->memilikiSesi($slotUjian) || $this->slotRepo->memilikiPendaftaran($slotUjian)) {
            throw new PesanPenggunaException('Slot tidak bisa dihapus karena sudah memiliki sesi atau pendaftaran.');
        }

        $this->slotRepo->delete($slotUjian);
    }

    private function tentukanWaktuSelesai(
        PeriodeUjian $periode,
        Carbon $tanggal,
        string $waktuMulai,
        ?string $waktuSelesaiManual = null,
    ): string {
        $ujian = $periode->ujian;

        if ($ujian->adalahOffline()) {
            $waktuSelesai = trim((string) $waktuSelesaiManual);

            if ($waktuSelesai === '') {
                throw new PesanPenggunaException('Jam selesai wajib diisi untuk ujian offline.');
            }

            $mulai = $tanggal->copy()->setTimeFromTimeString($waktuMulai);
            $selesai = $tanggal->copy()->setTimeFromTimeString($waktuSelesai);

            if ($selesai->lessThanOrEqualTo($mulai)) {
                throw new PesanPenggunaException('Jam selesai harus setelah jam mulai.');
            }

            return $waktuSelesai;
        }

        $durasiMenit = (int) $ujian->durasi_menit;

        if ($durasiMenit < 1) {
            throw new PesanPenggunaException('Durasi total ujian belum diatur sehingga jam selesai sesi tidak dapat dihitung.');
        }

        $mulai = $tanggal->copy()->setTimeFromTimeString($waktuMulai);
        $selesai = $mulai->copy()->addMinutes($durasiMenit);

        if ($selesai->toDateString() !== $mulai->toDateString()) {
            throw new PesanPenggunaException('Jam mulai dan durasi ujian melewati batas hari. Pilih jam mulai lebih awal.');
        }

        return $selesai->format('H:i:s');
    }

    private function pastikanTidakAdaTanggalTumpangTindih(array $data, ?string $kecualiId = null): void
    {
        if ($this->penjadwalanRepo->memilikiTanggalTumpangTindih(
            $data['ujian_id'],
            Carbon::parse($data['tanggal_mulai']),
            Carbon::parse($data['tanggal_selesai']),
            $kecualiId,
        )) {
            throw new PesanPenggunaException('Periode bertabrakan dengan periode lain pada ujian ini.');
        }
    }

    private function pastikanTanggalDalamPeriode(PeriodeUjian $periode, Carbon $tanggal): void
    {
        if ($tanggal->toDateString() < $periode->tanggal_mulai->toDateString()
            || $tanggal->toDateString() > $periode->tanggal_selesai->toDateString()) {
            throw new PesanPenggunaException('Tanggal sesi harus berada dalam rentang periode ujian.');
        }
    }

    private function pastikanTidakAdaWaktuTumpangTindih(string $periodeUjianId, Carbon $tanggal, string $waktuMulai, string $waktuSelesai, ?string $kecualiId = null): void
    {
        if ($this->slotRepo->memilikiWaktuTumpangTindih($periodeUjianId, $tanggal, $waktuMulai, $waktuSelesai, $kecualiId)) {
            throw new PesanPenggunaException('Sesi bertabrakan dengan sesi lain pada tanggal yang sama.');
        }
    }
}
