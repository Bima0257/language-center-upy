<?php

namespace Database\Seeders;

use App\Enums\JenisSection;
use App\Models\BankSoal;
use App\Models\PartSoal;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Soal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SoalEptSeeder extends Seeder
{
    private const AUDIO_LOKASI = 'assets/audio/demo.mp3';

    private const GAMBAR_LOKASI = 'assets/image/default/4.png';

    public function run(): void
    {
        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $listening = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::LISTENING->value)
            ->firstOrFail();
        $reading = Section::where('program_tes_id', $ept->id)
            ->where('system_key', JenisSection::READING->value)
            ->firstOrFail();
        $data = require database_path('seeders/data/ept_questions.php');
        $judulBergambar = $this->judulMateriBergambar($data);
        $audioUkuran = $this->pastikanAudioDemo();
        $gambarUkuran = $judulBergambar === [] ? null : $this->pastikanGambarDefault();

        foreach (['Bank Soal Ujian Resmi', 'Bank Soal Ujian Tryout'] as $namaBank) {
            $bank = BankSoal::where('program_tes_id', $ept->id)
                ->where('nama', $namaBank)
                ->firstOrFail();

            if (Soal::where('bank_soal_id', $bank->id)->exists()) {
                $this->selaraskanMediaAudio($bank, $audioUkuran);
                $this->selaraskanMediaGambar($bank, $judulBergambar, $gambarUkuran);
                $this->command->info("SoalEptSeeder dilewati — soal {$namaBank} sudah ada, media audio dan gambar diselaraskan.");

                continue;
            }

            $this->seedBank($bank, $listening, $reading, $data, $audioUkuran, $gambarUkuran);
        }

        $this->command->info('Soal EPT berhasil dibuat: 2 bank × 50 Listening dan 50 Reading.');
    }

    private function pastikanAudioDemo(): ?int
    {
        $sumber = public_path(self::AUDIO_LOKASI);

        if (! is_file($sumber)) {
            $this->command->warn('SoalEptSeeder: berkas audio demo tidak ditemukan di '.$sumber.'.');

            return null;
        }

        $disk = Storage::disk('public');
        $ukuranSumber = (int) filesize($sumber);

        if (! $disk->exists(self::AUDIO_LOKASI) || $disk->size(self::AUDIO_LOKASI) !== $ukuranSumber) {
            $disk->put(self::AUDIO_LOKASI, file_get_contents($sumber));
        }

        return (int) $disk->size(self::AUDIO_LOKASI);
    }

    private function pastikanGambarDefault(): ?int
    {
        $sumber = public_path(self::GAMBAR_LOKASI);

        if (! is_file($sumber)) {
            $this->command->warn('SoalEptSeeder: berkas gambar default tidak ditemukan di '.$sumber.'.');

            return null;
        }

        $disk = Storage::disk('public');
        $ukuranSumber = (int) filesize($sumber);

        if (! $disk->exists(self::GAMBAR_LOKASI) || $disk->size(self::GAMBAR_LOKASI) !== $ukuranSumber) {
            $disk->put(self::GAMBAR_LOKASI, file_get_contents($sumber));
        }

        return (int) $disk->size(self::GAMBAR_LOKASI);
    }

    private function selaraskanMediaAudio(BankSoal $bank, ?int $audioUkuran): void
    {
        DB::table('media_materi_soal')
            ->whereIn(
                'materi_soal_id',
                DB::table('materi_soal')->select('id')->where('bank_soal_id', $bank->id),
            )
            ->where('jenis_media', 'audio')
            ->update([
                'lokasi_berkas' => self::AUDIO_LOKASI,
                'nama_asli' => 'demo.mp3',
                'tipe_mime' => 'audio/mpeg',
                'ukuran_bita' => $audioUkuran,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function judulMateriBergambar(array $data): array
    {
        $judul = [];

        foreach ($data['reading_passages'] ?? [] as $passage) {
            if (! empty($passage['gambar'])) {
                $judul[] = (string) $passage['judul'];
            }
        }

        foreach ($data['listening_short'] ?? [] as $index => $item) {
            if (! empty($item['gambar'])) {
                $judul[] = 'Short Conversation '.((int) $index + 1);
            }
        }

        foreach ($data['listening_conversations'] ?? [] as $conversation) {
            if (! empty($conversation['gambar'])) {
                $judul[] = (string) $conversation['judul'];
            }
        }

        foreach ($data['listening_talks'] ?? [] as $talk) {
            if (! empty($talk['gambar'])) {
                $judul[] = (string) $talk['judul'];
            }
        }

        return array_values(array_unique($judul));
    }

    /**
     * @param  array<int, string>  $judulBergambar
     */
    private function selaraskanMediaGambar(BankSoal $bank, array $judulBergambar, ?int $gambarUkuran): void
    {
        $materiIds = DB::table('materi_soal')
            ->where('bank_soal_id', $bank->id)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        if ($materiIds === []) {
            return;
        }

        $materiTargetIds = $judulBergambar === []
            ? []
            : DB::table('materi_soal')
                ->where('bank_soal_id', $bank->id)
                ->whereIn('judul', $judulBergambar)
                ->pluck('id')
                ->map(fn (mixed $id): string => (string) $id)
                ->all();

        $queryGambarLama = DB::table('media_materi_soal')
            ->whereIn('materi_soal_id', $materiIds)
            ->where('jenis_media', 'image');

        if ($materiTargetIds === []) {
            $queryGambarLama->delete();
        } else {
            $queryGambarLama->whereNotIn('materi_soal_id', $materiTargetIds)->delete();
        }

        if ($materiTargetIds === []) {
            return;
        }

        $waktu = now();
        $atribut = [
            'lokasi_berkas' => self::GAMBAR_LOKASI,
            'nama_asli' => '4.png',
            'tipe_mime' => 'image/png',
            'ukuran_bita' => $gambarUkuran,
            'durasi_detik' => null,
            'urutan' => 2,
            'updated_at' => $waktu,
        ];

        DB::table('media_materi_soal')
            ->whereIn('materi_soal_id', $materiTargetIds)
            ->where('jenis_media', 'image')
            ->update($atribut);

        $materiDenganGambar = DB::table('media_materi_soal')
            ->whereIn('materi_soal_id', $materiTargetIds)
            ->where('jenis_media', 'image')
            ->pluck('materi_soal_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $barisBaru = [];

        foreach (array_values(array_diff($materiTargetIds, $materiDenganGambar)) as $materiId) {
            $barisBaru[] = [
                'id' => (string) Str::uuid(),
                'materi_soal_id' => $materiId,
                'jenis_media' => 'image',
                ...$atribut,
                'created_at' => $waktu,
            ];
        }

        if ($barisBaru !== []) {
            DB::table('media_materi_soal')->insert($barisBaru);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedBank(
        BankSoal $bank,
        Section $listening,
        Section $reading,
        array $data,
        ?int $audioUkuran,
        ?int $gambarUkuran,
    ): void {
        $partSoal = PartSoal::where('bank_soal_id', $bank->id)->get();

        $part = function (string $sectionId, int $urutan) use ($partSoal): string {
            $hasil = $partSoal->first(
                fn (PartSoal $item): bool => $item->section_id === $sectionId
                    && (int) $item->urutan === $urutan,
            );

            if ($hasil === null) {
                throw new \RuntimeException("Part soal urutan {$urutan} pada section {$sectionId} tidak ditemukan.");
            }

            return $hasil->id;
        };

        $waktu = now();
        $audioLokasi = self::AUDIO_LOKASI;
        $gambarLokasi = self::GAMBAR_LOKASI;

        $materiRows = [];
        $mediaRows = [];
        $soalRows = [];

        $urutanMateri = 1;
        $urutanMembaca = 1;
        $urutanMenyimak = 1;

        $partMembacaPassage = $part($reading->id, 1);
        $partMembacaIndividual = $part($reading->id, 2);
        $partMenyimakIndividu = $part($listening->id, 1);
        $partMenyimakPercakapan = $part($listening->id, 2);
        $partMenyimakTalk = $part($listening->id, 3);

        $buatMateri = function (string $judul, ?string $isiTeks, bool $denganAudio, bool $denganGambar = false) use (
            &$materiRows,
            &$mediaRows,
            &$urutanMateri,
            $bank,
            $waktu,
            $audioLokasi,
            $audioUkuran,
            $gambarLokasi,
            $gambarUkuran,
        ): string {
            $materiId = (string) Str::uuid();

            $materiRows[] = [
                'id' => $materiId,
                'bank_soal_id' => $bank->id,
                'judul' => $judul,
                'isi_teks' => $isiTeks,
                'urutan' => $urutanMateri++,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];

            if ($denganAudio) {
                $mediaRows[] = [
                    'id' => (string) Str::uuid(),
                    'materi_soal_id' => $materiId,
                    'jenis_media' => 'audio',
                    'lokasi_berkas' => $audioLokasi,
                    'nama_asli' => 'demo.mp3',
                    'tipe_mime' => 'audio/mpeg',
                    'ukuran_bita' => $audioUkuran,
                    'durasi_detik' => null,
                    'urutan' => 1,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ];
            }

            if ($denganGambar) {
                $mediaRows[] = [
                    'id' => (string) Str::uuid(),
                    'materi_soal_id' => $materiId,
                    'jenis_media' => 'image',
                    'lokasi_berkas' => $gambarLokasi,
                    'nama_asli' => '4.png',
                    'tipe_mime' => 'image/png',
                    'ukuran_bita' => $gambarUkuran,
                    'durasi_detik' => null,
                    'urutan' => 2,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ];
            }

            return $materiId;
        };

        $buatSoal = function (
            array $item,
            string $sectionId,
            ?string $materiSoalId,
            string $partSoalId,
            int $urutan,
        ) use (&$soalRows, $bank, $waktu): void {
            $soalRows[] = [
                'id' => (string) Str::uuid(),
                'bank_soal_id' => $bank->id,
                'materi_soal_id' => $materiSoalId,
                'section_id' => $sectionId,
                'part_soal_id' => $partSoalId,
                'teks_soal' => $item['q'],
                'pilihan_a' => $item['a'],
                'pilihan_b' => $item['b'],
                'pilihan_c' => $item['c'],
                'pilihan_d' => $item['d'],
                'kunci_jawaban' => $item['k'],
                'urutan' => $urutan,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        };

        foreach ($data['reading_passages'] as $passage) {
            $materiId = $buatMateri(
                $passage['judul'],
                $passage['isi_teks'],
                false,
                ! empty($passage['gambar']),
            );

            foreach ($passage['soal'] as $item) {
                $buatSoal($item, $reading->id, $materiId, $partMembacaPassage, $urutanMembaca++);
            }
        }

        foreach ($data['reading_individual'] as $item) {
            $buatSoal($item, $reading->id, null, $partMembacaIndividual, $urutanMembaca++);
        }

        foreach ($data['listening_short'] as $index => $item) {
            $materiId = $buatMateri(
                'Short Conversation '.($index + 1),
                null,
                true,
                ! empty($item['gambar']),
            );
            $buatSoal($item, $listening->id, $materiId, $partMenyimakIndividu, $urutanMenyimak++);
        }

        foreach ($data['listening_conversations'] as $conversation) {
            $materiId = $buatMateri(
                $conversation['judul'],
                null,
                true,
                ! empty($conversation['gambar']),
            );

            foreach ($conversation['soal'] as $item) {
                $buatSoal($item, $listening->id, $materiId, $partMenyimakPercakapan, $urutanMenyimak++);
            }
        }

        foreach ($data['listening_talks'] as $talk) {
            $materiId = $buatMateri(
                $talk['judul'],
                null,
                true,
                ! empty($talk['gambar']),
            );

            foreach ($talk['soal'] as $item) {
                $buatSoal($item, $listening->id, $materiId, $partMenyimakTalk, $urutanMenyimak++);
            }
        }

        DB::table('materi_soal')->insert($materiRows);
        DB::table('media_materi_soal')->insert($mediaRows);
        DB::table('soal')->insert($soalRows);
    }
}
