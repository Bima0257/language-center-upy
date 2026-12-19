<?php

namespace App\Modules\PelaksanaanUjian\Controllers;

use App\Enums\JenisPelanggaran;
use App\Enums\ModeUjian;
use App\Enums\StatusSesi;
use App\Exceptions\PesanPenggunaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penjadwalan\FilterJadwalUjianRequest;
use App\Http\Requests\Ujian\FilterRiwayatUjianRequest;
use App\Models\MateriSoal;
use App\Models\Pengguna;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Repositories\Contracts\SertifikatRepositoryInterface;
use App\Modules\DataInduk\Services\LayananSertifikat;
use App\Modules\Keamanan\Actions\CatatPelanggaran;
use App\Modules\PelaksanaanUjian\Actions\Keaktifan;
use App\Modules\PelaksanaanUjian\Actions\MulaiPemutaranAudio;
use App\Modules\PelaksanaanUjian\Actions\MulaiSesiUjian;
use App\Modules\PelaksanaanUjian\Actions\SelesaikanPart;
use App\Modules\PelaksanaanUjian\Actions\SerahkanUjian;
use App\Modules\PelaksanaanUjian\Actions\SimpanJawaban;
use App\Modules\PelaksanaanUjian\Actions\TinggalkanTryout;
use App\Modules\PelaksanaanUjian\DTOs\HasilWaktuUjian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\PemutaranAudioSesiRepositoryInterface;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use App\Modules\PelaksanaanUjian\Services\DetektorPerangkat;
use App\Modules\PelaksanaanUjian\Services\LayananHasilUjian;
use App\Modules\PelaksanaanUjian\Services\LayananPelaksanaanUjian;
use App\Modules\PelaksanaanUjian\Services\LayananWaktuUjian;
use App\Modules\PendaftaranUjian\Services\LayananPendaftaranUjian;
use App\Support\BatasUnggahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SesiUjianController extends Controller
{
    public function __construct(
        private MulaiSesiUjian $mulaiSesi,
        private SimpanJawaban $simpanJawaban,
        private SelesaikanPart $selesaikanPart,
        private SerahkanUjian $serahkanUjian,
        private TinggalkanTryout $tinggalkanTryout,
        private Keaktifan $keaktifan,
        private CatatPelanggaran $catatPelanggaran,
        private MulaiPemutaranAudio $mulaiPemutaranAudio,
        private LayananPelaksanaanUjian $layananPelaksanaan,
        private LayananHasilUjian $layananHasil,
        private LayananPendaftaranUjian $layananPendaftaran,
        private LayananWaktuUjian $layananWaktu,
        private SesiUjianRepositoryInterface $sesiRepo,
        private PemutaranAudioSesiRepositoryInterface $pemutaranAudioRepo,
        private SertifikatRepositoryInterface $sertifikatRepo,
        private LayananSertifikat $layananSertifikat,
        private DetektorPerangkat $detektorPerangkat,
    ) {}

    public function tersedia(): Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();
        $programStudiId = $pengguna->loadMissing('profilPeserta')->profilPeserta?->program_studi_id;

        return Inertia::render('Ujian/Tersedia/index', [
            'ujian' => $this->layananPelaksanaan->daftarTryoutTersediaDenganAset($programStudiId),
        ]);
    }

    public function riwayat(FilterRiwayatUjianRequest $request): Response
    {
        $tervalidasi = $request->validated();
        $tab = $tervalidasi['tab'] ?? 'resmi';

        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        return Inertia::render('Profil/RiwayatUjian/index', [
            'sesiUjian' => $this->sesiRepo->paginateRiwayatUntukPengguna(
                penggunaId: $pengguna->id,
                mode: $tab === 'tryout' ? ModeUjian::TRYOUT : ModeUjian::OFFICIAL,
                pencarian: $tervalidasi['q'] ?? null,
                perHalaman: (int) ($tervalidasi['per_page'] ?? 10),
            ),
            'filters' => [
                'tab' => $tab,
            ],
        ]);
    }

    public function hasil(SesiUjian $sesiUjian): Response|RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        $sesi = $this->sesiRepo->temukanHasilUntukPengguna($sesiUjian->id, $pengguna->id);

        abort_if($sesi === null, 404);

        if ($sesi->hasilTidakSah()) {
            return to_route('ujian.riwayat')
                ->with('error', 'Hasil ujian ini dinyatakan tidak sah.');
        }

        if ($sesi->status !== StatusSesi::SUBMITTED) {
            return to_route('ujian.riwayat')
                ->with('error', 'Hasil ujian belum tersedia.');
        }

        return Inertia::render('Ujian/Hasil/index', [
            ...$this->layananHasil->dataRekap($sesi),
            'backUrl' => route('ujian.riwayat'),
            'backLabel' => 'Riwayat Ujian',
        ]);
    }

    public function jadwal(FilterJadwalUjianRequest $request): Response
    {
        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        return Inertia::render('Ujian/Jadwal/index', [
            ...$this->layananPendaftaran->dataJadwal($pengguna, $request->validated()),
        ]);
    }

    public function sertifikat(): Response
    {
        return Inertia::render('Ujian/Sertifikat/index', [
            'sertifikat' => $this->layananSertifikat->daftarUntukPengguna((string) auth()->id()),
        ]);
    }

    public function detailSertifikat(Sertifikat $sertifikat): Response
    {
        $sertifikat = $this->sertifikatRepo->temukanDenganRelasi($sertifikat->id);

        abort_if(
            $sertifikat === null
            || $sertifikat->sesiUjian->pengguna_id !== auth()->id(),
            404,
        );

        return Inertia::render('Ujian/Sertifikat/Detail', [
            'sertifikat' => $this->layananSertifikat->dataTampilan($sertifikat),
            'backUrl' => route('ujian.sertifikat'),
        ]);
    }

    public function pemeriksaanAwal(SlotUjian $slotUjian): Response|RedirectResponse
    {
        $slotUjian->load(['periodeUjian.ujian.programTes', 'periodeUjian.ujian.programStudi']);

        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        $sesiAktif = $this->sesiRepo->temukanSesiAktif($pengguna->id);

        if ($sesiAktif !== null) {
            if ($sesiAktif->slot_ujian_id === $slotUjian->id) {
                return to_route('ujian.kerjakan', $sesiAktif->id)
                    ->with('info', 'Melanjutkan sesi ujian yang sedang berjalan.');
            }

            return to_route('ujian.jadwal')
                ->with('error', 'Selesaikan sesi ujian yang sedang berjalan terlebih dahulu.');
        }

        try {
            $this->layananPendaftaran->pastikanBolehMulai($pengguna, $slotUjian);
        } catch (PesanPenggunaException $exception) {
            return to_route('ujian.jadwal')->with('error', $exception->getMessage());
        }

        return Inertia::render('Ujian/PemeriksaanAwal/index', [
            'slotUjian' => $slotUjian,
            'asetUjian' => $this->layananPelaksanaan->daftarAsetUjian($slotUjian->periodeUjian->ujian),
        ]);
    }

    public function asetTryout(Ujian $ujian): JsonResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = auth()->user();

        try {
            $aset = $this->layananPelaksanaan->daftarAsetTryout($pengguna, $ujian->id);
        } catch (PesanPenggunaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['aset' => $aset]);
    }

    public function mulaiTryout(Ujian $ujian): RedirectResponse
    {
        try {
            $hasil = $this->mulaiSesi->mulaiTryout(
                penggunaId: auth()->id(),
                ujianId: $ujian->id,
            );
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('ujian.kerjakan', ['sesiUjian' => $hasil->sesiId]);
    }

    public function mulai(Request $request, SlotUjian $slotUjian): RedirectResponse
    {
        $request->validate([
            'platform_perangkat' => ['nullable', 'string', 'max:50'],
            'max_touch_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'swafoto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('image.max_kb'),
                BatasUnggahan::aturanDimensi(),
            ],
        ], [
            'swafoto.dimensions' => BatasUnggahan::pesanDimensi(),
        ]);

        $jenisPerangkat = $this->detektorPerangkat->jenis($request);

        if ($jenisPerangkat !== 'desktop') {
            return back()->with('error', 'Ujian resmi hanya dapat dikerjakan dari laptop atau komputer. HP dan tablet tidak diperbolehkan.');
        }

        try {
            $hasil = $this->mulaiSesi->execute(
                penggunaId: auth()->id(),
                slotUjianId: $slotUjian->id,
                jenisPerangkat: $jenisPerangkat,
                agenPenggunaPerangkat: (string) ($request->userAgent() ?? ''),
                swafoto: $request->file('swafoto'),
            );
        } catch (PesanPenggunaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return to_route('ujian.kerjakan', ['sesiUjian' => $hasil->sesiId]);
    }

    public function kerjakan(SesiUjian $sesiUjian): Response|RedirectResponse
    {
        $hasilWaktu = $this->layananWaktu->proses($sesiUjian);
        $sesiTerkini = $sesiUjian->fresh();

        if ($hasilWaktu->diserahkan || $sesiTerkini?->status === StatusSesi::SUBMITTED) {
            return to_route('dasbor')->with('success', $hasilWaktu->pesan ?? 'Ujian telah selesai dan dinilai.');
        }

        if (! $hasilWaktu->sesiAktif()
            || $sesiTerkini === null
            || $sesiTerkini->status !== StatusSesi::IN_PROGRESS) {
            $pesan = $sesiTerkini?->status === StatusSesi::TERMINATED
                ? 'Sesi ujian dihentikan oleh pengawas.'
                    .(filled($sesiTerkini->alasan_penghentian)
                        ? ' Alasan: '.$sesiTerkini->alasan_penghentian
                        : '')
                : 'Sesi ujian sudah tidak aktif.';

            return to_route('dasbor')->with('error', $pesan);
        }

        $sesi = $sesiUjian->refresh()->load([
            'pengguna:id,name',
            'jawaban.soal',
            'partUjianAktif.section',
            'ujian.partUjian',
            'slotUjian.periodeUjian.ujian',
        ]);

        $sesi->jawaban->each(function ($jawaban) {
            $jawaban->soal->makeHidden('kunci_jawaban');
        });

        return Inertia::render('Ujian/Kerjakan/index', [
            'sesiUjian' => $sesi,
            'soalBank' => $this->layananPelaksanaan->soalUntukSesi($sesi),
            'ringkasanSoal' => $this->layananPelaksanaan->ringkasanSoalUntukSesi($sesi),
            'audioTerputar' => $this->pemutaranAudioRepo->materiIdsUntukSesi($sesi->id),
            'waktu' => $hasilWaktu->waktu->keArray(),
        ]);
    }

    public function putarAudio(SesiUjian $sesiUjian, MateriSoal $materiSoal): JsonResponse
    {
        $hasil = $this->mulaiPemutaranAudio->execute($sesiUjian, $materiSoal->id);

        if (! $hasil->bolehDiputar) {
            return response()->json([
                'message' => 'Audio hanya dapat diputar 1 kali.',
                'boleh_diputar' => false,
                'sudah_diputar' => true,
            ], 409);
        }

        return response()->json([
            'boleh_diputar' => true,
            'sudah_diputar' => false,
        ]);
    }

    public function simpanJawaban(Request $request, SesiUjian $sesiUjian): JsonResponse
    {
        $tervalidasi = $request->validate([
            'soal_id' => ['required', 'exists:soal,id'],
            'teks_jawaban' => ['nullable', 'string'],
        ]);

        $this->simpanJawaban->execute(
            sesi: $sesiUjian,
            soalId: $tervalidasi['soal_id'],
            jawaban: $tervalidasi['teks_jawaban'] ?? null,
        );

        return response()->json(['status' => 'saved', 'timestamp' => now()->toIso8601String()]);
    }

    public function selesaikanPart(SesiUjian $sesiUjian): JsonResponse
    {
        $hasil = $this->selesaikanPart->execute($sesiUjian);

        return $this->responsWaktu($hasil, $sesiUjian);
    }

    public function selesaikanSection(Request $request, SesiUjian $sesiUjian): JsonResponse
    {
        $tervalidasi = $request->validate([
            'part_ujian_id' => ['required', 'uuid', 'exists:part_ujian,id'],
        ]);

        $hasil = $this->layananWaktu->selesaikanSection(
            $sesiUjian,
            $tervalidasi['part_ujian_id'],
        );

        return $this->responsWaktu($hasil, $sesiUjian);
    }

    public function serahkan(SesiUjian $sesiUjian): RedirectResponse
    {
        $sesiTerkini = $sesiUjian->fresh();

        if ($sesiTerkini?->status === StatusSesi::SUBMITTED) {
            return to_route('ujian.hasil', $sesiUjian->id)
                ->with('success', 'Ujian sudah disubmit sebelumnya.');
        }

        try {
            $this->serahkanUjian->execute($sesiUjian->id);
        } catch (PesanPenggunaException $e) {
            $sesiTerkini = $sesiUjian->fresh();

            if ($sesiTerkini?->status === StatusSesi::SUBMITTED) {
                return to_route('ujian.hasil', $sesiUjian->id)
                    ->with('success', 'Ujian sudah disubmit sebelumnya.');
            }

            return back()->with('error', $e->getMessage());
        }

        return to_route('ujian.hasil', $sesiUjian->id)
            ->with('success', 'Ujian berhasil dikumpulkan.');
    }

    public function keluarTryout(SesiUjian $sesiUjian): RedirectResponse
    {
        try {
            $this->tinggalkanTryout->execute($sesiUjian->id);
        } catch (PesanPenggunaException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return to_route('ujian.tersedia')
            ->with('success', 'Kamu telah keluar dari tryout.');
    }

    public function keaktifan(SesiUjian $sesiUjian): JsonResponse
    {
        $hasil = $this->keaktifan->execute($sesiUjian->id);

        return $this->responsWaktu($hasil, $sesiUjian);
    }

    public function catatPelanggaran(Request $request, SesiUjian $sesiUjian): JsonResponse
    {
        $tervalidasi = $request->validate([
            'jenis' => ['required', Rule::enum(JenisPelanggaran::class)],
        ]);

        $hasil = $this->catatPelanggaran->execute(
            sesiId: $sesiUjian->id,
            jenis: $tervalidasi['jenis'],
        );

        return response()->json([
            'jumlah_pelanggaran' => $hasil->jumlahPelanggaran,
            'batas_pelanggaran' => $sesiUjian->batasPelanggaranMaksimum(),
            'sesi_aktif' => $hasil->sesiAktif,
            'batas_dilewati' => $hasil->batasDilewati,
            'ditandai' => $hasil->ditandai,
            'peringatan' => $hasil->sesiAktif && ! $hasil->dihentikan,
            ...$this->dataPenghentian($sesiUjian->fresh()),
        ]);
    }

    private function responsWaktu(HasilWaktuUjian $hasil, ?SesiUjian $sesiUjian = null): JsonResponse
    {
        $data = $hasil->keArray();

        if ($hasil->diserahkan) {
            $data['redirect'] = $sesiUjian !== null
                ? route('ujian.hasil', $sesiUjian->id)
                : route('dasbor');
        }

        if ($sesiUjian !== null) {
            $sesiTerkini = $sesiUjian->fresh();

            if ($sesiTerkini?->status === StatusSesi::TERMINATED) {
                $data = [
                    ...$data,
                    ...$this->dataPenghentian($sesiTerkini),
                ];
            }
        }

        return response()->json($data);
    }

    /**
     * @return array{dihentikan: bool, status_sesi: string|null, alasan_penghentian: string|null}
     */
    private function dataPenghentian(?SesiUjian $sesiUjian): array
    {
        $dihentikan = $sesiUjian !== null && $sesiUjian->status === StatusSesi::TERMINATED;

        return [
            'dihentikan' => $dihentikan,
            'status_sesi' => $sesiUjian?->status->value,
            'alasan_penghentian' => $dihentikan ? $sesiUjian->alasan_penghentian : null,
        ];
    }
}
