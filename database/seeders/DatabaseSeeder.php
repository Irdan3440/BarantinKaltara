<?php

namespace Database\Seeders;

use App\Models\MonitoringLog;
use App\Models\Species;
use App\Models\SpeciesImage;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal: akun admin, tangki akuarium, contoh spesies karantina,
     * gambar spesies, dan log pemantauan harian.
     */
    public function run(): void
    {
        /* ------------------------------------------------------------------ */
        /*  1. USERS — Akun Admin & Petugas                                   */
        /* ------------------------------------------------------------------ */
        $superadmin = User::create([
            'name'     => 'Administrator Barantin',
            'nip'      => '198501012010011001',
            'email'    => 'admin@barantin.go.id',
            'password' => bcrypt('password'),
            'role'     => 'superadmin',
        ]);

        $petugas1 = User::create([
            'name'     => 'Dr. Siti Nurhaliza',
            'nip'      => '199003152015022001',
            'email'    => 'siti.nurhaliza@barantin.go.id',
            'password' => bcrypt('password'),
            'role'     => 'petugas',
        ]);

        $petugas2 = User::create([
            'name'     => 'Ir. Budi Santoso',
            'nip'      => '198707202012031002',
            'email'    => 'budi.santoso@barantin.go.id',
            'password' => bcrypt('password'),
            'role'     => 'petugas',
        ]);

        /* ------------------------------------------------------------------ */
        /*  2. TANKS — Master Data Tangki Akuarium                            */
        /* ------------------------------------------------------------------ */
        $tanks = collect([
            ['tank_code' => 'AQ-01', 'location' => 'Lantai 1 — Lobi Utama',         'water_type' => 'freshwater', 'capacity_liters' => 500,  'is_active' => true],
            ['tank_code' => 'AQ-02', 'location' => 'Lantai 1 — Lobi Utama',         'water_type' => 'freshwater', 'capacity_liters' => 300,  'is_active' => true],
            ['tank_code' => 'AQ-03', 'location' => 'Lantai 1 — Ruang Pamer',        'water_type' => 'marine',     'capacity_liters' => 1000, 'is_active' => true],
            ['tank_code' => 'AQ-04', 'location' => 'Lantai 1 — Ruang Pamer',        'water_type' => 'marine',     'capacity_liters' => 800,  'is_active' => true],
            ['tank_code' => 'AQ-05', 'location' => 'Lantai 2 — Lab Karantina',      'water_type' => 'freshwater', 'capacity_liters' => 200,  'is_active' => true],
            ['tank_code' => 'AQ-06', 'location' => 'Lantai 2 — Lab Karantina',      'water_type' => 'brackish',   'capacity_liters' => 250,  'is_active' => true],
            ['tank_code' => 'AQ-07', 'location' => 'Lantai 2 — Ruang Observasi',    'water_type' => 'freshwater', 'capacity_liters' => 150,  'is_active' => true],
            ['tank_code' => 'AQ-08', 'location' => 'Gudang — Non-Aktif',            'water_type' => 'freshwater', 'capacity_liters' => 100,  'is_active' => false],
        ])->map(fn (array $data) => Tank::create($data));

        /* ------------------------------------------------------------------ */
        /*  3. SPECIES — Contoh Spesies Ikan Karantina                        */
        /* ------------------------------------------------------------------ */
        $speciesData = [
            [
                'tank_id'              => $tanks[0]->id, // AQ-01
                'local_name'           => 'Arwana Super Red',
                'scientific_name'      => 'Scleropages formosus',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Chordata',
                    'class'   => 'Actinopterygii',
                    'order'   => 'Osteoglossiformes',
                    'family'  => 'Osteoglossidae',
                    'genus'   => 'Scleropages',
                    'species' => 'Scleropages formosus',
                ],
                'conservation_status'  => 'cites_appendix_1',
                'quarantine_status'    => 'sehat',
                'ideal_water_params'   => ['min_temp' => 26.0, 'max_temp' => 30.0, 'min_ph' => 6.5, 'max_ph' => 7.5, 'salinity' => 'freshwater'],
                'description'          => 'Arwana Asia (Scleropages formosus) merupakan ikan air tawar bertubuh panjang dan pipih lateral dengan sisik besar berwarna merah metalik. Habitat aslinya di sungai berarus tenang dan rawa gambut di Asia Tenggara, termasuk Kalimantan dan Sumatera. Dikenal sebagai "Ikan Naga" karena bentuk tubuhnya yang elegan, spesies ini sangat dihargai dalam perdagangan ikan hias internasional.',
                'biosecurity_notes'    => 'Termasuk dalam CITES Appendix I — perdagangan internasional sangat dibatasi dan hanya diperbolehkan melalui penangkaran bersertifikat (F2+). Rentan terhadap Hama dan Penyakit Ikan Karantina (HPIK) golongan I: Aeromonas hydrophila, Ichthyophthirius multifiliis (white spot), dan parasit Dactylogyrus sp. Wajib dilengkapi Sertifikat Kesehatan Ikan dari negara asal dan menjalani masa karantina minimum 14 hari.',
                'specimen_count'       => 2,
                'quarantine_start_date'=> null,
                'updated_by'           => $superadmin->id,
            ],
            [
                'tank_id'              => $tanks[1]->id, // AQ-02
                'local_name'           => 'Ikan Mas Koki Oranda',
                'scientific_name'      => 'Carassius auratus',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Chordata',
                    'class'   => 'Actinopterygii',
                    'order'   => 'Cypriniformes',
                    'family'  => 'Cyprinidae',
                    'genus'   => 'Carassius',
                    'species' => 'Carassius auratus',
                ],
                'conservation_status'  => 'tidak_dilindungi',
                'quarantine_status'    => 'sehat',
                'ideal_water_params'   => ['min_temp' => 20.0, 'max_temp' => 24.0, 'min_ph' => 7.0, 'max_ph' => 8.0, 'salinity' => 'freshwater'],
                'description'          => 'Ikan mas koki varietas Oranda (Carassius auratus var. Oranda) adalah ikan hias air tawar populer yang dikenal dari pertumbuhan jaringan lunak di kepalanya yang disebut "wen" atau "hood". Berasal dari seleksi budidaya di Tiongkok selama berabad-abad, ikan ini memiliki tubuh bulat pendek dengan sirip ekor ganda yang anggun.',
                'biosecurity_notes'    => 'Termasuk komoditas HPIK golongan II. Rentan terhadap Koi Herpesvirus (KHV), Spring Viraemia of Carp (SVC), dan parasit Argulus sp. (kutu ikan). Import ikan hias jenis Cyprinidae wajib menyertakan hasil uji laboratorium negatif KHV.',
                'specimen_count'       => 5,
                'quarantine_start_date'=> null,
                'updated_by'           => $petugas1->id,
            ],
            [
                'tank_id'              => $tanks[2]->id, // AQ-03
                'local_name'           => 'Ikan Badut Ocellaris',
                'scientific_name'      => 'Amphiprion ocellaris',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Chordata',
                    'class'   => 'Actinopterygii',
                    'order'   => 'Perciformes',
                    'family'  => 'Pomacentridae',
                    'genus'   => 'Amphiprion',
                    'species' => 'Amphiprion ocellaris',
                ],
                'conservation_status'  => 'tidak_dilindungi',
                'quarantine_status'    => 'sehat',
                'ideal_water_params'   => ['min_temp' => 25.0, 'max_temp' => 28.0, 'min_ph' => 8.0, 'max_ph' => 8.4, 'salinity' => 'marine'],
                'description'          => 'Ikan badut Ocellaris (Amphiprion ocellaris), dikenal juga sebagai Clownfish, adalah ikan laut tropis kecil berwarna oranye cerah dengan tiga garis putih melintang di tubuhnya. Hidup bersimbiosis mutualisme dengan anemon laut (Heteractis magnifica). Ditemukan di perairan Indo-Pasifik Barat, termasuk perairan Indonesia.',
                'biosecurity_notes'    => 'Tidak termasuk HPIK prioritas, namun rentan terhadap Brooklynella hostilis (Clownfish Disease) dan Vibriosis. Pengiriman ikan laut hias harus menggunakan sistem tertutup dengan oksigen terlarut yang cukup. Perlu aklimatisasi salinitas bertahap saat masuk fasilitas karantina.',
                'specimen_count'       => 4,
                'quarantine_start_date'=> null,
                'updated_by'           => $petugas1->id,
            ],
            [
                'tank_id'              => $tanks[3]->id, // AQ-04
                'local_name'           => 'Koral Otak (Brain Coral)',
                'scientific_name'      => 'Platygyra daedalea',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Cnidaria',
                    'class'   => 'Hexacorallia',
                    'order'   => 'Scleractinia',
                    'family'  => 'Merulinidae',
                    'genus'   => 'Platygyra',
                    'species' => 'Platygyra daedalea',
                ],
                'conservation_status'  => 'cites_appendix_2',
                'quarantine_status'    => 'observasi',
                'ideal_water_params'   => ['min_temp' => 24.0, 'max_temp' => 27.0, 'min_ph' => 8.1, 'max_ph' => 8.4, 'salinity' => 'marine'],
                'description'          => 'Koral otak (Platygyra daedalea) merupakan karang keras pembentuk terumbu (reef-building coral) dengan koloni berbentuk masif menyerupai otak manusia. Permukaan koloni memiliki lekukan meander yang khas. Ditemukan di perairan dangkal Indo-Pasifik pada kedalaman 1-20 meter.',
                'biosecurity_notes'    => 'Seluruh ordo Scleractinia masuk dalam CITES Appendix II — perdagangan internasional memerlukan izin ekspor dari otoritas CITES negara asal. Rentan terhadap coral bleaching akibat stress suhu. Pemeriksaan karantina meliputi deteksi Rapid Tissue Necrosis (RTN) dan Brown Jelly Syndrome. Media air pengangkut harus disterilkan.',
                'specimen_count'       => 1,
                'quarantine_start_date'=> now()->subDays(7)->toDateString(),
                'updated_by'           => $petugas2->id,
            ],
            [
                'tank_id'              => $tanks[4]->id, // AQ-05
                'local_name'           => 'Lobster Air Tawar Red Claw',
                'scientific_name'      => 'Cherax quadricarinatus',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Arthropoda',
                    'class'   => 'Malacostraca',
                    'order'   => 'Decapoda',
                    'family'  => 'Parastacidae',
                    'genus'   => 'Cherax',
                    'species' => 'Cherax quadricarinatus',
                ],
                'conservation_status'  => 'invasif',
                'quarantine_status'    => 'karantina_ketat',
                'ideal_water_params'   => ['min_temp' => 23.0, 'max_temp' => 28.0, 'min_ph' => 7.0, 'max_ph' => 8.0, 'salinity' => 'freshwater'],
                'description'          => 'Lobster air tawar Red Claw (Cherax quadricarinatus) adalah krustasea besar dari Australia yang dikenali dari bercak merah di capit jantan. Panjang tubuh dewasa mencapai 25 cm. Merupakan spesies omnivora yang sangat adaptif terhadap berbagai kondisi lingkungan.',
                'biosecurity_notes'    => 'PERINGATAN: Termasuk Jenis Asing Invasif (JAI) berdasarkan Perpres No. 22 Tahun 2021 tentang Pengendalian JAI. Dilarang dilepaskan ke perairan umum Indonesia karena berpotensi mengganggu ekosistem lokal dan berkompetisi dengan krustasea asli (udang galah, Macrobrachium rosenbergii). Rentan terhadap White Spot Syndrome Virus (WSSV) yang merupakan HPIK Golongan I. Harus dimusnahkan jika positif WSSV.',
                'specimen_count'       => 3,
                'quarantine_start_date'=> now()->subDays(10)->toDateString(),
                'updated_by'           => $petugas2->id,
            ],
            [
                'tank_id'              => $tanks[5]->id, // AQ-06
                'local_name'           => 'Kepiting Bakau',
                'scientific_name'      => 'Scylla serrata',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Arthropoda',
                    'class'   => 'Malacostraca',
                    'order'   => 'Decapoda',
                    'family'  => 'Portunidae',
                    'genus'   => 'Scylla',
                    'species' => 'Scylla serrata',
                ],
                'conservation_status'  => 'tidak_dilindungi',
                'quarantine_status'    => 'observasi',
                'ideal_water_params'   => ['min_temp' => 25.0, 'max_temp' => 30.0, 'min_ph' => 7.5, 'max_ph' => 8.5, 'salinity' => 'brackish'],
                'description'          => 'Kepiting bakau (Scylla serrata) adalah krustasea berukuran besar yang menghuni ekosistem mangrove dan muara sungai. Karapas berwarna hijau gelap hingga cokelat kehitaman. Merupakan komoditas perikanan bernilai ekonomi tinggi yang banyak diperdagangkan di pasar internasional.',
                'biosecurity_notes'    => 'Komoditas ekspor perikanan yang wajib menjalani pemeriksaan karantina. Potensi HPIK: White Spot Syndrome Virus (WSSV) dan Hepatopancreatic Parvovirus (HPV). Pemeriksaan visual meliputi kondisi karapas, hepatopankreas, dan insang. Media air pengangkut harus bebas dari organisme penumpang (hitchhiker organisms).',
                'specimen_count'       => 2,
                'quarantine_start_date'=> now()->subDays(3)->toDateString(),
                'updated_by'           => $petugas1->id,
            ],
            [
                'tank_id'              => $tanks[6]->id, // AQ-07
                'local_name'           => 'Kura-kura Moncong Babi',
                'scientific_name'      => 'Carettochelys insculpta',
                'taxonomy'             => [
                    'kingdom' => 'Animalia',
                    'phylum'  => 'Chordata',
                    'class'   => 'Reptilia',
                    'order'   => 'Testudines',
                    'family'  => 'Carettochelyidae',
                    'genus'   => 'Carettochelys',
                    'species' => 'Carettochelys insculpta',
                ],
                'conservation_status'  => 'dilindungi',
                'quarantine_status'    => 'karantina_ketat',
                'ideal_water_params'   => ['min_temp' => 26.0, 'max_temp' => 30.0, 'min_ph' => 6.5, 'max_ph' => 7.5, 'salinity' => 'freshwater'],
                'description'          => 'Kura-kura moncong babi (Carettochelys insculpta) atau Pig-nosed Turtle adalah satu-satunya spesies hidup dalam famili Carettochelyidae. Memiliki hidung seperti babi dan kaki berselaput mirip penyu laut meskipun hidup di air tawar. Endemik Papua (Indonesia dan Papua New Guinea).',
                'biosecurity_notes'    => 'DILINDUNGI berdasarkan Permen LHK No. P.106/2018 dan PP No. 7 Tahun 2023. Juga terdaftar dalam CITES Appendix II (proposal upgrade ke Appendix I). Peredaran dan perdagangan di dalam negeri maupun internasional memerlukan izin khusus dari Kementerian LHK. Spesimen sitaan dari perdagangan ilegal wajib ditampung di lembaga konservasi. Rentan terhadap infeksi Mycobacterium chelonae.',
                'specimen_count'       => 1,
                'quarantine_start_date'=> now()->subDays(16)->toDateString(),
                'updated_by'           => $superadmin->id,
            ],
        ];

        $createdSpecies = collect();

        foreach ($speciesData as $data) {
            $data['slug'] = Str::slug($data['local_name']);
            $species = Species::create($data);
            $createdSpecies->push($species);
        }

        /* ------------------------------------------------------------------ */
        /*  4. SPECIES IMAGES — Gambar Placeholder Spesies                    */
        /* ------------------------------------------------------------------ */
        $createdSpecies->each(function (Species $species) {
            SpeciesImage::create([
                'species_id' => $species->id,
                'image_path' => "species/{$species->slug}/primary.webp",
                'is_primary' => true,
                'caption'    => "{$species->local_name} ({$species->scientific_name})",
            ]);

            // Beberapa spesies mendapat gambar tambahan
            if ($species->specimen_count > 1) {
                SpeciesImage::create([
                    'species_id' => $species->id,
                    'image_path' => "species/{$species->slug}/detail-01.webp",
                    'is_primary' => false,
                    'caption'    => "Detail morfologi {$species->local_name}",
                ]);
            }
        });

        /* ------------------------------------------------------------------ */
        /*  5. MONITORING LOGS — Contoh Log Pemantauan Harian                 */
        /* ------------------------------------------------------------------ */
        $logTemplates = [
            // Arwana
            ['species_index' => 0, 'user' => $petugas1, 'temp' => 27.5, 'ph' => 6.8, 'condition' => 'sehat', 'notes' => 'Nafsu makan baik, warna sisik cerah.', 'days_ago' => 0],
            ['species_index' => 0, 'user' => $petugas1, 'temp' => 27.3, 'ph' => 6.9, 'condition' => 'sehat', 'notes' => 'Aktivitas berenang normal.', 'days_ago' => 1],
            ['species_index' => 0, 'user' => $petugas2, 'temp' => 28.0, 'ph' => 6.7, 'condition' => 'sehat', 'notes' => null, 'days_ago' => 2],

            // Mas Koki
            ['species_index' => 1, 'user' => $petugas1, 'temp' => 22.0, 'ph' => 7.3, 'condition' => 'sehat', 'notes' => 'Semua individu aktif.', 'days_ago' => 0],
            ['species_index' => 1, 'user' => $petugas2, 'temp' => 22.5, 'ph' => 7.2, 'condition' => 'sehat', 'notes' => null, 'days_ago' => 1],

            // Clownfish
            ['species_index' => 2, 'user' => $petugas1, 'temp' => 26.5, 'ph' => 8.2, 'condition' => 'sehat', 'notes' => 'Pasangan sudah beradaptasi dengan anemon.', 'days_ago' => 0],

            // Koral — observasi
            ['species_index' => 3, 'user' => $petugas2, 'temp' => 25.5, 'ph' => 8.3, 'condition' => 'lemas', 'notes' => 'Polip sedikit menyusut, mungkin stress transportasi. Monitoring intensif.', 'days_ago' => 0],
            ['species_index' => 3, 'user' => $petugas2, 'temp' => 25.8, 'ph' => 8.2, 'condition' => 'lemas', 'notes' => 'Belum ada perubahan signifikan.', 'days_ago' => 1],

            // Lobster — karantina ketat
            ['species_index' => 4, 'user' => $petugas2, 'temp' => 25.0, 'ph' => 7.4, 'condition' => 'sehat', 'notes' => 'Semua spesimen aktif. Belum ada tanda WSSV.', 'days_ago' => 0],
            ['species_index' => 4, 'user' => $petugas1, 'temp' => 25.2, 'ph' => 7.5, 'condition' => 'sehat', 'notes' => 'Pemeriksaan visual bercak putih: negatif.', 'days_ago' => 1],

            // Kepiting Bakau — observasi
            ['species_index' => 5, 'user' => $petugas1, 'temp' => 27.0, 'ph' => 8.0, 'condition' => 'sehat', 'notes' => 'Respon gerak baik, nafsu makan normal.', 'days_ago' => 0],

            // Kura-kura — karantina ketat, sudah > 14 hari — ini seharusnya trigger alert di dashboard
            ['species_index' => 6, 'user' => $superadmin, 'temp' => 28.0, 'ph' => 7.0, 'condition' => 'sehat', 'notes' => 'Masa karantina telah melewati 14 hari. Menunggu keputusan release atau perpanjangan.', 'days_ago' => 0],
            ['species_index' => 6, 'user' => $petugas2, 'temp' => 28.2, 'ph' => 7.1, 'condition' => 'sehat', 'notes' => 'Hasil PCR Mycobacterium: negatif.', 'days_ago' => 2],
        ];

        foreach ($logTemplates as $log) {
            MonitoringLog::create([
                'species_id'  => $createdSpecies[$log['species_index']]->id,
                'user_id'     => $log['user']->id,
                'temperature' => $log['temp'],
                'ph_level'    => $log['ph'],
                'condition'   => $log['condition'],
                'notes'       => $log['notes'],
                'checked_at'  => now()->subDays($log['days_ago'])->setTime(7 + rand(0, 3), rand(0, 59)),
            ]);
        }
    }
}
