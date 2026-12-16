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
        $audioUkuran = $this->pastikanAudioDemo();

        foreach (['Bank Soal Ujian Resmi', 'Bank Soal Ujian Tryout'] as $namaBank) {
            $bank = BankSoal::where('program_tes_id', $ept->id)
                ->where('nama', $namaBank)
                ->firstOrFail();

            if (Soal::where('bank_soal_id', $bank->id)->exists()) {
                $this->selaraskanMediaAudio($bank, $audioUkuran);
                $this->command->info("SoalEptSeeder dilewati — soal {$namaBank} sudah ada, media audio diselaraskan.");

                continue;
            }

            $this->seedBank($bank, $listening, $reading, $data, $audioUkuran);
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
     */
    private function seedBank(
        BankSoal $bank,
        Section $listening,
        Section $reading,
        array $data,
        ?int $audioUkuran,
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

        $buatMateri = function (string $judul, ?string $isiTeks, bool $denganAudio) use (
            &$materiRows,
            &$mediaRows,
            &$urutanMateri,
            $bank,
            $waktu,
            $audioLokasi,
            $audioUkuran,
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
            $materiId = $buatMateri($passage['judul'], $passage['isi_teks'], false);

            foreach ($passage['soal'] as $item) {
                $buatSoal($item, $reading->id, $materiId, $partMembacaPassage, $urutanMembaca++);
            }
        }

        foreach ($data['reading_individual'] as $item) {
            $buatSoal($item, $reading->id, null, $partMembacaIndividual, $urutanMembaca++);
        }

        foreach ($data['listening_short'] as $index => $item) {
            $materiId = $buatMateri('Short Conversation '.($index + 1), null, true);
            $buatSoal($item, $listening->id, $materiId, $partMenyimakIndividu, $urutanMenyimak++);
        }

        foreach ($data['listening_conversations'] as $conversation) {
            $materiId = $buatMateri($conversation['judul'], null, true);

            foreach ($conversation['soal'] as $item) {
                $buatSoal($item, $listening->id, $materiId, $partMenyimakPercakapan, $urutanMenyimak++);
            }
        }

        foreach ($data['listening_talks'] as $talk) {
            $materiId = $buatMateri($talk['judul'], null, true);

            foreach ($talk['soal'] as $item) {
                $buatSoal($item, $listening->id, $materiId, $partMenyimakTalk, $urutanMenyimak++);
            }
        }

        DB::table('materi_soal')->insert($materiRows);
        DB::table('media_materi_soal')->insert($mediaRows);
        DB::table('soal')->insert($soalRows);
    }
}
