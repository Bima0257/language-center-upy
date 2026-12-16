<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Ujian;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\Ujian\Services\LayananSoal;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PratinjauController extends Controller
{
    public function __construct(
        private LayananSoal $layananSoal,
        private IdentityContract $identity,
    ) {}

    /**
     * Layout ujian pratinjau: kode section => [[nama part, jumlah soal], ...]
     * Soal mandiri ditempatkan di Reading Part 1.
     */
    private const PREVIEW_LAYOUT = [
        'listening' => [
            ['nama' => 'Part 1', 'jumlahSoal' => 10],
            ['nama' => 'Part 2', 'jumlahSoal' => 8],
            ['nama' => 'Part 3', 'jumlahSoal' => 7],
        ],
        'reading' => [
            ['nama' => 'Part 1', 'jumlahSoal' => 12, 'mandiri' => 3],
            ['nama' => 'Part 2', 'jumlahSoal' => 13],
        ],
    ];

    private const SECTION_META = [
        'listening' => [
            'urutan' => 1,
            'nama' => 'Listening',
            'durasi_menit' => 45,
            'deskripsi' => '<p>In the Listening test, you will be asked to demonstrate how well you understand spoken English. The entire Listening test will last approximately 45 minutes. There are four parts, and directions are given for each part. You must mark your answers on the separate answer sheet. Do not write your answers in your test book.</p>',
            'petunjuk_pengerjaan' => '<p>Kerjakan bagian Listening secara berurutan. Audio diputar sesuai petunjuk setiap part. Pilih satu jawaban terbaik dari empat pilihan (A–D).</p>',
        ],
        'reading' => [
            'urutan' => 2,
            'nama' => 'Reading',
            'durasi_menit' => 75,
            'deskripsi' => '<p>Dalam part Reading, Anda akan membaca beberapa bacaan akademik dan menjawab pertanyaan berdasarkan isi bacaan. Bacalah setiap bacaan dengan cermat sebelum menjawab. Sebagian soal bersifat stand alone dan tidak terkait dengan bacaan mana pun.</p>',
            'petunjuk_pengerjaan' => '<p>Kerjakan bagian Reading sesuai urutan part. Perhatikan batas waktu section dan jawab semua soal sebelum section berakhir.</p>',
        ],
    ];

    private const PART_DIRECTIONS = [
        'listening' => [
            'Part 1' => '<p><strong>Short Conversations.</strong> Pada part ini Anda akan mendengar percakapan pendek antara dua pembicara. Setiap percakapan diikuti satu pertanyaan. Putar audio, lalu pilih jawaban terbaik dari empat pilihan (A–D).</p>',
            'Part 2' => '<p><strong>Long Conversations.</strong> Pada part ini Anda akan mendengar percakapan panjang. Setiap percakapan diikuti beberapa pertanyaan. Jawablah berdasarkan apa yang Anda dengar.</p>',
            'Part 3' => '<p><strong>Lectures.</strong> Pada part ini Anda akan mendengar ceramah akademik. Setiap ceramah diikuti beberapa pertanyaan. Catat poin-poin penting saat mendengarkan.</p>',
        ],
        'reading' => [
            'Part 1' => '<p>Bacalah bacaan berikut dengan saksama, kemudian jawablah pertanyaan yang tersedia. Beberapa soal bersifat <strong>stand alone</strong> (tidak memerlukan bacaan). Pilih satu jawaban terbaik dari empat pilihan (A–D).</p>',
            'Part 2' => '<p>Bacalah bacaan berikut dengan saksama, kemudian jawablah pertanyaan yang tersedia. Pilih satu jawaban terbaik dari empat pilihan (A–D).</p>',
        ],
    ];

    private const READING_PASSAGES = [
        ['judul' => 'The History of Solar Energy', 'topik' => 'solar energy'],
        ['judul' => 'The Industrial Revolution', 'topik' => 'industrialization'],
    ];

    private const LISTENING_TITLES = [
        'Part 1' => 'Short Conversation',
        'Part 2' => 'Long Conversation: Campus Life',
        'Part 3' => 'Lecture: Marine Biology',
    ];

    private const READING_QUESTIONS = [
        ['q' => 'What is the main topic of the passage?', 'a' => 'The development of modern technology', 'b' => 'The historical background of the topic discussed', 'c' => 'A comparison between two ancient civilizations', 'd' => 'The biography of a famous scientist'],
        ['q' => 'According to paragraph 2, which factor contributed most to the change?', 'a' => 'Economic pressure from foreign markets', 'b' => 'Technological innovation and new machinery', 'c' => 'Government restrictions on trade', 'd' => 'The decline of urban populations'],
        ['q' => 'The word "significant" in paragraph 3 is closest in meaning to', 'a' => 'slight', 'b' => 'considerable', 'c' => 'temporary', 'd' => 'accidental'],
        ['q' => 'Which of the following is NOT mentioned in the passage?', 'a' => 'The origin of the movement', 'b' => 'Its impact on society', 'c' => 'The cost of implementation', 'd' => 'Opposition from certain groups'],
        ['q' => 'What can be inferred about the subject of the passage?', 'a' => 'It disappeared shortly after it emerged', 'b' => 'It influenced later developments', 'c' => 'It was limited to one country', 'd' => 'It had no economic significance'],
    ];

    private const STANDALONE_QUESTIONS = [
        ['q' => 'Choose the word that best completes the sentence: "The results of the experiment were ___ to interpret."', 'a' => 'difficulty', 'b' => 'difficulties', 'c' => 'difficult', 'd' => 'difficultly'],
        ['q' => 'Select the option with the correct word order.', 'a' => 'She often goes to the library after class.', 'b' => 'Often she the library goes to after class.', 'c' => 'She goes often the library to after class.', 'd' => 'After class she to the library often goes.'],
        ['q' => 'Which sentence uses the passive voice correctly?', 'a' => 'The bridge was built in 1932.', 'b' => 'The bridge was building in 1932.', 'c' => 'The bridge is build in 1932.', 'd' => 'The bridge has build in 1932.'],
    ];

    private const LISTENING_QUESTIONS = [
        ['q' => 'What does the man mean?', 'a' => 'He has finished his assignment', 'b' => 'He needs more time for his assignment', 'c' => 'He lost his assignment file', 'd' => 'He forgot about the assignment'],
        ['q' => 'Where does this conversation most likely take place?', 'a' => 'In a bookstore', 'b' => 'In a classroom', 'c' => 'In a restaurant', 'd' => 'In a hospital'],
        ['q' => 'What is the woman\'s problem?', 'a' => 'She cannot find her classroom', 'b' => 'Her registration was delayed', 'c' => 'She missed an important deadline', 'd' => 'Her laptop stopped working'],
        ['q' => 'What does the professor mainly discuss?', 'a' => 'The migration patterns of coral species', 'b' => 'The relationship between coral reefs and their environment', 'c' => 'Methods for deep-sea exploration', 'd' => 'The history of marine biology research'],
        ['q' => 'According to the lecture, what causes coral bleaching?', 'a' => 'The loss of symbiotic algae due to warm water', 'b' => 'An increase in marine predators', 'c' => 'Pollution from coastal cities only', 'd' => 'Excessive fishing activity'],
    ];

    public function pratinjauPengerjaan(Request $request)
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        if ($request->filled('bank_soal_id')) {
            abort_unless(
                $this->identity->userHasPermission($pengguna, 'pustaka-soal.daftar'),
                403,
            );

            $bankSoalId = (string) $request->query('bank_soal_id');
            $programTesId = $request->filled('program_tes_id')
                ? (string) $request->query('program_tes_id')
                : null;
            $soalId = $request->filled('soal_id')
                ? (string) $request->query('soal_id')
                : null;

            return Inertia::render('Ujian/PratinjauPengerjaan/index', [
                ...$this->layananSoal->dataPratinjauBank(
                    $bankSoalId,
                    $programTesId,
                    $pengguna->name,
                    $soalId,
                ),
                'manageUrl' => route('pustaka-soal.daftar', ['bank_soal_id' => $bankSoalId]),
                'showAnswerKey' => true,
            ]);
        }

        $ujian = Ujian::where('judul', 'TOEFL iBT Try Out 1')->first();

        $session = null;

        if ($ujian) {
            $session = SesiUjian::where('status', 'in_progress')
                ->where('pengguna_id', $pengguna->id)
                ->with(['slotUjian.periodeUjian.ujian.partUjian', 'jawaban.soal', 'partUjianAktif.section'])
                ->first();

            if ($session) {
                $session->jawaban->each(function ($jawaban) {
                    $jawaban->soal->makeHidden('kunci_jawaban');
                });
            }
        }

        if (! $session) {
            $partUjian = $ujian?->partUjian()->with('section')->first();

            $session = new \stdClass;
            $session->id = 0;
            $session->status = 'preview';
            $session->pengguna = (object) ['name' => $pengguna->name];
            $session->dimulai_pada = now()->subMinutes(25)->toIso8601String();
            $session->jumlah_pelanggaran = 0;
            $session->jawaban = collect();
            $session->partUjianAktif = $partUjian;
            $session->slotUjian = (object) [
                'periodeUjian' => (object) [
                    'ujian' => $ujian ? (object) [
                        'durasi_menit' => $ujian->durasi_menit ?? 71,
                    ] : null,
                ],
            ];
        }

        $total = max(10, min(100, (int) $request->query('soal', 50)));

        [$overview, $blocks] = $this->buildSyntheticFlow($ujian, $total);

        return Inertia::render('Ujian/PratinjauPengerjaan/index', [
            'sesiUjian' => $session,
            'overview' => $overview,
            'blocks' => $blocks,
        ]);
    }

    private function buildSyntheticFlow(?Ujian $ujian, int $total): array
    {
        $layout = $this->scaledLayout($total);

        $blocks = [];
        $startNumber = 1;

        foreach ($layout as $sectionCode => $parts) {
            $meta = self::SECTION_META[$sectionCode];

            foreach ($parts as $index => $partConfig) {
                $partName = $partConfig['nama'];
                $count = $partConfig['jumlahSoal'];
                $passage = $this->makePassage($sectionCode, $partName, $index);
                $soal = [];
                $soalMandiri = $partConfig['mandiri'] ?? 0;

                if ($soalMandiri > 0) {
                    // Soal berbasis materi lebih dulu, soal mandiri ditaruh di akhir part.
                    $jumlahSoalMateri = $count - $soalMandiri;

                    for ($i = 0; $i < $jumlahSoalMateri; $i++) {
                        $soal[] = $this->makeQuestion($sectionCode, "{$startNumber}", $passage, $i, false);
                        $startNumber++;
                    }

                    for ($i = 0; $i < $soalMandiri; $i++) {
                        $soal[] = $this->makeQuestion($sectionCode, "{$startNumber}", null, $i, true);
                        $startNumber++;
                    }
                } else {
                    for ($i = 0; $i < $count; $i++) {
                        $soal[] = $this->makeQuestion($sectionCode, "{$startNumber}", $passage, $i, false);
                        $startNumber++;
                    }
                }

                $directions = self::PART_DIRECTIONS[$sectionCode][$partName]
                    ?? '<p>Pilih satu jawaban terbaik dari empat pilihan (A–D).</p>';

                $blocks[] = [
                    'nomorMulai' => 0,
                    'jumlahSoal' => count($soal),
                    'materi' => $sectionCode === 'listening' ? 'audio' : 'text',
                    'section' => [
                        'kode' => $sectionCode,
                        'nama' => $meta['nama'],
                        'deskripsi' => $meta['deskripsi'],
                        'petunjuk_pengerjaan' => $meta['petunjuk_pengerjaan'],
                        'durasi_menit' => $meta['durasi_menit'],
                    ],
                    'partSoal' => [
                        'nama' => $partName,
                        'petunjuk' => $directions,
                    ],
                    'soal' => $soal,
                ];
            }
        }

        // startNumber global dihitung ulang agar konsisten
        $runningStart = 1;

        foreach ($blocks as &$block) {
            foreach ($block['soal'] as &$soal) {
                $soal['nomor_global'] = $runningStart++;
            }
            unset($soal);

            $block['nomorMulai'] = $block['soal'][0]['nomor_global'];
        }
        unset($block);

        $overview = [
            'judulUjian' => $ujian->judul ?? 'Pratinjau Ujian',
            'durasiMenit' => $ujian->durasi_menit ?? 71,
            'jumlahSoal' => $startNumber - 1,
            'section' => collect($blocks)
                ->groupBy(fn ($b) => $b['section']['kode'])
                ->map(fn ($items, $code) => [
                    'kode' => $code,
                    'nama' => $items->first()['section']['nama'],
                    'materi' => $items->first()['materi'],
                    'durasi_menit' => $items->first()['section']['durasi_menit'],
                    'jumlahSoal' => $items->sum('jumlahSoal'),
                    'partSoal' => $items->values()->map(fn ($b) => [
                        'nama' => $b['partSoal']['nama'],
                        'jumlahSoal' => $b['jumlahSoal'],
                    ])->all(),
                ])
                ->sortBy(fn ($s) => self::SECTION_META[$s['kode']]['urutan'])
                ->values()
                ->all(),
        ];

        return [$overview, $blocks];
    }

    private function scaledLayout(int $total): array
    {
        $baseTotal = array_sum(array_map(
            fn ($parts) => array_sum(array_column($parts, 'jumlahSoal')),
            self::PREVIEW_LAYOUT,
        ));

        if ($total === $baseTotal) {
            return self::PREVIEW_LAYOUT;
        }

        $layout = [];

        foreach (self::PREVIEW_LAYOUT as $sectionCode => $parts) {
            $sectionBase = array_sum(array_column($parts, 'jumlahSoal'));
            $sectionTotal = (int) round($total * ($sectionBase / $baseTotal));

            if ($sectionCode === 'reading') {
                // pastikan total pas
                $listeningTotal = array_sum(array_column($layout['listening'] ?? [], 'jumlahSoal'));
                $sectionTotal = max(1, $total - $listeningTotal);
            }

            $layout[$sectionCode] = [];
            $allocated = 0;
            $lastIndex = count($parts) - 1;

            foreach ($parts as $i => $part) {
                if ($i === $lastIndex) {
                    $count = max(1, $sectionTotal - $allocated);
                } else {
                    $count = max(1, (int) round($sectionTotal * ($part['jumlahSoal'] / $sectionBase)));
                    $allocated += $count;
                }

                $entry = ['nama' => $part['nama'], 'jumlahSoal' => $count];

                if (isset($part['mandiri'])) {
                    $entry['mandiri'] = min(3, max(1, (int) floor($count / 4)));
                }

                $layout[$sectionCode][] = $entry;
            }
        }

        return $layout;
    }

    private function makePassage(string $sectionCode, string $partName, int $partIndex): array
    {
        if ($sectionCode === 'listening') {
            return [
                'id' => "gen-listening-{$partIndex}",
                'judul' => self::LISTENING_TITLES[$partName] ?? 'Audio Materi',
                'isi_teks' => null,
                'url_gambar' => 'assets/image/placeholder/default-passage.png',
                'url_audio' => 'assets/audio/demo.mp3',
                'memiliki_audio' => true,
                'memiliki_gambar' => true,
            ];
        }

        $source = self::READING_PASSAGES[$partIndex % count(self::READING_PASSAGES)];

        $paragraphs = [
            "<p>The development of {$source['topik']} represents one of the most studied phenomena in modern history. Early attempts were often limited by available technology, yet each generation of researchers built upon the work of those who came before them. Over time, small improvements accumulated into transformations that reshaped entire industries.</p>",
            '<p>Historians generally agree that three factors accelerated this progress: access to new materials, improvements in communication, and growing public interest. When these elements combined, change no longer happened gradually. Instead, societies adapted rapidly, sometimes within a single generation.</p>',
            '<p>Critics, however, point out that rapid change carried significant costs. Traditional practices were abandoned before alternatives were fully understood. Communities that had depended on older methods faced difficult transitions, and the benefits of progress were not always distributed evenly.</p>',
            "<p>Today, scholars continue to debate the long-term consequences. What remains clear is that understanding {$source['topik']} requires examining not only its technical achievements but also its social and economic context.</p>",
        ];

        return [
            'id' => "gen-reading-{$partIndex}",
            'judul' => $source['judul'],
            'isi_teks' => implode('', $paragraphs),
            'url_gambar' => 'assets/image/placeholder/default-passage.png',
            'url_audio' => null,
            'memiliki_audio' => false,
            'memiliki_gambar' => true,
        ];
    }

    private function makeQuestion(string $sectionCode, string $id, ?array $passage, int $offset, bool $standalone): array
    {
        if ($standalone) {
            $template = self::STANDALONE_QUESTIONS[$offset % count(self::STANDALONE_QUESTIONS)];
        } elseif ($sectionCode === 'listening') {
            $template = self::LISTENING_QUESTIONS[$offset % count(self::LISTENING_QUESTIONS)];
        } else {
            $template = self::READING_QUESTIONS[$offset % count(self::READING_QUESTIONS)];
        }

        return [
            'id' => "gen-{$sectionCode}-{$id}".($standalone ? '-sa' : ''),
            'teks_soal' => $template['q'],
            'pilihan_a' => $template['a'],
            'pilihan_b' => $template['b'],
            'pilihan_c' => $template['c'],
            'pilihan_d' => $template['d'],
            'urutan' => $offset + 1,
            'materiSoal' => $passage,
            'materi' => $sectionCode === 'listening' ? 'audio' : 'text',
            'section' => [
                'kode' => $sectionCode,
                'nama' => self::SECTION_META[$sectionCode]['nama'],
            ],
            'partSoal' => null,
        ];
    }
}
