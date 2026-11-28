<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TaxonomyAgentService
{
    /**
     * Daftar nilai enum conservation_status yang valid di basis data.
     *
     * @var list<string>
     */
    private const VALID_CONSERVATION_STATUSES = [
        'dilindungi',
        'tidak_dilindungi',
        'invasif',
        'cites_appendix_1',
        'cites_appendix_2',
    ];

    /**
     * Menghasilkan data taksonomi, status konservasi, parameter air ideal,
     * deskripsi, dan catatan biosekuriti berdasarkan nama ilmiah atau nama lokal.
     *
     * @return array{
     *     taxonomy: array<string, string>,
     *     conservation_status: string,
     *     ideal_water_params: array{min_temp: float, max_temp: float, min_ph: float, max_ph: float, salinity: string},
     *     description: string,
     *     biosecurity_notes: string,
     *     source: string
     * }
     */
    public function suggestByQuery(string $query): array
    {
        $cleanQuery = trim($query);

        // 1. Prioritaskan API AI eksternal jika API key tersedia di environment
        if ($geminiKey = config('services.gemini.key')) {
            $aiResult = $this->queryGemini($cleanQuery, $geminiKey);
            if ($aiResult !== null) {
                return $this->normalizePayload($aiResult, 'gemini_ai');
            }
        }

        if ($openAiKey = config('services.openai.key')) {
            $aiResult = $this->queryOpenAi($cleanQuery, $openAiKey);
            if ($aiResult !== null) {
                return $this->normalizePayload($aiResult, 'openai');
            }
        }

        // 2. Fallback ke basis pengetahuan biosekuriti karantina internal
        $kbResult = $this->resolveFromKnowledgeBase($cleanQuery);
        if ($kbResult !== null) {
            return $this->normalizePayload($kbResult, 'knowledge_base');
        }

        // 3. Fallback generik terstruktur jika spesies belum ada di basis pengetahuan
        return $this->normalizePayload($this->buildGenericFallback($cleanQuery), 'heuristic_fallback');
    }

    /**
     * Memanggil Google Gemini API dengan output JSON terstruktur.
     */
    private function queryGemini(string $query, string $apiKey): ?array
    {
        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}";

            $response = Http::timeout(15)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $this->buildPrompt($query)],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature'      => 0.2,
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('TaxonomyAgentService Gemini HTTP error', ['status' => $response->status()]);
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            if (! is_string($text)) {
                return null;
            }

            $decoded = json_decode($text, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::warning('TaxonomyAgentService Gemini exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Memanggil OpenAI Chat Completions API dengan JSON mode.
     */
    private function queryOpenAi(string $query, string $apiKey): ?array
    {
        try {
            $response = Http::withToken($apiKey)
                ->timeout(15)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'           => 'gpt-4o-mini',
                    'response_format' => ['type' => 'json_object'],
                    'temperature'     => 0.2,
                    'messages'        => [
                        [
                            'role'    => 'system',
                            'content' => 'Anda adalah pakar taksonomi perikanan dan biosekuriti karantina ikan Badan Karantina Indonesia (Barantin). Jawab selalu dalam format JSON valid sesuai skema yang diminta.',
                        ],
                        [
                            'role'    => 'user',
                            'content' => $this->buildPrompt($query),
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('TaxonomyAgentService OpenAI HTTP error', ['status' => $response->status()]);
                return null;
            }

            $text = $response->json('choices.0.message.content');
            if (! is_string($text)) {
                return null;
            }

            $decoded = json_decode($text, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::warning('TaxonomyAgentService OpenAI exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Menyusun prompt standar untuk AI agent agar menghasilkan JSON terstruktur.
     */
    private function buildPrompt(string $query): string
    {
        return <<<PROMPT
Berikan informasi ilmiah dan biosekuriti karantina untuk biota air: "{$query}".
Kembalikan HANYA JSON dengan struktur persis berikut:
{
  "taxonomy": {
    "kingdom": "...",
    "phylum": "...",
    "class": "...",
    "order": "...",
    "family": "...",
    "genus": "...",
    "species": "..."
  },
  "conservation_status": "pilih salah satu: dilindungi | tidak_dilindungi | invasif | cites_appendix_1 | cites_appendix_2",
  "ideal_water_params": {
    "min_temp": 25.0,
    "max_temp": 29.0,
    "min_ph": 6.5,
    "max_ph": 7.5,
    "salinity": "pilih salah satu: freshwater | marine | brackish"
  },
  "description": "Ringkasan morfologi dan habitat alami dalam Bahasa Indonesia formal (2-3 kalimat).",
  "biosecurity_notes": "Catatan potensi Hama dan Penyakit Ikan Karantina (HPIK) serta status regulasi lalu lintasnya di Indonesia."
}
PROMPT;
    }

    /**
     * Menormalkan output JSON agar aman disimpan ke database.
     */
    private function normalizePayload(array $data, string $source): array
    {
        $taxonomy = $data['taxonomy'] ?? [];
        $params = $data['ideal_water_params'] ?? [];
        $status = $data['conservation_status'] ?? 'tidak_dilindungi';

        if (! in_array($status, self::VALID_CONSERVATION_STATUSES, true)) {
            $status = 'tidak_dilindungi';
        }

        $salinity = $params['salinity'] ?? 'freshwater';
        if (! in_array($salinity, ['freshwater', 'marine', 'brackish'], true)) {
            $salinity = 'freshwater';
        }

        return [
            'taxonomy' => [
                'kingdom' => (string) ($taxonomy['kingdom'] ?? 'Animalia'),
                'phylum'  => (string) ($taxonomy['phylum'] ?? 'Chordata'),
                'class'   => (string) ($taxonomy['class'] ?? ''),
                'order'   => (string) ($taxonomy['order'] ?? ''),
                'family'  => (string) ($taxonomy['family'] ?? ''),
                'genus'   => (string) ($taxonomy['genus'] ?? ''),
                'species' => (string) ($taxonomy['species'] ?? ''),
            ],
            'conservation_status' => $status,
            'ideal_water_params'  => [
                'min_temp' => (float) ($params['min_temp'] ?? 24.0),
                'max_temp' => (float) ($params['max_temp'] ?? 28.0),
                'min_ph'   => (float) ($params['min_ph'] ?? 6.5),
                'max_ph'   => (float) ($params['max_ph'] ?? 7.5),
                'salinity' => $salinity,
            ],
            'description'       => (string) ($data['description'] ?? ''),
            'biosecurity_notes' => (string) ($data['biosecurity_notes'] ?? ''),
            'source'            => $source,
        ];
    }

    /**
     * Basis pengetahuan internal spesies akuatik karantina untuk mode offline/fallback.
     */
    private function resolveFromKnowledgeBase(string $query): ?array
    {
        $needle = Str::lower($query);

        foreach ($this->knowledgeBase() as $entry) {
            foreach ($entry['keywords'] as $keyword) {
                if (Str::contains($needle, $keyword)) {
                    return $entry['data'];
                }
            }
        }

        return null;
    }

    /**
     * Fallback heuristik jika query belum terdaftar di basis pengetahuan dan API tidak aktif.
     */
    private function buildGenericFallback(string $query): array
    {
        $parts = preg_split('/\s+/', trim($query)) ?: [];
        $genus = isset($parts[0]) ? Str::ucfirst(Str::lower($parts[0])) : '';
        $species = count($parts) >= 2
            ? $genus . ' ' . Str::lower($parts[1])
            : $query;

        return [
            'taxonomy' => [
                'kingdom' => 'Animalia',
                'phylum'  => 'Chordata',
                'class'   => 'Actinopterygii',
                'order'   => 'Belum teridentifikasi',
                'family'  => 'Belum teridentifikasi',
                'genus'   => $genus,
                'species' => $species,
            ],
            'conservation_status' => 'tidak_dilindungi',
            'ideal_water_params'  => [
                'min_temp' => 25.0,
                'max_temp' => 28.0,
                'min_ph'   => 6.8,
                'max_ph'   => 7.6,
                'salinity' => 'freshwater',
            ],
            'description'       => "Spesimen biota air ({$query}) yang tercatat dalam sistem karantina Barantin. Mohon lengkapi deskripsi morfologi dan habitat alami setelah verifikasi petugas teknis.",
            'biosecurity_notes' => 'Wajib menjalani pemeriksaan visual, sertifikat kesehatan media pembawa, dan pemantauan potensi Hama dan Penyakit Ikan Karantina (HPIK) sesuai ketentuan perkarantinaan.',
        ];
    }

    /**
     * Koleksi referensi taksonomi & biosekuriti biota air umum di fasilitas karantina Indonesia.
     *
     * @return list<array{keywords: list<string>, data: array<string, mixed>}>
     */
    private function knowledgeBase(): array
    {
        return [
            [
                'keywords' => ['scleropages formosus', 'arwana', 'arowana'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Osteoglossiformes', 'family' => 'Osteoglossidae',
                        'genus' => 'Scleropages', 'species' => 'Scleropages formosus',
                    ],
                    'conservation_status' => 'cites_appendix_1',
                    'ideal_water_params'  => ['min_temp' => 26.0, 'max_temp' => 30.0, 'min_ph' => 6.5, 'max_ph' => 7.5, 'salinity' => 'freshwater'],
                    'description'         => 'Arwana Asia (Scleropages formosus) adalah ikan air tawar bertubuh memanjang dengan sisik besar berkilau metalik dan sepasang sungut pada rahang bawah. Habitat alaminya berada di sungai berarus tenang serta rawa gambut di Kalimantan dan Sumatera.',
                    'biosecurity_notes'   => 'Terdaftar dalam CITES Appendix I dan dilindungi Permen LHK. Lalu lintas ekspor-impor wajib disertai SATS-LN/CITES Permit dan Sertifikat Kesehatan Ikan. Rentan terhadap Aeromonas hydrophila dan Ichthyophthirius multifiliis.',
                ],
            ],
            [
                'keywords' => ['carassius auratus', 'mas koki', 'oranda', 'goldfish'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Cypriniformes', 'family' => 'Cyprinidae',
                        'genus' => 'Carassius', 'species' => 'Carassius auratus',
                    ],
                    'conservation_status' => 'tidak_dilindungi',
                    'ideal_water_params'  => ['min_temp' => 20.0, 'max_temp' => 24.0, 'min_ph' => 7.0, 'max_ph' => 8.0, 'salinity' => 'freshwater'],
                    'description'         => 'Ikan Mas Koki (Carassius auratus) merupakan ikan hias air tawar famili Cyprinidae dengan variasi bentuk tubuh membulat dan sirip ekor ganda. Beradaptasi baik di perairan tenang dengan aerasi optimal.',
                    'biosecurity_notes'   => 'Komoditas rentan HPIK Golongan II terutama Koi Herpesvirus (KHV), Spring Viraemia of Carp (SVC), dan ektoparasit Argulus sp. Wajib uji laboratorium negatif KHV untuk pemasukan dari luar negeri.',
                ],
            ],
            [
                'keywords' => ['amphiprion', 'badut', 'clownfish', 'nemo'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Perciformes', 'family' => 'Pomacentridae',
                        'genus' => 'Amphiprion', 'species' => 'Amphiprion ocellaris',
                    ],
                    'conservation_status' => 'tidak_dilindungi',
                    'ideal_water_params'  => ['min_temp' => 25.0, 'max_temp' => 28.0, 'min_ph' => 8.0, 'max_ph' => 8.4, 'salinity' => 'marine'],
                    'description'         => 'Ikan Badut (Amphiprion ocellaris) adalah ikan karang tropis berukuran kecil berwarna oranye cerah dengan tiga pita putih vertikal. Hidup bersimbiosis mutualisme dengan anemon laut di perairan Indo-Pasifik.',
                    'biosecurity_notes'   => 'Rentan terhadap parasit Brooklynella hostilis dan bakteri Vibrio spp. Memerlukan aklimatisasi salinitas bertahap serta pemeriksaan kualitas air pengangkut saat tiba di instalasi karantina.',
                ],
            ],
            [
                'keywords' => ['cherax quadricarinatus', 'lobster air tawar', 'red claw'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Arthropoda', 'class' => 'Malacostraca',
                        'order' => 'Decapoda', 'family' => 'Parastacidae',
                        'genus' => 'Cherax', 'species' => 'Cherax quadricarinatus',
                    ],
                    'conservation_status' => 'invasif',
                    'ideal_water_params'  => ['min_temp' => 23.0, 'max_temp' => 28.0, 'min_ph' => 7.0, 'max_ph' => 8.0, 'salinity' => 'freshwater'],
                    'description'         => 'Lobster Air Tawar Red Claw (Cherax quadricarinatus) adalah krustasea air tawar berukuran besar dengan ciri khas bercak merah pada sisi luar capit jantan dewasa. Bersifat omnivora dan sangat adaptif.',
                    'biosecurity_notes'   => 'PERHATIAN: Berpotensi sebagai Jenis Asing Invasif (JAI) jika terlepas ke perairan umum. Media pembawa wajib bebas White Spot Syndrome Virus (WSSV) yang termasuk HPIK Golongan I.',
                ],
            ],
            [
                'keywords' => ['cyprinus carpio', 'koi'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Cypriniformes', 'family' => 'Cyprinidae',
                        'genus' => 'Cyprinus', 'species' => 'Cyprinus carpio',
                    ],
                    'conservation_status' => 'tidak_dilindungi',
                    'ideal_water_params'  => ['min_temp' => 18.0, 'max_temp' => 25.0, 'min_ph' => 7.0, 'max_ph' => 7.8, 'salinity' => 'freshwater'],
                    'description'         => 'Ikan Koi (Cyprinus carpio) adalah varietas domestikasi ikan karper yang dibudidayakan karena corak warna tubuhnya yang beragam. Memiliki dua pasang sungut di sudut mulut dan tubuh silindris memanjang.',
                    'biosecurity_notes'   => 'Inang utama Koi Herpesvirus (KHV) — HPIK Golongan I/II yang wajib diwaspadai. Setiap lalu lintas antar-area maupun impor wajib disertai hasil uji PCR negatif KHV dan masa karantina minimal 14 hari.',
                ],
            ],
            [
                'keywords' => ['pterygoplichthys', 'sapu-sapu', 'sapu sapu', 'pleco'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Siluriformes', 'family' => 'Loricariidae',
                        'genus' => 'Pterygoplichthys', 'species' => 'Pterygoplichthys pardalis',
                    ],
                    'conservation_status' => 'invasif',
                    'ideal_water_params'  => ['min_temp' => 23.0, 'max_temp' => 28.0, 'min_ph' => 6.5, 'max_ph' => 7.8, 'salinity' => 'freshwater'],
                    'description'         => 'Ikan Sapu-sapu (Pterygoplichthys pardalis) adalah ikan lele berlapis lempeng tulang dari Amerika Selatan dengan mulut penghisap di bagian ventral. Mampu bertahan pada perairan dengan kadar oksigen rendah.',
                    'biosecurity_notes'   => 'Jenis Asing Invasif (JAI) yang berisiko merusak ekosistem sungai lokal Indonesia serta menggeser populasi ikan endemik. Dilarang keras dilepasliarkan ke perairan umum.',
                ],
            ],
            [
                'keywords' => ['carettochelys insculpta', 'moncong babi', 'pig-nosed'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Reptilia',
                        'order' => 'Testudines', 'family' => 'Carettochelyidae',
                        'genus' => 'Carettochelys', 'species' => 'Carettochelys insculpta',
                    ],
                    'conservation_status' => 'dilindungi',
                    'ideal_water_params'  => ['min_temp' => 26.0, 'max_temp' => 30.0, 'min_ph' => 6.5, 'max_ph' => 7.5, 'salinity' => 'freshwater'],
                    'description'         => 'Kura-kura Moncong Babi (Carettochelys insculpta) merupakan reptil air tawar endemik Papua dengan tungkai berbentuk dayung dan hidung menonjol menyerupai moncong babi.',
                    'biosecurity_notes'   => 'Satwa DILINDUNGI berdasarkan Permen LHK No. P.106/2018 serta terdaftar pada CITES Appendix II. Lalu lintas tanpa izin resmi merupakan pelanggaran hukum; spesimen sitaan wajib dikarantina ketat dan diawasi kesehatannya.',
                ],
            ],
            [
                'keywords' => ['platygyra', 'koral otak', 'brain coral', 'acropora'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Cnidaria', 'class' => 'Hexacorallia',
                        'order' => 'Scleractinia', 'family' => 'Merulinidae',
                        'genus' => 'Platygyra', 'species' => 'Platygyra daedalea',
                    ],
                    'conservation_status' => 'cites_appendix_2',
                    'ideal_water_params'  => ['min_temp' => 24.0, 'max_temp' => 27.0, 'min_ph' => 8.1, 'max_ph' => 8.4, 'salinity' => 'marine'],
                    'description'         => 'Karang keras ordo Scleractinia pembentuk terumbu dengan kerangka kalsium karbonat dan polip bersimbiosis dengan zooxanthellae. Membutuhkan pencahayaan stabil dan arus laut sedang.',
                    'biosecurity_notes'   => 'Seluruh ordo Scleractinia masuk dalam CITES Appendix II. Pengiriman wajib dilengkapi dokumen CITES dan bebas dari penyakit karang seperti Rapid Tissue Necrosis (RTN) serta organisme penempel invasif.',
                ],
            ],
            [
                'keywords' => ['scylla serrata', 'kepiting bakau', 'mud crab'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Arthropoda', 'class' => 'Malacostraca',
                        'order' => 'Decapoda', 'family' => 'Portunidae',
                        'genus' => 'Scylla', 'species' => 'Scylla serrata',
                    ],
                    'conservation_status' => 'tidak_dilindungi',
                    'ideal_water_params'  => ['min_temp' => 25.0, 'max_temp' => 30.0, 'min_ph' => 7.5, 'max_ph' => 8.5, 'salinity' => 'brackish'],
                    'description'         => 'Kepiting Bakau (Scylla serrata) adalah krustasea estuari penghuni ekosistem mangrove dengan karapas lebar berwarna hijau kecokelatan dan sepasang capit kuat.',
                    'biosecurity_notes'   => 'Komoditas perikanan bernilai tinggi yang wajib bebas White Spot Syndrome Virus (WSSV) dan parasit insang. Pengawasan lalu lintas mengikuti ketentuan ukuran minimum tangkap Kementerian Kelautan dan Perikanan.',
                ],
            ],
            [
                'keywords' => ['betta burdigala', 'cupang burdigala'],
                'data' => [
                    'taxonomy' => [
                        'kingdom' => 'Animalia', 'phylum' => 'Chordata', 'class' => 'Actinopterygii',
                        'order' => 'Anabantiformes', 'family' => 'Osphronemidae',
                        'genus' => 'Betta', 'species' => 'Betta burdigala',
                    ],
                    'conservation_status' => 'dilindungi',
                    'ideal_water_params'  => ['min_temp' => 23.0, 'max_temp' => 27.0, 'min_ph' => 4.0, 'max_ph' => 6.0, 'salinity' => 'freshwater'],
                    'description'         => 'Cupang Burdigala (Betta burdigala) merupakan ikan cupang alam endemik Pulau Bangka yang hidup di perairan rawa gambut hitam (blackwater) ber-pH sangat asam dengan tubuh merah bata menyala.',
                    'biosecurity_notes'   => 'Spesies endemik Indonesia berstatus kritis (Critically Endangered IUCN). Lalu lintas pengangkutan wajib dilengkapi dokumen resmi dan pemeriksaan bebas ektoparasit (Oodinium/Velvet) serta Aeromonas.',
                ],
            ],
        ];
    }
}
