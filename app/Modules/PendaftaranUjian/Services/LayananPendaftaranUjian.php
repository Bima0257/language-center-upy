<?php

namespace App\Modules\PendaftaranUjian\Services;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\TipeNotifikasi;
use App\Exceptions\PesanPenggunaException;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\FakultasRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramStudiRepositoryInterface;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PendaftaranUjian\Repositories\Contracts\PendaftaranUjianRepositoryInterface;
use App\Modules\Pengguna\Repositories\Contracts\PenggunaRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\PenjadwalanRepositoryInterface;
use App\Modules\Penjadwalan\Repositories\Contracts\SlotUjianRepositoryInterface;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use App\Services\ImageCompressionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class LayananPendaftaranUjian
{
    public function __construct(
        private PendaftaranUjianRepositoryInterface $pendaftaranRepo,
        private SlotUjianRepositoryInterface $slotRepo,
        private PenggunaRepositoryInterface $penggunaRepo,
        private FakultasRepositoryInterface $fakultasRepo,
        private ProgramStudiRepositoryInterface $programStudiRepo,
        private ProgramTesRepositoryInterface $programTesRepo,
        private UjianRepositoryInterface $ujianRepo,
        private PenjadwalanRepositoryInterface $penjadwalanRepo,
        private SesiUjianRepositoryInterface $sesiRepo,
        private ImageCompressionService $imageCompression,
        private KirimNotifikasi $kirimNotifikasi,
        private IdentityContract $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataDaftar(array $filters): array
    {
        $periodeUjian = $this->penjadwalanRepo->semuaAktifDenganUjianDanSlot();
        $this->tambahkanRingkasanPendaftaran($periodeUjian);

        $periodeUntukProgramTes = $this->filterPeriode($periodeUjian, [
            'program_tes_id' => $filters['program_tes_id'] ?? null,
        ]);
        $periodeUntukUjian = $this->filterPeriode($periodeUntukProgramTes, [
            'ujian_id' => $filters['ujian_id'] ?? null,
        ]);
        $periodeUntukPeriode = $this->filterPeriode($periodeUntukUjian, [
            'periode_ujian_id' => $filters['periode_ujian_id'] ?? null,
        ]);

        return [
            'pendaftaranUjian' => ! empty($filters['slot_ujian_id'])
                ? $this->pendaftaranRepo->paginate($filters)
                : $this->paginatorKosong(),
            'ringkasanProgramTes' => $this->buatRingkasanProgramTes($periodeUjian),
            'ringkasanUjian' => $this->buatRingkasanUjian($periodeUntukProgramTes),
            'ringkasanPeriode' => $this->buatRingkasanPeriode($periodeUntukUjian),
            'ringkasanSlot' => $this->buatRingkasanSlot($periodeUntukPeriode),
            'context' => $this->contextDariFilter($filters),
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataPesertaSemua(array $filters): array
    {
        $filters['search'] = $filters['q'] ?? $filters['search'] ?? null;
        $filters['status'] = $filters['f_status'] ?? $filters['status'] ?? null;
        $filters['program_tes_id'] = $filters['f_program_tes_id'] ?? $filters['program_tes_id'] ?? null;
        $filters['ujian_id'] = $filters['f_ujian_id'] ?? $filters['ujian_id'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 15);

        if (filled($filters['ujian_id'])) {
            if (! filled($filters['status'])) {
                $filters['status'] = StatusPendaftaranUjian::PENDING->value;
            }

            $ujian = $this->ujianRepo->temukanDenganProgramTes($filters['ujian_id']);

            return [
                'ujianTerpilih' => [
                    'id' => $ujian->id,
                    'judul' => $ujian->judul,
                    'mode' => $ujian->mode->value,
                    'program_tes' => [
                        'nama' => $ujian->programTes->nama,
                    ],
                ],
                'pendaftaranUjian' => $this->pendaftaranRepo->paginate($filters, $perPage),
                'filters' => $filters,
            ];
        }

        if (filled($filters['program_tes_id'])) {
            $programTes = $this->programTesRepo->find($filters['program_tes_id']);

            if ($programTes === null) {
                abort(404);
            }

            return [
                'programTesTerpilih' => [
                    'id' => $programTes->id,
                    'kode' => $programTes->kode,
                    'nama' => $programTes->nama,
                ],
                'programTesTerpilihId' => $programTes->id,
                'ringkasanUjian' => $this->pendaftaranRepo->ringkasanStatusPerUjian($filters, $perPage),
                'filters' => $filters,
            ];
        }

        return [
            'ringkasanProgramTes' => $this->pendaftaranRepo->ringkasanPesertaPerProgramTes(),
            'programTesTerpilih' => null,
            'programTesTerpilihId' => null,
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataApprovalPendaftaran(array $filters): array
    {
        $filters['search'] = $filters['q'] ?? $filters['search'] ?? null;
        $filters['status'] = $filters['f_status'] ?? $filters['status'] ?? StatusPendaftaranUjian::PENDING->value;
        $filters['ujian_id'] = $filters['f_ujian_id'] ?? $filters['ujian_id'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 15);

        if (filled($filters['ujian_id'])) {
            $ujian = $this->ujianRepo->temukanDenganProgramTes($filters['ujian_id']);

            return [
                'ujianTerpilih' => [
                    'id' => $ujian->id,
                    'judul' => $ujian->judul,
                    'mode' => $ujian->mode->value,
                    'program_tes' => [
                        'nama' => $ujian->programTes->nama,
                    ],
                ],
                'pendaftaranUjian' => $this->pendaftaranRepo->paginate($filters, $perPage),
                'filters' => $filters,
            ];
        }

        return [
            'ringkasanUjian' => $this->pendaftaranRepo->ringkasanStatusPerUjian([
                'status' => $filters['status'],
                'search' => $filters['search'],
            ], $perPage),
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataJadwal(Pengguna $pengguna, array $filters): array
    {
        $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;
        $periodeUjian = $this->periodePendaftaranPeserta($programStudiId);
        $this->tambahkanRingkasanPendaftaran($periodeUjian);
        $this->tambahkanStatusPeriodePendaftaran($periodeUjian);
        $this->tambahkanStatusUntukJadwal($periodeUjian, $pengguna->id);
        $ujianDenganPendaftaranAktif = $this->ujianDenganPendaftaranAktif($periodeUjian);

        $periodeUntukProgramTes = $this->filterPeriode($periodeUjian, [
            'program_tes_id' => $filters['program_tes_id'] ?? null,
        ]);
        $periodeUntukUjian = $this->filterPeriode($periodeUntukProgramTes, [
            'ujian_id' => $filters['ujian_id'] ?? null,
        ]);
        $periodeUntukPeriode = $this->filterPeriode($periodeUntukUjian, [
            'periode_ujian_id' => $filters['periode_ujian_id'] ?? null,
        ]);
        $periodeUntukJadwal = $periodeUntukPeriode->filter(
            fn (PeriodeUjian $periode): bool => ! empty($filters['periode_ujian_id']),
        );

        return [
            'periodeUjian' => $periodeUntukJadwal->values(),
            'ujianDenganPendaftaranAktif' => $ujianDenganPendaftaranAktif,
            'ringkasanProgramTes' => $this->buatRingkasanProgramTes($periodeUjian),
            'ringkasanUjian' => $this->buatRingkasanUjian($periodeUntukProgramTes),
            'ringkasanPeriode' => $this->buatRingkasanPeriode($periodeUntukUjian),
            'filters' => $this->contextDariFilter($filters),
            ...$this->dataFormPeserta($pengguna),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataPendaftaran(Pengguna $pengguna, array $filters = []): array
    {
        $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;
        $periodeUjian = $this->periodePendaftaranPeserta($programStudiId);
        $this->tambahkanRingkasanPendaftaran($periodeUjian);
        $this->tambahkanStatusPeriodePendaftaran($periodeUjian);
        $this->tambahkanStatusUntukJadwal($periodeUjian, $pengguna->id);
        $periodeUjian = $this->urutkanPeriodeUjianResmi($periodeUjian);
        $riwayatPendaftaran = $this->pendaftaranRepo->riwayatUntukPengguna(
            $pengguna->id,
            (int) ($filters['per_page'] ?? 15),
        );
        $riwayatPendaftaran->appends(['tab' => 'riwayat']);

        return [
            'periodeUjian' => $periodeUjian,
            'pendaftaranSaya' => $riwayatPendaftaran,
            'filters' => [
                'slot_ujian_id' => $filters['slot_ujian_id'] ?? null,
                'tab' => $filters['tab'] ?? null,
            ],
            ...$this->dataFormPeserta($pengguna),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dataUjianResmi(Pengguna $pengguna): array
    {
        $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;

        $periodeUjian = $this->penjadwalanRepo->semuaAktifDenganUjianDanSlot($programStudiId)
            ->filter(fn (PeriodeUjian $periode): bool => $periode->ujian->terbukaUntukProdi($programStudiId)
                && $periode->tanggal_selesai->gte(now()->toDateString())
                && $periode->ujian->mode === ModeUjian::OFFICIAL)
            ->values();

        $this->tambahkanRingkasanPendaftaran($periodeUjian);
        $this->tambahkanStatusPeriodePendaftaran($periodeUjian);
        $this->tambahkanStatusUntukJadwal($periodeUjian, $pengguna->id);

        $periodeTampil = $periodeUjian
            ->filter(fn (PeriodeUjian $periode): bool => $this->periodeTampilDiUjianResmi($periode))
            ->values();

        return [
            'periodeUjian' => $this->urutkanPeriodeUjianResmi($periodeTampil),
            'ujianDenganPendaftaranAktif' => $this->ujianDenganPendaftaranAktif($periodeUjian),
        ];
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return Collection<int, PeriodeUjian>
     */
    private function urutkanPeriodeUjianResmi(Collection $periodeUjian): Collection
    {
        $sekarang = now();
        $metrik = [];

        foreach ($periodeUjian as $periode) {
            $metrik[$periode->id] = [
                'prioritas' => $this->prioritasPeriodeUjianResmi($periode, $sekarang),
                'jadwal_terdekat' => $this->jadwalTerdekatPeriodeUjianResmi($periode, $sekarang),
            ];
        }

        return $periodeUjian
            ->sort(function (PeriodeUjian $kiri, PeriodeUjian $kanan) use ($metrik): int {
                $metrikKiri = $metrik[$kiri->id];
                $metrikKanan = $metrik[$kanan->id];

                $prioritas = $metrikKiri['prioritas'] <=> $metrikKanan['prioritas'];

                if ($prioritas !== 0) {
                    return $prioritas;
                }

                $jadwal = $metrikKiri['jadwal_terdekat'] <=> $metrikKanan['jadwal_terdekat'];

                if ($jadwal !== 0) {
                    return $jadwal;
                }

                $tanggalMulai = $kiri->tanggal_mulai->getTimestamp() <=> $kanan->tanggal_mulai->getTimestamp();

                if ($tanggalMulai !== 0) {
                    return $tanggalMulai;
                }

                $judul = strcmp((string) $kiri->judul, (string) $kanan->judul);

                if ($judul !== 0) {
                    return $judul;
                }

                return strcmp($kiri->id, $kanan->id);
            })
            ->values();
    }

    private function prioritasPeriodeUjianResmi(PeriodeUjian $periode, Carbon $sekarang): int
    {
        $pendaftaranBuka = $periode->periodePendaftaran?->status() === 'open';
        $adaJadwalBelumSelesai = false;
        $bisaDikerjakan = false;
        $offline = $periode->ujian->adalahOffline();

        foreach ($periode->slotUjian as $slot) {
            $mulai = $this->waktuSlotUjian($slot);
            $selesai = $this->waktuSlotUjian($slot, true);

            if ($selesai->lessThan($sekarang)) {
                continue;
            }

            $adaJadwalBelumSelesai = true;

            if (filled($slot->getAttribute('sesi_aktif_id'))) {
                $bisaDikerjakan = true;

                continue;
            }

            if ($offline) {
                continue;
            }

            $batasMasuk = $mulai->copy()->addMinutes((int) ($slot->toleransi_keterlambatan_menit ?? 15));

            if ($sekarang->greaterThanOrEqualTo($mulai)
                && $sekarang->lessThanOrEqualTo($selesai)
                && $sekarang->lessThanOrEqualTo($batasMasuk)
                && $slot->getAttribute('pendaftaran_status') === StatusPendaftaranUjian::APPROVED->value
                && blank($slot->getAttribute('sesi_terakhir_id'))
                && blank($slot->getAttribute('sesi_periode_id'))) {
                $bisaDikerjakan = true;
            }
        }

        if ($bisaDikerjakan) {
            return 0;
        }

        if ($pendaftaranBuka && $adaJadwalBelumSelesai) {
            return 1;
        }

        if ($pendaftaranBuka) {
            return 2;
        }

        if ($adaJadwalBelumSelesai) {
            return 3;
        }

        return 4;
    }

    private function jadwalTerdekatPeriodeUjianResmi(PeriodeUjian $periode, Carbon $sekarang): int
    {
        $terdekat = null;

        foreach ($periode->slotUjian as $slot) {
            if ($this->waktuSlotUjian($slot, true)->lessThan($sekarang)) {
                continue;
            }

            $timestamp = $this->waktuSlotUjian($slot)->getTimestamp();

            if ($terdekat === null || $timestamp < $terdekat) {
                $terdekat = $timestamp;
            }
        }

        return $terdekat ?? $periode->tanggal_mulai->getTimestamp();
    }

    private function waktuSlotUjian(SlotUjian $slot, bool $selesai = false): Carbon
    {
        $tanggal = $slot->tanggal->toDateString();
        $waktu = substr((string) ($selesai ? $slot->waktu_selesai : $slot->waktu_mulai), 0, 8);

        return Carbon::parse($tanggal.' '.$waktu);
    }

    private function periodeTampilDiUjianResmi(PeriodeUjian $periode): bool
    {
        if ($periode->periodePendaftaran?->aktif) {
            return true;
        }

        return $periode->slotUjian->contains(
            fn (SlotUjian $slot): bool => in_array(
                $slot->getAttribute('pendaftaran_status'),
                [StatusPendaftaranUjian::PENDING->value, StatusPendaftaranUjian::APPROVED->value],
                true,
            ),
        );
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return array<int, string>
     */
    private function ujianDenganPendaftaranAktif(Collection $periodeUjian): array
    {
        return $periodeUjian
            ->filter(fn (PeriodeUjian $periode): bool => $periode->slotUjian->contains(
                fn (SlotUjian $slot): bool => in_array(
                    $slot->getAttribute('pendaftaran_status'),
                    [StatusPendaftaranUjian::PENDING->value, StatusPendaftaranUjian::APPROVED->value],
                    true,
                ),
            ))
            ->pluck('ujian_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, PeriodeUjian>
     */
    private function periodePendaftaranPeserta(?string $programStudiId): Collection
    {
        return $this->penjadwalanRepo->semuaAktifDenganUjianDanSlot($programStudiId)
            ->filter(fn (PeriodeUjian $periode): bool => $periode->ujian->terbukaUntukProdi($programStudiId)
                && $periode->tanggal_selesai->gte(now()->toDateString())
                && $periode->ujian->mode === ModeUjian::OFFICIAL
                && $periode->periodePendaftaran !== null
                && $periode->periodePendaftaran->aktif)
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function dataFormPeserta(Pengguna $pengguna): array
    {
        $profil = $pengguna->loadMissing(
            'profilPeserta.fakultas',
            'profilPeserta.programStudi',
        )->profilPeserta;

        return [
            'profil' => $profil ? [
                'jenis_peserta' => $profil->jenis_peserta->value,
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'fakultas' => $profil->fakultas?->nama,
                'program_studi_id' => $profil->program_studi_id,
                'program_studi' => $profil->programStudi?->nama,
                'tahun_mulai' => $profil->tahun_mulai,
            ] : null,
            'profilLengkap' => $pengguna->profilTerverifikasi(),
            'identitasTerkunci' => $profil?->identitas_terkunci_pada !== null,
            'fakultas' => $this->fakultasRepo->semuaAktifBerurutan(),
            'programStudi' => $this->programStudiRepo->semuaAktifBerurutan(),
            'prodiTerkunci' => $profil !== null && $pengguna->sudahMemakaiUjian(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string|null>
     */
    private function contextDariFilter(array $filters): array
    {
        return [
            'program_tes_id' => $filters['program_tes_id'] ?? null,
            'ujian_id' => $filters['ujian_id'] ?? null,
            'periode_ujian_id' => $filters['periode_ujian_id'] ?? null,
            'slot_ujian_id' => $filters['slot_ujian_id'] ?? null,
        ];
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @param  array<string, mixed>  $filters
     * @return Collection<int, PeriodeUjian>
     */
    private function filterPeriode(Collection $periodeUjian, array $filters): Collection
    {
        return $periodeUjian->filter(function (PeriodeUjian $periode) use ($filters): bool {
            $ujian = $periode->ujian;

            return (empty($filters['program_tes_id']) || $ujian->program_tes_id === $filters['program_tes_id'])
                && (empty($filters['ujian_id']) || $ujian->id === $filters['ujian_id'])
                && (empty($filters['periode_ujian_id']) || $periode->id === $filters['periode_ujian_id']);
        })->values();
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return array<int, array<string, mixed>>
     */
    private function buatRingkasanProgramTes(Collection $periodeUjian): array
    {
        return $periodeUjian
            ->groupBy(fn (PeriodeUjian $periode): string => $periode->ujian->program_tes_id)
            ->map(function (Collection $periodeGroup, string $programTesId): array {
                $programTes = $periodeGroup->first()->ujian->programTes;
                $slotUjian = $this->slotDariPeriode($periodeGroup);

                return [
                    'id' => $programTesId,
                    'nama' => $programTes->nama,
                    'jumlahUjian' => $periodeGroup->pluck('ujian_id')->unique()->count(),
                    'jumlahPeriode' => $periodeGroup->count(),
                    'jumlahSlot' => $slotUjian->count(),
                    ...$this->hitungPendaftaran($slotUjian),
                ];
            })
            ->sortBy('nama')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return array<int, array<string, mixed>>
     */
    private function buatRingkasanUjian(Collection $periodeUjian): array
    {
        return $periodeUjian
            ->groupBy('ujian_id')
            ->map(function (Collection $periodeGroup, string $ujianId): array {
                $ujian = $periodeGroup->first()->ujian;
                $slotUjian = $this->slotDariPeriode($periodeGroup);

                return [
                    'id' => $ujianId,
                    'programTesId' => $ujian->program_tes_id,
                    'judul' => $ujian->judul,
                    'mode' => $ujian->mode->value,
                    'jumlahPeriode' => $periodeGroup->count(),
                    'jumlahSlot' => $slotUjian->count(),
                    ...$this->hitungPendaftaran($slotUjian),
                ];
            })
            ->sortBy('judul')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return array<int, array<string, mixed>>
     */
    private function buatRingkasanPeriode(Collection $periodeUjian): array
    {
        return $periodeUjian
            ->map(function (PeriodeUjian $periode): array {
                $slotUjian = $periode->slotUjian;

                return [
                    'id' => $periode->id,
                    'ujianId' => $periode->ujian_id,
                    'judul' => $periode->judul,
                    'tanggalMulai' => $periode->tanggal_mulai,
                    'tanggalSelesai' => $periode->tanggal_selesai,
                    'jumlahSlot' => $slotUjian->count(),
                    ...$this->hitungPendaftaran($slotUjian),
                ];
            })
            ->sortBy('tanggalMulai')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return array<int, array<string, mixed>>
     */
    private function buatRingkasanSlot(Collection $periodeUjian): array
    {
        return $periodeUjian
            ->flatMap(function (PeriodeUjian $periode): array {
                return $periode->slotUjian->map(function (SlotUjian $slot) use ($periode): array {
                    return [
                        'id' => $slot->id,
                        'periodeUjianId' => $periode->id,
                        'periodeJudul' => $periode->judul,
                        'tanggal' => $slot->tanggal,
                        'waktuMulai' => $slot->waktu_mulai,
                        'waktuSelesai' => $slot->waktu_selesai,
                        'kapasitasPeserta' => $slot->kapasitas_peserta,
                        ...$this->hitungPendaftaran(new Collection([$slot])),
                    ];
                })->all();
            })
            ->sortBy(fn (array $slot): string => $slot['tanggal']->toDateString().' '.$slot['waktuMulai'])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return Collection<int, SlotUjian>
     */
    private function slotDariPeriode(Collection $periodeUjian): Collection
    {
        return new Collection($periodeUjian
            ->flatMap(fn (PeriodeUjian $periode): array => $periode->slotUjian->all())
            ->values()
            ->all());
    }

    /**
     * @param  Collection<int, SlotUjian>  $slotUjian
     * @return array{jumlahPendaftaran: int, pendingCount: int, approvedCount: int, rejectedCount: int, cancelledCount: int, expiredCount: int}
     */
    private function hitungPendaftaran(Collection $slotUjian): array
    {
        return [
            'jumlahPendaftaran' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_total_count')),
            'pendingCount' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_pending_count')),
            'approvedCount' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_approved_count')),
            'rejectedCount' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_rejected_count')),
            'cancelledCount' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_cancelled_count')),
            'expiredCount' => (int) $slotUjian->sum(fn (SlotUjian $slot): int => (int) $slot->getAttribute('pendaftaran_expired_count')),
        ];
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     */
    private function tambahkanRingkasanPendaftaran(Collection $periodeUjian): void
    {
        $slotUjian = $this->slotDariPeriode($periodeUjian);
        $ringkasan = $this->pendaftaranRepo->ringkasanStatusPerSlot($slotUjian->pluck('id')->all());

        $slotUjian->each(function (SlotUjian $slot) use ($ringkasan): void {
            $jumlah = $ringkasan[$slot->id] ?? [
                'jumlahPendaftaran' => 0,
                'pendingCount' => 0,
                'approvedCount' => 0,
                'rejectedCount' => 0,
                'cancelledCount' => 0,
                'expiredCount' => 0,
            ];

            $slot->setAttribute('pendaftaran_total_count', $jumlah['jumlahPendaftaran']);
            $slot->setAttribute('pendaftaran_pending_count', $jumlah['pendingCount']);
            $slot->setAttribute('pendaftaran_approved_count', $jumlah['approvedCount']);
            $slot->setAttribute('pendaftaran_rejected_count', $jumlah['rejectedCount']);
            $slot->setAttribute('pendaftaran_cancelled_count', $jumlah['cancelledCount']);
            $slot->setAttribute('pendaftaran_expired_count', $jumlah['expiredCount']);
            $slot->setAttribute('pendaftaran_disetujui_count', $jumlah['approvedCount']);
        });
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     */
    private function tambahkanStatusPeriodePendaftaran(Collection $periodeUjian): void
    {
        $periodeUjian->each(function (PeriodeUjian $periode): void {
            $periodePendaftaran = $periode->periodePendaftaran;
            $periode->setAttribute('status_pendaftaran', $periodePendaftaran?->status());

            $periode->slotUjian->each(function (SlotUjian $slot) use ($periodePendaftaran): void {
                $slot->setAttribute('pendaftaran_terbuka', $periodePendaftaran?->sedangDibuka() ?? false);
            });
        });
    }

    private function paginatorKosong(): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            [],
            0,
            15,
            1,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ],
        );
    }

    /**
     * @param  Collection<int, PeriodeUjian>  $periodeUjian
     * @return Collection<int, PeriodeUjian>
     */
    public function tambahkanStatusUntukJadwal(Collection $periodeUjian, string $penggunaId): Collection
    {
        $slotUjianIds = $periodeUjian
            ->flatMap(fn ($periode) => $periode->slotUjian->pluck('id'))
            ->values()
            ->all();
        $statusBySlot = $this->pendaftaranRepo->statusUntukSlot($penggunaId, $slotUjianIds);
        $sesiAktif = $this->sesiRepo->temukanSesiAktif($penggunaId);
        $sesiPerSlot = $this->sesiRepo->sesiTerakhirPerSlot($penggunaId, $slotUjianIds);
        $sesiPerPeriode = $this->sesiRepo->sesiTerakhirPerPeriode(
            $penggunaId,
            $periodeUjian->pluck('id')->all(),
        );

        $periodeUjian->each(function ($periode) use ($statusBySlot, $sesiAktif, $sesiPerSlot, $sesiPerPeriode): void {
            $periode->slotUjian->each(function (SlotUjian $slot) use ($statusBySlot, $sesiAktif, $sesiPerSlot, $sesiPerPeriode, $periode): void {
                $registration = $statusBySlot[$slot->id] ?? null;
                $sesiSlot = $sesiPerSlot[$slot->id] ?? null;
                $sesiPeriode = $sesiPerPeriode[$periode->id] ?? null;

                $slot->setAttribute('pendaftaran_id', $registration['id'] ?? null);
                $slot->setAttribute('pendaftaran_status', $registration['status'] ?? null);
                $slot->setAttribute(
                    'sesi_aktif_id',
                    $sesiAktif !== null && $sesiAktif->slot_ujian_id === $slot->id
                        ? $sesiAktif->id
                        : null,
                );
                $slot->setAttribute('sesi_terakhir_id', $sesiSlot['id'] ?? null);
                $slot->setAttribute('sesi_terakhir_status', $sesiSlot['status'] ?? null);
                $slot->setAttribute('sesi_periode_id', $sesiPeriode['id'] ?? null);
                $slot->setAttribute('sesi_periode_status', $sesiPeriode['status'] ?? null);
            });
        });

        return $periodeUjian;
    }

    public function ajukan(
        Pengguna $pengguna,
        SlotUjian $slotUjian,
        array $data,
        UploadedFile $buktiPembayaran,
    ): PendaftaranUjian {
        $this->pastikanPesertaUjian($pengguna);
        $this->pastikanProfilLengkap($pengguna);

        $this->pastikanOfficialAktif($slotUjian);
        $this->pastikanPendaftaranTerbuka($slotUjian);

        if ($this->waktuMulaiSlot($slotUjian)->isPast()) {
            throw new PesanPenggunaException('Pendaftaran tidak dapat diajukan setelah slot ujian dimulai.');
        }

        $pendaftaranLama = $this->pendaftaranRepo->temukanUntukSlotDanPengguna($slotUjian->id, $pengguna->id);

        if ($pendaftaranLama !== null && in_array($pendaftaranLama->status, [
            StatusPendaftaranUjian::PENDING,
            StatusPendaftaranUjian::APPROVED,
        ], true)) {
            throw new PesanPenggunaException('Anda sudah memiliki pendaftaran aktif pada slot ini.');
        }

        $this->pastikanBolehMengajukan($pengguna, $slotUjian, $pendaftaranLama);

        $lokasiLama = $pendaftaranLama?->lokasi_bukti_pembayaran;
        $lokasiBaru = $this->imageCompression->storeCompressed($buktiPembayaran, 'payments', 'local');

        try {
            $pendaftaran = DB::transaction(function () use ($pengguna, $slotUjian, $data, $lokasiBaru): PendaftaranUjian {
                $penggunaTerkunci = $this->penggunaRepo->temukanUntukUpdate($pengguna->id);
                $this->pastikanProfilLengkap($penggunaTerkunci);

                $slotTerkunci = $this->slotRepo->temukanUntukUpdate($slotUjian->id);
                $this->pastikanOfficialAktif($slotTerkunci);
                $this->pastikanPendaftaranTerbuka($slotTerkunci);

                if ($this->waktuMulaiSlot($slotTerkunci)->isPast()) {
                    throw new PesanPenggunaException('Pendaftaran tidak dapat diajukan setelah slot ujian dimulai.');
                }

                $pendaftaranSaatIni = $this->pendaftaranRepo->temukanUntukSlotDanPengguna(
                    $slotTerkunci->id,
                    $penggunaTerkunci->id,
                );

                if ($pendaftaranSaatIni !== null && in_array($pendaftaranSaatIni->status, [
                    StatusPendaftaranUjian::PENDING,
                    StatusPendaftaranUjian::APPROVED,
                ], true)) {
                    throw new PesanPenggunaException('Anda sudah memiliki pendaftaran aktif pada slot ini.');
                }

                $this->pastikanBolehMengajukan($penggunaTerkunci, $slotTerkunci, $pendaftaranSaatIni);

                $sesiUjianUlang = $this->sesiRepo->sesiUjianUlangUntukPendaftaran(
                    $penggunaTerkunci->id,
                    $slotTerkunci->periodeUjian->ujian->program_tes_id,
                );

                $dataPendaftaran = [
                    'slot_ujian_id' => $slotTerkunci->id,
                    'retake_dari_sesi_id' => $sesiUjianUlang?->id,
                    'pengguna_id' => $penggunaTerkunci->id,
                    'status' => StatusPendaftaranUjian::PENDING,
                    'lokasi_bukti_pembayaran' => $lokasiBaru,
                    'nama_asli_bukti_pembayaran' => $data['bukti_pembayaran_nama_asli'] ?? null,
                    'tipe_mime_bukti_pembayaran' => $data['bukti_pembayaran_tipe_mime'] ?? null,
                    'ukuran_bukti_pembayaran' => $data['ukuran_bukti_pembayaran'] ?? null,
                    'catatan_admin' => null,
                    'diproses_oleh_id' => null,
                    'diproses_pada' => null,
                ];

                if ($pendaftaranSaatIni !== null) {
                    return $this->pendaftaranRepo->perbarui($pendaftaranSaatIni, $dataPendaftaran);
                }

                return $this->pendaftaranRepo->buat($dataPendaftaran);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($lokasiBaru);
            Storage::disk('public')->delete($lokasiBaru);

            throw $exception;
        }

        if ($lokasiLama !== null && $lokasiLama !== $pendaftaran->lokasi_bukti_pembayaran) {
            Storage::disk('local')->delete($lokasiLama);
            Storage::disk('public')->delete($lokasiLama);
        }

        activity()
            ->performedOn($pendaftaran)
            ->event($pendaftaran->wasRecentlyCreated ? 'created' : 'updated')
            ->withProperties([
                'pengguna_id' => $pendaftaran->pengguna_id,
                'slot_ujian_id' => $pendaftaran->slot_ujian_id,
                'status' => $pendaftaran->status->value,
            ])
            ->log($pendaftaran->wasRecentlyCreated
                ? 'Pendaftaran ujian diajukan'
                : 'Pendaftaran ujian diajukan ulang');

        $adminIds = $this->identity
            ->penggunaDenganPermission('admin.pendaftaran-ujian.approval')
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
            penggunaIds: $adminIds,
            tipe: TipeNotifikasi::PENDAFTARAN_DIAJUKAN,
            judul: 'Pendaftaran ujian baru',
            pesan: "{$pengguna->name} mengajukan pendaftaran untuk ujian "
                .$slotUjian->periodeUjian->ujian->judul.'.',
            url: route('admin.pendaftaran-ujian.approval', absolute: false),
            data: ['pendaftaran_id' => $pendaftaran->id],
        ));

        return $pendaftaran;
    }

    public function batalkanUntukPengguna(string $pendaftaranId, string $penggunaId): void
    {
        DB::transaction(function () use ($pendaftaranId, $penggunaId): void {
            $pendaftaran = $this->pendaftaranRepo->temukanUntukPenggunaUntukUpdate($pendaftaranId, $penggunaId);

            if (! in_array($pendaftaran->status, [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ], true)) {
                throw new PesanPenggunaException('Pendaftaran ini sudah tidak dapat dibatalkan.');
            }

            if ($pendaftaran->status === StatusPendaftaranUjian::APPROVED
                && $this->waktuMulaiSlot($pendaftaran->slotUjian)->isPast()) {
                throw new PesanPenggunaException('Pendaftaran tidak dapat dibatalkan setelah slot ujian dimulai.');
            }

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::CANCELLED,
                'diproses_oleh_id' => $penggunaId,
                'diproses_pada' => now(),
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('cancelled')
                ->withProperties(['status' => StatusPendaftaranUjian::CANCELLED->value])
                ->log('Pendaftaran ujian dibatalkan');
        });
    }

    public function setujui(string $pendaftaranId, string $adminId): void
    {
        DB::transaction(function () use ($pendaftaranId, $adminId): void {
            $pendaftaranAwal = $this->pendaftaranRepo->temukan($pendaftaranId);
            $pengguna = $this->penggunaRepo->temukanUntukUpdate($pendaftaranAwal->pengguna_id);
            $slotUjian = $this->slotRepo->temukanUntukUpdate($pendaftaranAwal->slot_ujian_id);
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($pendaftaranId);

            $this->pastikanOfficialAktif($slotUjian);
            $this->pastikanProfilLengkap($pengguna);

            if ($pendaftaran->status !== StatusPendaftaranUjian::PENDING) {
                throw new PesanPenggunaException('Hanya pendaftaran yang menunggu yang dapat disetujui.');
            }

            if ($pendaftaran->lokasi_bukti_pembayaran === null) {
                throw new PesanPenggunaException('Bukti pembayaran belum tersedia.');
            }

            if ($this->waktuMulaiSlot($slotUjian)->isPast()) {
                throw new PesanPenggunaException('Pendaftaran tidak dapat disetujui setelah slot ujian dimulai.');
            }

            $ujian = $slotUjian->periodeUjian->ujian;

            $this->pastikanPesertaUjian($pengguna);
            $this->pastikanLingkupUjian($pengguna, $ujian);

            if ($this->pendaftaranRepo->memilikiNoShowUntukUjian($pengguna->id, $ujian->id)) {
                throw new PesanPenggunaException('Peserta memiliki riwayat tidak hadir pada ujian ini.');
            }

            if ($this->pendaftaranRepo->memilikiAktifUntukUjian(
                $pengguna->id,
                $ujian->id,
                $pendaftaran->id,
            )) {
                throw new PesanPenggunaException('Peserta masih memiliki pendaftaran aktif lain pada ujian ini.');
            }

            if ($this->pendaftaranRepo->memilikiAktifDalamPeriode(
                $pengguna->id,
                $slotUjian->periodeUjian->id,
                $pendaftaran->id,
            )) {
                throw new PesanPenggunaException('Peserta sudah memiliki pendaftaran pada periode ujian yang sama.');
            }

            if ($this->pendaftaranRepo->hitungPendaftaranAktif(
                $slotUjian->id,
                $pendaftaran->id,
            ) >= $slotUjian->kapasitas_peserta) {
                throw new PesanPenggunaException('Kuota slot ujian sudah penuh.');
            }

            $bentrok = $this->pendaftaranRepo->temukanBentrokJadwal(
                $pengguna->id,
                $slotUjian,
                $pendaftaran->id,
            );

            if ($bentrok !== null) {
                throw new PesanPenggunaException($this->pesanBentrok($bentrok));
            }

            $this->penggunaRepo->kunciIdentitas($pengguna);

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::APPROVED,
                'diproses_oleh_id' => $adminId,
                'diproses_pada' => now(),
                'catatan_admin' => null,
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('approved')
                ->withProperties([
                    'diproses_oleh_id' => $adminId,
                    'status' => StatusPendaftaranUjian::APPROVED->value,
                ])
                ->log('Pendaftaran ujian disetujui');

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_DISETUJUI,
                judul: 'Pendaftaran ujian disetujui',
                pesan: "Pendaftaran Anda untuk ujian {$ujian->judul} telah disetujui.",
                url: route('ujian.resmi', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));
        });
    }

    public function tolak(string $pendaftaranId, string $adminId, ?string $catatan): void
    {
        DB::transaction(function () use ($pendaftaranId, $adminId, $catatan): void {
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($pendaftaranId);

            if ($pendaftaran->status !== StatusPendaftaranUjian::PENDING) {
                throw new PesanPenggunaException('Hanya pendaftaran yang menunggu yang dapat ditolak.');
            }

            $catatanBersih = $this->bersihkanCatatan($catatan);

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::REJECTED,
                'diproses_oleh_id' => $adminId,
                'diproses_pada' => now(),
                'catatan_admin' => $catatanBersih,
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('rejected')
                ->withProperties([
                    'diproses_oleh_id' => $adminId,
                    'status' => StatusPendaftaranUjian::REJECTED->value,
                ])
                ->log('Pendaftaran ujian ditolak');

            $pesan = 'Pendaftaran ujian Anda ditolak.';

            if ($catatanBersih !== null) {
                $pesan .= ' Catatan: '.strip_tags($catatanBersih);
            }

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_DITOLAK,
                judul: 'Pendaftaran ujian ditolak',
                pesan: $pesan,
                url: route('ujian.pendaftaran.daftar', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));
        });
    }

    public function setujuiSemuaPending(string $ujianId, string $adminId): int
    {
        $pendaftaran = $this->pendaftaranRepo->pendingUntukUjian($ujianId);

        if ($pendaftaran->isEmpty()) {
            throw new PesanPenggunaException('Tidak ada pendaftaran pending pada ujian ini.');
        }

        DB::transaction(function () use ($pendaftaran, $adminId): void {
            foreach ($pendaftaran as $item) {
                try {
                    $this->setujui($item->id, $adminId);
                } catch (PesanPenggunaException $exception) {
                    throw new PesanPenggunaException(
                        "Gagal menyetujui {$item->pengguna->name}: {$exception->getMessage()}",
                        previous: $exception,
                    );
                }
            }
        });

        return $pendaftaran->count();
    }

    public function tolakSemuaPending(string $ujianId, string $adminId, string $catatan): int
    {
        $pendaftaran = $this->pendaftaranRepo->pendingUntukUjian($ujianId);

        if ($pendaftaran->isEmpty()) {
            throw new PesanPenggunaException('Tidak ada pendaftaran pending pada ujian ini.');
        }

        DB::transaction(function () use ($pendaftaran, $adminId, $catatan): void {
            foreach ($pendaftaran as $item) {
                try {
                    $this->tolak($item->id, $adminId, $catatan);
                } catch (PesanPenggunaException $exception) {
                    throw new PesanPenggunaException(
                        "Gagal menolak {$item->pengguna->name}: {$exception->getMessage()}",
                        previous: $exception,
                    );
                }
            }
        });

        return $pendaftaran->count();
    }

    public function batalkanOlehAdmin(string $pendaftaranId, string $adminId, ?string $catatan): void
    {
        DB::transaction(function () use ($pendaftaranId, $adminId, $catatan): void {
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($pendaftaranId);

            if (! in_array($pendaftaran->status, [
                StatusPendaftaranUjian::PENDING,
                StatusPendaftaranUjian::APPROVED,
            ], true)) {
                throw new PesanPenggunaException('Pendaftaran ini sudah tidak dapat dibatalkan.');
            }

            if ($this->waktuMulaiSlot($pendaftaran->slotUjian)->isPast()) {
                throw new PesanPenggunaException('Pendaftaran tidak dapat dibatalkan setelah slot ujian dimulai.');
            }

            $catatanBersih = $this->bersihkanCatatan($catatan);

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::CANCELLED,
                'diproses_oleh_id' => $adminId,
                'diproses_pada' => now(),
                'catatan_admin' => $catatanBersih,
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('cancelled')
                ->withProperties([
                    'diproses_oleh_id' => $adminId,
                    'status' => StatusPendaftaranUjian::CANCELLED->value,
                ])
                ->log('Pendaftaran ujian dibatalkan oleh admin');

            $pesan = 'Pendaftaran ujian Anda dibatalkan oleh admin.';

            if ($catatanBersih !== null) {
                $pesan .= ' Catatan: '.strip_tags($catatanBersih);
            }

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_DIBATALKAN,
                judul: 'Pendaftaran ujian dibatalkan',
                pesan: $pesan,
                url: route('ujian.pendaftaran.daftar', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));
        });
    }

    public function bukaHangus(string $pendaftaranId, string $adminId, ?string $catatan): void
    {
        DB::transaction(function () use ($pendaftaranId, $adminId, $catatan): void {
            $pendaftaran = $this->pendaftaranRepo->temukanUntukUpdate($pendaftaranId);

            if ($pendaftaran->status !== StatusPendaftaranUjian::EXPIRED) {
                throw new PesanPenggunaException('Hanya pendaftaran berstatus hangus yang dapat dibuka.');
            }

            $this->pendaftaranRepo->perbarui($pendaftaran, [
                'status' => StatusPendaftaranUjian::CANCELLED,
                'diproses_oleh_id' => $adminId,
                'diproses_pada' => now(),
                'catatan_admin' => $this->bersihkanCatatan($catatan)
                    ?? 'Status hangus dibuka oleh admin.',
            ]);

            activity()
                ->performedOn($pendaftaran)
                ->event('cancelled')
                ->withProperties([
                    'diproses_oleh_id' => $adminId,
                    'status' => StatusPendaftaranUjian::CANCELLED->value,
                    'sebelumnya' => StatusPendaftaranUjian::EXPIRED->value,
                ])
                ->log('Status hangus pendaftaran ujian dibuka oleh admin');

            $this->kirimNotifikasi->execute(new DataNotifikasiBaru(
                penggunaIds: [$pendaftaran->pengguna_id],
                tipe: TipeNotifikasi::PENDAFTARAN_DIBATALKAN,
                judul: 'Status pendaftaran dibuka',
                pesan: 'Status hangus pendaftaran ujian Anda telah dibuka oleh admin. '
                    .'Silakan periksa kembali status pendaftaran Anda.',
                url: route('ujian.pendaftaran.daftar', absolute: false),
                data: ['pendaftaran_id' => $pendaftaran->id],
            ));
        });
    }

    public function pastikanBolehMulai(Pengguna $pengguna, SlotUjian $slotUjian): void
    {
        $ujian = $slotUjian->periodeUjian->ujian;

        if ($ujian->adalahOffline()) {
            throw new PesanPenggunaException('Ujian ini dilaksanakan secara offline. Hadir sesuai jadwal ujian.');
        }

        if ($ujian->mode !== ModeUjian::OFFICIAL) {
            throw new PesanPenggunaException('Pemeriksaan awal hanya tersedia untuk ujian resmi.');
        }

        if (! $slotUjian->aktif || ! $slotUjian->periodeUjian->aktif) {
            throw new PesanPenggunaException('Jadwal ujian ini sudah tidak aktif.');
        }

        if ($slotUjian->tanggal->lt(now()->startOfDay())) {
            throw new PesanPenggunaException('Jadwal ujian ini sudah lewat.');
        }

        if (! $ujian->aktif || ! $ujian->programTes->aktif) {
            throw new PesanPenggunaException('Ujian resmi ini sedang tidak aktif.');
        }

        $this->pastikanLingkupUjian($pengguna, $ujian);

        $pendaftaran = $this->pendaftaranRepo->temukanUntukSlotDanPengguna($slotUjian->id, $pengguna->id);

        if ($pendaftaran?->status !== StatusPendaftaranUjian::APPROVED) {
            throw new PesanPenggunaException('Pendaftaran ujian Anda belum disetujui.');
        }
    }

    private function pastikanPesertaUjian(Pengguna $pengguna): void
    {
        if (! $pengguna->adalahPesertaUjian()) {
            throw new PesanPenggunaException('Hanya peserta ujian yang dapat mendaftar ujian.');
        }
    }

    private function pastikanProfilLengkap(Pengguna $pengguna): void
    {
        if ($pengguna->profilTerverifikasi()) {
            return;
        }

        throw ValidationException::withMessages([
            'identitas' => 'Lengkapi data identitas Anda sebelum mendaftar ujian.',
        ]);
    }

    private function pastikanBolehMengajukan(
        Pengguna $pengguna,
        SlotUjian $slotUjian,
        ?PendaftaranUjian $pendaftaranSaatIni,
    ): void {
        $ujian = $slotUjian->periodeUjian->ujian;

        if ($this->pendaftaranRepo->memilikiNoShowUntukUjian($pengguna->id, $ujian->id)) {
            throw new PesanPenggunaException('Anda tercatat tidak hadir pada ujian ini. Hubungi admin untuk membuka pengecualian.');
        }

        if ($this->pendaftaranRepo->memilikiAktifUntukUjian(
            $pengguna->id,
            $ujian->id,
            $pendaftaranSaatIni?->id,
        )) {
            throw new PesanPenggunaException('Anda masih memiliki pendaftaran aktif pada ujian ini.');
        }

        if ($this->pendaftaranRepo->memilikiAktifDalamPeriode(
            $pengguna->id,
            $slotUjian->periodeUjian->id,
            $pendaftaranSaatIni?->id,
        )) {
            throw new PesanPenggunaException('Pendaftaran ulang hanya dapat dilakukan pada periode ujian yang berbeda.');
        }

        if ($this->pendaftaranRepo->hitungPendaftaranAktif(
            $slotUjian->id,
            $pendaftaranSaatIni?->id,
        ) >= $slotUjian->kapasitas_peserta) {
            throw new PesanPenggunaException('Kuota slot ujian sudah penuh.');
        }

        $bentrok = $this->pendaftaranRepo->temukanBentrokJadwal(
            $pengguna->id,
            $slotUjian,
            $pendaftaranSaatIni?->id,
        );

        if ($bentrok !== null) {
            throw new PesanPenggunaException($this->pesanBentrok($bentrok));
        }

        $this->pastikanLingkupUjian($pengguna, $ujian);
    }

    private function pesanBentrok(PendaftaranUjian $bentrok): string
    {
        $slot = $bentrok->slotUjian;
        $ujian = $slot->periodeUjian->ujian;

        return sprintf(
            'Jadwal bentrok dengan pendaftaran %s pada %s pukul %s.',
            $ujian->judul,
            $slot->tanggal->format('d/m/Y'),
            substr((string) $slot->waktu_mulai, 0, 5),
        );
    }

    private function pastikanLingkupUjian(Pengguna $pengguna, Ujian $ujian): void
    {
        if (! $ujian->terbukaUntuk($pengguna)) {
            throw new PesanPenggunaException('Ujian ini tidak tersedia untuk program studi Anda.');
        }
    }

    private function pastikanOfficialAktif(SlotUjian $slotUjian): void
    {
        $periodeUjian = $slotUjian->periodeUjian;
        $ujian = $periodeUjian->ujian;

        if ($ujian->mode !== ModeUjian::OFFICIAL) {
            throw new PesanPenggunaException('Pendaftaran manual hanya tersedia untuk ujian resmi.');
        }

        if (! $slotUjian->aktif || ! $periodeUjian->aktif || ! $ujian->aktif || ! $ujian->programTes->aktif) {
            throw new PesanPenggunaException('Ujian resmi ini sedang tidak aktif.');
        }

        if ($periodeUjian->periodePendaftaran === null || ! $periodeUjian->periodePendaftaran->aktif) {
            throw new PesanPenggunaException('Periode pendaftaran ujian ini tidak aktif.');
        }
    }

    private function pastikanPendaftaranTerbuka(SlotUjian $slotUjian): void
    {
        $periodePendaftaran = $slotUjian->periodeUjian->periodePendaftaran;

        if ($periodePendaftaran === null) {
            throw new PesanPenggunaException('Periode pendaftaran ujian belum tersedia.');
        }

        if ($periodePendaftaran->status() === 'upcoming') {
            throw new PesanPenggunaException('Pendaftaran ujian belum dibuka.');
        }

        if ($periodePendaftaran->status() !== 'open') {
            throw new PesanPenggunaException('Pendaftaran ujian sudah ditutup.');
        }
    }

    private function waktuMulaiSlot(SlotUjian $slotUjian): Carbon
    {
        return $slotUjian->tanggal->copy()->setTimeFromTimeString(substr((string) $slotUjian->waktu_mulai, 0, 8));
    }

    private function bersihkanCatatan(?string $catatan): ?string
    {
        $bersih = trim((string) Purifier::clean((string) $catatan));
        $teks = (string) preg_replace(
            '/[\s\x{00A0}]+/u',
            '',
            html_entity_decode(strip_tags($bersih), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        );

        return $teks === '' ? null : $bersih;
    }
}
