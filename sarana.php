<?php
require_once "config/cache.php";
if (cache_publik_start('sarana', 3600)) { /* halaman dilayani dari cache */ }
require_once "config/notifikasi.php";

// Data notifikasi lonceng (materi terbaru yang diunggah guru)
$daftar_notifikasi = notifikasiDaftar(5);
$jumlah_notifikasi = notifikasiJumlahBaru(7);

$menu = [
    ['index.php', 'fa-house', 'Dashboard'],
    ['modulajar.php', 'fa-book', 'Modul Ajar'],
    ['video.php', 'fa-circle-play', 'Video Pembelajaran'],
    ['sarana.php', 'fa-building', 'Sarana dan Prasarana'],
    ['galeri.php', 'fa-images', 'Galeri Sekolah']
];

$kelas = [
    ['kelas.php?id=1', 'fa-child-reaching', 'Class VII'],
    ['kelas.php?id=2', 'fa-person-running', 'Class VIII'],
    ['kelas.php?id=3', 'fa-medal', 'Class IX']
];

/*
 |--------------------------------------------------------------------------
 | DATA MATERI BERGAMBAR
 |--------------------------------------------------------------------------
 | Halaman ini tetap native/statis. Cukup ubah isi array di bawah ini.
 | Setiap materi memiliki 2 gambar untuk tampilan detail yang lebih menarik.
 */
$cards = [
    [
        'id' => 'permainan-bola-basket',
        'thumb' => 'assets/sarana/Gemini_Generated_Image_e8lyoae8lyoae8ly.jpg',
        'image' => 'assets/sarana/lapangan2.jpg',
        'image2' => 'assets/sarana/lapangan basket.png',
        'spec_image' => 'assets/sarana/spesifikasi bola basket.jpg',
        'usage_image' => 'assets/sarana/drible.jpg',
        'label' => 'Bola Besar',
        'icon' => 'fa-basketball',
        'type' => 'Permainan Bola Besar',
        'title' => 'Permainan Bola Basket',
        'layout' => 'facility',
        'description' => 'Materi lengkap bola basket: teknik dasar, ukuran lapangan, ring, dan bagian-bagian lapangan dalam pembelajaran PJOK.',
        'summary' => 'Bola basket adalah permainan beregu yang dimainkan oleh dua tim, masing-masing berisi lima pemain. Permainan ini menuntut koordinasi gerak, ketepatan, kelincahan, dan kerja sama tim. Bola digunakan untuk latihan dribbling, passing, dan shooting, sedangkan lapangan berukuran 28 meter × 15 meter dengan ring setinggi 3,05 meter menjadi area utama permainan.',
        'size' => [
            [
                'value' => '28 m',
                'label' => 'Panjang Lapangan'
            ],
            [
                'value' => '15 m',
                'label' => 'Lebar Lapangan'
            ],
            [
                'value' => '3.05 m',
                'label' => 'Tinggi Ring'
            ]
        ],
        'points' => [
            'Bola basket digunakan untuk latihan dribbling, passing, shooting, dan permainan sederhana.',
            'Ring dan papan pantul membantu siswa berlatih ketepatan tembakan.',
            'Cone dapat digunakan untuk membuat lintasan latihan dribbling dan kelincahan.',
            'Lapangan bola basket berbentuk persegi panjang dengan ukuran standar panjang 28 meter dan lebar 15 meter.',
            'Setiap bagian lapangan seperti garis tengah, daerah tiga angka, dan area tembakan bebas memiliki fungsi dalam permainan.',
            'Permukaan lapangan harus rata, aman, dan nyaman agar siswa dapat bergerak dengan baik saat bermain.'
        ],
        'field_parts' => [
            'Garis tengah',
            'Lingkaran tengah',
            'Area tiga angka',
            'Garis tembakan bebas',
            'Papan pantul',
            'Ring basket'
        ],
        'funfact' => 'Latihan dribbling membangun koordinasi mata dan tangan sekaligus melatih kontrol tubuh, sedangkan lapangan yang dipahami dengan baik membantu siswa menyusun strategi dan kerja sama tim.'
    ],
    [
        'id' => 'permainan-sepak-bola',
        'thumb' => 'assets/sarana/3833496a-a1b8-428f-9202-79f8671928b7_169.jpeg',
        'image' => 'assets/sarana/lapangan1.jpg',
        'image2' => 'assets/sarana/lapangan bola (1).png',
        'spec_image' => 'assets/sarana/spesifikasi bola sepak.jpg',
        'usage_image' => 'assets/sarana/teknik_dasar_sepak_bola.jpg',
        'label' => 'Bola Besar',
        'icon' => 'fa-futbol',
        'type' => 'Permainan Bola Besar',
        'title' => 'Permainan Sepak Bola',
        'layout' => 'facility',
        'description' => 'Materi lengkap sepak bola: teknik dasar, bola yang digunakan, ukuran lapangan, gawang, dan bagian-bagian lapangan dalam pembelajaran PJOK.',
        'summary' => 'Sepak bola adalah permainan beregu yang dimainkan oleh dua tim, masing-masing berisi sebelas pemain. Permainan ini menuntut kerja sama tim, ketepatan passing, kelincahan, dan daya tahan tubuh. Bola sepak berbentuk bulat dengan pola panel yang dirancang agar stabil saat menggelinding dan memantul, sedangkan lapangan berukuran panjang 105 meter dan lebar 68 meter dengan gawang setinggi 2,44 meter menjadi area utama permainan.',
        'size' => [
            [
                'value' => '105 m',
                'label' => 'Panjang Lapangan'
            ],
            [
                'value' => '68 m',
                'label' => 'Lebar Lapangan'
            ],
            [
                'value' => '2.44 m',
                'label' => 'Tinggi Gawang'
            ]
        ],
        'points' => [
            'Bola digunakan untuk latihan passing, controlling, dribbling, dan shooting.',
            'Cone dapat digunakan sebagai penanda lintasan atau area latihan.',
            'Rompi latihan membantu membedakan tim saat permainan berlangsung.',
            'Lapangan sepak bola memiliki ukuran standar dengan panjang 100–110 meter dan lebar 64–75 meter.',
            'Gawang, kotak penalti, garis tengah, dan lingkaran tengah memiliki fungsi masing-masing dalam permainan.',
            'Lapangan harus aman, bersih, dan terawat agar nyaman digunakan siswa saat bermain.'
        ],
        'field_parts' => [
            'Garis tengah',
            'Lingkaran tengah',
            'Kotak penalti',
            'Titik penalti',
            'Gawang',
            'Area sudut'
        ],
        'funfact' => 'Permainan sepak bola tidak hanya melatih teknik, tetapi juga komunikasi dan pengambilan keputusan cepat, sedangkan lapangan yang dipahami dengan baik membantu siswa menyusun strategi dan kerja sama tim.'
    ],
    [
        'id' => 'permainan-bola-voli',
        'thumb' => 'assets/sarana/bola voly.jpg',
        'image' => 'assets/sarana/lapangan4.jpg',
        'image2' => 'assets/sarana/lapangan voly.png',
        'spec_image' => 'assets/sarana/spesifikasi bola voli.jpg',
        'usage_image' => 'assets/sarana/images.png',
        'label' => 'Bola Besar',
        'icon' => 'fa-volleyball',
        'type' => 'Permainan Bola Besar',
        'title' => 'Permainan Bola Voli',
        'layout' => 'facility',
        'description' => 'Materi lengkap bola voli: teknik dasar, bola dan net yang digunakan, ukuran lapangan, serta bagian-bagian lapangan dalam pembelajaran PJOK.',
        'summary' => 'Bola voli adalah permainan beregu yang dimainkan oleh dua tim, masing-masing berisi enam pemain di lapangan. Permainan ini menuntut kerja sama tim, kecepatan reaksi, dan penguasaan teknik dasar seperti servis, passing, smash, dan block. Bola voli terbuat dari bahan kulit atau sintetis yang empuk dan ringan, sedangkan lapangan berukuran panjang 18 meter dan lebar 9 meter dengan net setinggi 2,43 meter untuk putra menjadi area utama permainan.',
        'size' => [
            [
                'value' => '18 m',
                'label' => 'Panjang Lapangan'
            ],
            [
                'value' => '9 m',
                'label' => 'Lebar Lapangan'
            ],
            [
                'value' => '2.43 m',
                'label' => 'Tinggi Net Putra'
            ]
        ],
        'points' => [
            'Bola digunakan untuk latihan passing bawah, passing atas, servis, dan smash.',
            'Net menjadi pembatas permainan sekaligus target arah pukulan.',
            'Cone dapat digunakan untuk menentukan posisi dan zona latihan siswa.',
            'Lapangan bola voli memiliki bentuk persegi panjang dengan ukuran standar panjang 18 meter dan lebar 9 meter.',
            'Setiap bagian lapangan seperti garis tengah, garis serang, area servis, dan garis batas memiliki fungsi penting dalam permainan.',
            'Lapangan harus memiliki permukaan yang rata, aman, dan nyaman agar siswa dapat melakukan gerakan dasar bola voli dengan baik.'
        ],
        'field_parts' => [
            'Garis batas lapangan',
            'Garis tengah',
            'Garis serang',
            'Area servis',
            'Tiang net',
            'Net bola voli'
        ],
        'funfact' => 'Passing yang baik membutuhkan posisi tubuh seimbang dan koordinasi kedua lengan, dan pukulan smash (spike) bola voli dapat membuat bola meluncur hingga kecepatan lebih dari 130 km/jam. Lapangan yang dipahami dengan baik membantu siswa memahami rotasi pemain, kerja sama tim, dan strategi permainan.'
    ],

    [
        'id'=>'permainan-tolak-peluru',
        'thumb'=>'assets/sarana/peluru.jpg',
        'image'=>'assets/sarana/lapangan 8.jpg',
        'image2'=>'assets/sarana/lapangan tolak peluru.jpg',
        'usage_image'=>'assets/sarana/tolak peluru.jpg',
        'label'=>'Bola Kecil',
        'icon'=>'fa-bullseye',
        'type'=>'Nomor Atletik',
        'title'=>'Permainan Tolak Peluru',
        'layout'=>'facility',
        'description'=>'Materi lengkap tolak peluru: teknik dasar, peluru yang digunakan, ukuran lingkaran tolakan, sektor pendaratan, dan bagian lapangan dalam pembelajaran PJOK.',
        'summary'=>'Tolak peluru adalah nomor atletik yang dilakukan dengan cara mendorong (menolak) bola peluru menggunakan satu tangan dari bahu sejauh mungkin, bukan dilempar. Olahraga ini melatih kekuatan, koordinasi gerak, keseimbangan, dan kemampuan eksplosif siswa. Peluru berbentuk bulat dan terbuat dari logam kuat seperti besi atau baja, sedangkan lapangan tolak peluru terdiri dari lingkaran tolakan berdiameter 2,135 meter dan sektor pendaratan bersudut 34,92° sebagai area utama perlombaan.',
        'size'=>[
            [
                'value'=>'2.135 m',
                'label'=>'Diameter Lingkaran Tolakan'
            ],
            [
                'value'=>'34.92°',
                'label'=>'Sudut Sektor Pendaratan'
            ],
            [
                'value'=>'25 m',
                'label'=>'Panjang Area Pendaratan'
            ]
        ],
        'points'=>[
            'Bola tolak peluru berbentuk bulat dan terbuat dari bahan logam yang kuat seperti besi atau baja.',
            'Teknik dasar tolak peluru meliputi cara memegang peluru, sikap awalan, gerakan meluncur (glide), dan gerakan mendorong dari bahu.',
            'Penggunaan bola harus disesuaikan dengan usia dan kemampuan siswa agar aman saat latihan.',
            'Lapangan tolak peluru terdiri dari lingkaran tolakan, papan batas tolakan, dan sektor pendaratan tempat jatuhnya peluru.',
            'Lingkaran tolakan menjadi area atlet melakukan gerakan persiapan dan tolakan tanpa melewati batas yang telah ditentukan.',
            'Area pendaratan harus memiliki permukaan yang aman dan jelas agar jarak hasil tolakan dapat diukur dengan tepat.'
        ],
        'field_parts'=>[
            'Lingkaran tolakan',
            'Balok batas tolakan',
            'Sektor pendaratan',
            'Garis sektor',
            'Area pengukuran',
            'Lapangan awalan'
        ],
        'funfact'=>'Tolak peluru bukan dilakukan dengan melempar, tetapi dengan gerakan mendorong bola menggunakan satu tangan dari bahu hingga mencapai jarak sejauh mungkin, sedangkan lapangan yang dipahami dengan baik membantu siswa mengembangkan kekuatan tubuh, koordinasi gerak, keseimbangan, serta teknik eksplosif.'
    ],

    [
        'id'=>'permainan-bulu-tangkis',
        'thumb'=>'assets/sarana/raket.jpg',
        'image'=>'assets/sarana/lapangan 3.jpg',
        'image2'=>'assets/sarana/lapangan bultang.png',
        'usage_image'=>'assets/sarana/bultang.jpg',
        'label'=>'Bola Kecil',
        'icon'=>'fa-shuttlecock',
        'type'=>'Permainan Bola Kecil',
        'title'=>'Permainan Bulu Tangkis',
        'layout'=>'facility',
        'description'=>'Materi lengkap bulu tangkis: teknik dasar, raket dan shuttlecock yang digunakan, ukuran lapangan, serta bagian-bagian lapangan dalam pembelajaran PJOK.',
        'summary'=>'Bulu tangkis adalah permainan olahraga yang dimainkan oleh dua pemain (tunggal) atau dua pasangan (ganda) yang saling berhadapan. Permainan ini menuntut kecepatan gerak, kelincahan, ketepatan pukulan, dan koordinasi tubuh. Pemain memukul shuttlecock menggunakan raket agar melewati net dan jatuh di area lawan, sedangkan lapangan berukuran panjang 13,40 meter dan lebar 6,10 meter untuk permainan ganda dengan net setinggi 1,55 meter menjadi area utama permainan.',
        'size'=>[
            [
                'value'=>'13.40 m',
                'label'=>'Panjang Lapangan'
            ],
            [
                'value'=>'6.10 m',
                'label'=>'Lebar Lapangan Ganda'
            ],
            [
                'value'=>'1.55 m',
                'label'=>'Tinggi Net'
            ]
        ],
        'points'=>[
            'Raket bulu tangkis memiliki kepala raket berbentuk oval atau isometrik dengan senar sebagai media pemukul shuttlecock.',
            'Shuttlecock berbentuk kerucut dengan bagian bulu dan kepala gabus yang berfungsi menjaga arah serta kecepatan saat dipukul.',
            'Teknik dasar bulu tangkis meliputi pegangan raket (grip), servis, pukulan forehand, backhand, smash, dan drop shot.',
            'Lapangan bulu tangkis berbentuk persegi panjang dengan ukuran standar panjang 13,40 meter dan lebar 6,10 meter untuk permainan ganda.',
            'Lapangan memiliki garis pembatas untuk permainan tunggal dan ganda, area servis pendek, area servis panjang, serta garis tengah lapangan.',
            'Lapangan harus memiliki permukaan yang rata, tidak licin, dan aman agar siswa dapat bergerak dengan baik saat bermain.'
        ],
        'field_parts'=>[
            'Garis batas lapangan',
            'Garis servis pendek',
            'Garis servis panjang',
            'Garis tengah',
            'Area servis',
            'Tiang net',
            'Net bulu tangkis'
        ],
        'funfact'=>'Kecepatan shuttlecock dalam permainan bulu tangkis dapat sangat tinggi sehingga pemain membutuhkan refleks, konsentrasi, dan koordinasi tubuh yang baik untuk mengembalikan pukulan lawan, sedangkan lapangan yang dipahami dengan baik membantu siswa mengatur posisi dan menyusun strategi permainan.'
    ],

    [
        'id'=>'Lapangan Lari',
        'image'=>'assets/sarana/lapangan5.jpg',
        'image2'=>'assets/sarana/lapangan lari sprint.jpg',
        'label'=>'Fasilitas',
        'icon'=>'fa-person-running',
        'type'=>'Sarana Fasilitas',
        'title'=>'Lapangan Lari Atletik',
        'layout'=>'facility',
        'description'=>'Mengenal bagian lapangan lari atletik, ukuran lintasan, jalur pelari, garis start, garis finis, dan fasilitas pendukung dalam pembelajaran PJOK.',
        'summary'=>'Lapangan lari merupakan sarana utama dalam pembelajaran PJOK yang digunakan untuk latihan aktivitas atletik seperti lari jarak pendek, lari jarak menengah, dan lari estafet. Dengan memahami bagian lintasan, siswa dapat mengetahui aturan jalur, teknik berlari, serta cara melakukan perlombaan lari dengan benar.',
        'size'=>[
            [
                'value'=>'400 m',
                'label'=>'Panjang Lintasan Standar'
            ],

            [
                'value'=>'1.22 m',
                'label'=>'Lebar Setiap Jalur'
            ],

            [
                'value'=>'8 Jalur',
                'label'=>'Jumlah Jalur Lari Umum'
            ]
        ],

        'points'=>[
            'Lapangan lari atletik memiliki lintasan berbentuk oval dengan panjang standar 400 meter untuk satu putaran penuh.',
            'Setiap jalur lari memiliki garis pembatas yang berfungsi menjaga posisi pelari agar tetap sesuai aturan perlombaan.',
            'Lintasan harus memiliki permukaan yang rata, aman, dan tidak licin agar siswa dapat melakukan aktivitas berlari dengan nyaman dan mengurangi risiko cedera.'
        ],

        'field_parts'=>[
            'Garis start',
            'Garis finis',
            'Lintasan lari',
            'Jalur pelari',
            'Area tikungan',
            'Area pemanasan'
        ],
        'funfact'=>'Lapangan lari membantu siswa meningkatkan kecepatan, daya tahan, koordinasi gerak, serta melatih sportivitas dan disiplin dalam aktivitas atletik.'
    ],

    [
        'id'=>'Lapangan Lompat Jauh',
        'image'=>'assets/sarana/lapangan 6.jpg',
        'image2'=>'assets/sarana/lapangan lompat jauh.jpg',
        'label'=>'Fasilitas',
        'icon'=>'fa-person-running',
        'type'=>'Sarana Fasilitas',
        'title'=>'Lapangan Lompat Jauh',
        'layout'=>'facility',
        'description'=>'Mengenal bagian lapangan lompat jauh, ukuran lintasan awalan, papan tolakan, bak pasir, dan fasilitas pendukung dalam pembelajaran PJOK.',
        'summary'=>'Lapangan lompat jauh merupakan sarana utama dalam pembelajaran PJOK yang digunakan untuk melatih kemampuan atletik seperti kecepatan awalan, kekuatan tolakan, keseimbangan tubuh, dan teknik pendaratan. Dengan memahami bagian lapangan, siswa dapat mengetahui fungsi lintasan awalan, papan tolakan, serta area pendaratan dalam olahraga lompat jauh.',
        'size'=>[

            [
                'value'=>'40 m',
                'label'=>'Panjang Lintasan Awalan'
            ],

            [
                'value'=>'1.22 m',
                'label'=>'Lebar Lintasan Awalan'
            ],

            [
                'value'=>'9 m',
                'label'=>'Panjang Bak Pasir'
            ]
        ],

        'points'=>[
            'Lapangan lompat jauh terdiri dari lintasan awalan, papan tolakan, dan bak pasir sebagai tempat pendaratan atlet.',
            'Papan tolakan digunakan sebagai batas melakukan tolakan agar lompatan dapat dihitung secara sah dalam perlombaan.',
            'Area pendaratan berupa bak pasir harus memiliki pasir yang cukup lembut, rata, dan aman untuk mengurangi risiko cedera saat siswa melakukan pendaratan.'
        ],

        'field_parts'=>[
            'Lintasan awalan',
            'Garis batas awalan',
            'Papan tolakan',
            'Area tolakan',
            'Bak pasir',
            'Area pendaratan'
        ],
        'funfact'=>'Lapangan lompat jauh membantu siswa mengembangkan kecepatan, kekuatan otot kaki, koordinasi gerak, keseimbangan, serta keberanian dalam melakukan gerakan atletik.'
    ],

    [
        'id'=>'Kolam Renang',
        'image'=>'assets/sarana/lapangan7.jpg',
        'image2'=>'assets/sarana/kolam renang.jpg',
        'label'=>'Fasilitas',
        'icon'=>'fa-person-swimming',
        'type'=>'Sarana Fasilitas',
        'title'=>'Kolam Renang',
        'layout'=>'facility',
        'description'=>'Mengenal bagian kolam renang, ukuran, area lintasan, fasilitas keselamatan, dan perlengkapan pendukung dalam pembelajaran PJOK.',
        'summary'=>'Kolam renang merupakan salah satu sarana penting dalam pembelajaran PJOK yang digunakan untuk melatih kemampuan dasar berenang seperti mengapung, meluncur, gerakan kaki, dan teknik berbagai gaya renang. Dengan mengenal bagian kolam renang, siswa dapat memahami area latihan, aturan keselamatan, serta fasilitas pendukung dalam aktivitas olahraga air.',
        'size'=>[
            [
                'value'=>'50 m',
                'label'=>'Panjang Kolam Standar'
            ],

            [
                'value'=>'25 m',
                'label'=>'Lebar Kolam Standar'
            ],

            [
                'value'=>'8 Jalur',
                'label'=>'Jumlah Lintasan Renang'
            ]
        ],

        'points'=>[
            'Kolam renang standar memiliki bentuk persegi panjang dengan area lintasan yang digunakan untuk perlombaan maupun pembelajaran aktivitas air.',
            'Setiap bagian kolam seperti garis lintasan, balok start, dan papan pembatas memiliki fungsi untuk membantu kegiatan renang berjalan dengan aman dan tertib.',
            'Kolam renang harus memiliki kualitas air yang bersih, kedalaman yang sesuai, serta fasilitas keselamatan agar nyaman digunakan oleh siswa.'
        ],

        'field_parts'=>[
            'Lintasan renang',
            'Garis pembatas lintasan',
            'Balok start',
            'Dinding kolam',
            'Area kedalaman kolam',
            'Papan renang'
        ],
        'funfact'=>'Kolam renang membantu siswa meningkatkan kebugaran tubuh, koordinasi gerak, kekuatan otot, serta melatih keberanian dan keselamatan saat beraktivitas di air.'
    ],

    [
        'id'=>'permainan-kasti',
        'thumb'=>'assets/sarana/kasti.jpg',
        'image'=>'assets/sarana/lapangan 9.jpg',
        'image2'=>'assets/sarana/lapanga baseball.jpg',
        'usage_image'=>'assets/sarana/kasti1.jpg',
        'label'=>'Bola Kecil',
        'icon'=>'fa-baseball',
        'type'=>'Permainan Bola Kecil',
        'title'=>'Permainan Kasti',
        'layout'=>'facility',
        'description'=>'Materi lengkap kasti: teknik dasar, bola dan pemukul yang digunakan, ukuran lapangan, tiang hinggap, serta bagian lapangan dalam pembelajaran PJOK.',
        'summary'=>'Kasti adalah permainan beregu yang dimainkan oleh dua tim, yaitu tim pemukul dan tim penjaga. Permainan ini menuntut koordinasi mata dan tangan, ketepatan gerak, kecepatan berlari, serta kerja sama antaranggota tim. Pemain memukul bola menggunakan pemukul lalu berlari menuju tiang hinggap, sedangkan lapangan kasti berukuran panjang 60 meter dan lebar 30 meter dengan jarak antartiang hinggap 5 meter menjadi area utama permainan.',
        'size'=>[
            [
                'value'=>'60 m',
                'label'=>'Panjang Lapangan'
            ],
            [
                'value'=>'30 m',
                'label'=>'Lebar Lapangan'
            ],
            [
                'value'=>'5 m',
                'label'=>'Jarak Tiang Hinggap'
            ]
        ],
        'points'=>[
            'Bola kasti berbentuk bulat dengan ukuran kecil dan ringan sehingga mudah dilempar, dipukul, dan ditangkap oleh siswa saat bermain.',
            'Pemukul kasti biasanya berbentuk panjang dan terbuat dari bahan ringan seperti kayu atau bahan sintetis yang kuat agar mudah digunakan saat memukul bola.',
            'Sarung tangan digunakan untuk membantu menangkap bola serta melindungi tangan pemain dari benturan saat menerima lemparan.',
            'Teknik dasar kasti meliputi memukul bola, melempar, menangkap, dan berlari menuju tiang hinggap.',
            'Lapangan kasti memiliki bentuk persegi panjang yang terdiri dari area permainan, ruang pemukul, ruang bebas, dan area pemberhentian pelari.',
            'Setiap bagian lapangan seperti garis batas, tiang hinggap, dan ruang pemukul memiliki fungsi penting dalam jalannya permainan kasti.'
        ],
        'field_parts'=>[
            'Ruang pemukul',
            'Ruang pelambung',
            'Tiang hinggap',
            'Garis batas lapangan',
            'Ruang bebas',
            'Area permainan'
        ],
        'funfact'=>'Permainan kasti menggabungkan beberapa keterampilan dasar seperti melempar, menangkap, memukul, dan berlari sehingga dapat melatih koordinasi tubuh serta kerja sama antaranggota tim, sedangkan lapangan yang dipahami dengan baik membantu siswa mengatur posisi dan menyusun strategi permainan.'
    ],

    [
        'id'=>'permainan-tenis-meja',
        'thumb'=>'assets/sarana/tenismeja.jpg',
        'image'=>'assets/sarana/lapangan 10.jpg',
        'image2'=>'assets/sarana/lapangan tenis meja.jpg',
        'usage_image'=>'assets/sarana/tenismeja1.jpg',
        'label'=>'Bola Kecil',
        'icon'=>'fa-table-tennis-paddle-ball',
        'type'=>'Permainan Bola Kecil',
        'title'=>'Permainan Tenis Meja',
        'layout'=>'facility',
        'description'=>'Materi lengkap tenis meja: teknik dasar, bet dan bola yang digunakan, ukuran meja, net, serta area permainan dalam pembelajaran PJOK.',
        'summary'=>'Tenis meja adalah permainan olahraga yang dimainkan oleh dua pemain (tunggal) atau dua pasangan (ganda) yang saling berhadapan di seberang meja. Permainan ini menuntut kecepatan reaksi, koordinasi mata dan tangan, konsentrasi, serta penguasaan teknik pukulan. Pemain memukul bola menggunakan bet agar melewati net dan memantul di area lawan, sedangkan meja berukuran panjang 2,74 meter, lebar 1,525 meter, dan tinggi 76 cm dengan net setinggi 15,25 cm menjadi area utama permainan.',
        'size'=>[
            [
                'value'=>'2.74 m',
                'label'=>'Panjang Meja'
            ],
            [
                'value'=>'1.525 m',
                'label'=>'Lebar Meja'
            ],
            [
                'value'=>'76 cm',
                'label'=>'Tinggi Meja'
            ]
        ],
        'points'=>[
            'Bola tenis meja berbentuk bulat dengan ukuran kecil dan ringan, biasanya berwarna putih atau oranye, sehingga mudah terlihat saat permainan berlangsung.',
            'Bet tenis meja memiliki permukaan datar yang dilapisi karet khusus untuk menghasilkan variasi pukulan seperti forehand, backhand, dan spin.',
            'Teknik dasar tenis meja meliputi pegangan bet (grip), servis, pukulan forehand, backhand, block, dan smash.',
            'Meja tenis meja berbentuk persegi panjang dengan permukaan datar yang dibagi menjadi dua bagian oleh net.',
            'Setiap bagian meja memiliki garis tengah dan garis tepi yang berfungsi menentukan area permainan tunggal maupun ganda.',
            'Area permainan harus memiliki ruang gerak yang cukup, pencahayaan baik, dan lantai yang aman agar siswa dapat bermain dengan nyaman.'
        ],
        'field_parts'=>[
            'Permukaan meja',
            'Garis tepi meja',
            'Garis tengah',
            'Net',
            'Tiang net',
            'Area permainan'
        ],
        'funfact'=>'Dalam tenis meja, putaran bola (spin) menjadi salah satu teknik penting yang dapat memengaruhi arah dan kecepatan bola sehingga pemain perlu menguasai kontrol bet dengan baik, sedangkan meja dan area permainan yang dipahami dengan baik membantu siswa mengatur posisi serta menyusun strategi permainan.'
    ],

    [
        'id'=>'Matras Senam',
        'image'=>'assets/sarana/senam.jpg',
        'image2'=>'assets/sarana/senam1.jpg',
        'label'=>'Peralatan',
        'icon'=>'fa-person-falling',
        'type'=>'Peralatan Senam',
        'title'=>'Matras Senam',
        'description'=>'Mengenal bentuk, ukuran, fungsi, dan penggunaan matras senam dalam pembelajaran aktivitas senam PJOK.',
        'summary'=>'Matras senam merupakan salah satu peralatan penting dalam pembelajaran PJOK yang digunakan sebagai alas saat melakukan berbagai gerakan senam seperti berguling, sikap lilin, kayang, dan latihan keseimbangan. Matras membantu memberikan keamanan, kenyamanan, serta mengurangi risiko cedera saat siswa melakukan aktivitas gerak.',
        'points'=>[
            'Matras senam memiliki permukaan yang empuk dan tidak licin sehingga memberikan perlindungan saat siswa melakukan gerakan senam.',
            'Matras digunakan sebagai alas untuk berbagai aktivitas seperti senam lantai, latihan kelenturan, keseimbangan, dan gerakan akrobatik dasar.',
            'Penggunaan matras harus memperhatikan kondisi kebersihan, ketebalan, dan keamanan agar latihan dapat dilakukan dengan nyaman.'
        ],

        'funfact'=>'Matras senam membantu siswa lebih percaya diri dalam melakukan gerakan karena memberikan rasa aman saat melakukan latihan yang melibatkan jatuhan atau perubahan posisi tubuh.'
    ],

    [
        'id'=>'Kotak P3K',
        'image'=>'assets/sarana/kotak P3K.jpg',
        'image2'=>'assets/sarana/p3k1.jpg',
        'label'=>'Peralatan',
        'icon'=>'fa-kit-medical',
        'type'=>'Peralatan Keselamatan',
        'title'=>'Kotak P3K',
        'description'=>'Mengenal fungsi, isi, dan penggunaan kotak P3K sebagai fasilitas keselamatan dalam pembelajaran PJOK.',
        'summary'=>'Kotak P3K merupakan fasilitas keselamatan yang digunakan untuk memberikan pertolongan pertama ketika terjadi cedera ringan selama kegiatan pembelajaran PJOK. Ketersediaan kotak P3K membantu menjaga keamanan siswa saat melakukan aktivitas olahraga seperti permainan, atletik, senam, maupun aktivitas fisik lainnya.',
        'points'=>[
            'Kotak P3K berisi perlengkapan pertolongan pertama seperti perban, plester, antiseptik, kasa, dan perlengkapan dasar lainnya untuk menangani cedera ringan.',
            'Kotak P3K harus ditempatkan di lokasi yang mudah dijangkau agar dapat digunakan dengan cepat ketika terjadi kecelakaan atau cedera saat kegiatan olahraga.',
            'Penggunaan perlengkapan P3K harus dilakukan sesuai kebutuhan dan tetap memperhatikan kebersihan serta keamanan dalam memberikan pertolongan.'
        ],
        'funfact'=>'Kotak P3K menjadi salah satu fasilitas penting dalam pembelajaran PJOK karena membantu menciptakan lingkungan olahraga yang aman, nyaman, dan siap menghadapi risiko cedera ringan.'
    ],

    [
        'id'=>'Kerucut Latihan',
        'image'=>'assets/sarana/cone.jpg',
        'image2'=>'assets/sarana//cone1.jpg',
        'label'=>'Peralatan',
        'icon'=>'fa-traffic-cone',
        'type'=>'Peralatan Olahraga',
        'title'=>'Cone atau Kerucut Latihan',
        'description'=>'Mengenal bentuk, fungsi, dan penggunaan cone atau kerucut latihan sebagai alat bantu dalam berbagai aktivitas olahraga PJOK.',
        'summary'=>'Cone atau kerucut latihan merupakan salah satu peralatan pendukung dalam pembelajaran PJOK yang digunakan untuk membuat batas area, mengatur jalur latihan, serta melatih kecepatan, kelincahan, dan koordinasi gerak siswa. Cone sering digunakan dalam latihan sepak bola, bola basket, atletik, kebugaran jasmani, dan berbagai aktivitas olahraga lainnya.',
        'points'=>[
            'Cone olahraga memiliki bentuk kerucut dengan warna cerah sehingga mudah terlihat sebagai tanda atau pembatas area latihan.',
            'Cone digunakan untuk berbagai latihan seperti dribbling, zig-zag, lari kelincahan, pengaturan posisi, dan permainan modifikasi.',
            'Penggunaan cone membantu guru mengatur aktivitas olahraga agar lebih terstruktur, aman, dan mudah dipahami oleh siswa.'
        ],

        'funfact'=>'Cone latihan merupakan peralatan sederhana tetapi memiliki banyak fungsi karena dapat digunakan untuk melatih kecepatan, kelincahan, perubahan arah, serta kemampuan membaca situasi dalam permainan olahraga.'
    ],

    [
        'id'=>'Tongkat Estafet',
        'image'=>'assets/sarana/tongkat estafet.jpg',
        'image2'=>'assets/sarana/estafet1.jpg',
        'label'=>'Peralatan',
        'icon'=>'fa-person-running',
        'type'=>'Peralatan Atletik',
        'title'=>'Tongkat Estafet',
        'description'=>'Mengenal bentuk, ukuran, fungsi, dan penggunaan tongkat estafet dalam pembelajaran olahraga atletik nomor lari estafet PJOK.',
        'summary'=>'Tongkat estafet merupakan peralatan utama dalam cabang olahraga atletik nomor lari estafet. Tongkat ini digunakan sebagai benda yang dipindahkan antar pelari dalam satu tim melalui teknik pergantian yang tepat. Penggunaan tongkat estafet membantu siswa melatih kecepatan, koordinasi, kerja sama tim, dan ketepatan saat melakukan pergantian pelari.',
        'points'=>[
            'Tongkat estafet berbentuk tabung panjang dan ringan yang biasanya terbuat dari bahan seperti aluminium atau plastik kuat sehingga mudah dibawa saat berlari.',
            'Tongkat estafet digunakan dalam perlombaan lari beregu dengan cara diberikan dari satu pelari ke pelari berikutnya di area pergantian.',
            'Teknik memegang, membawa, dan menyerahkan tongkat harus dilakukan dengan tepat agar pergantian berjalan cepat dan tidak terjadi kesalahan.'
        ],

        'funfact'=>'Dalam lari estafet, kecepatan tim tidak hanya ditentukan oleh kemampuan berlari, tetapi juga oleh kerja sama dan ketepatan saat melakukan pergantian tongkat antaranggota tim.'
    ],

    [
        'id'=>'kebugaran',
        'image'=>'assets/sarana/latihan kebugaran.jpg',
        'label'=>'Kebugaran',
        'icon'=>'fa-dumbbell',
        'type'=>'Kebugaran Jasmani',
        'title'=>'Latihan Kebugaran',
        'layout'=>'fitness',
        'description'=>'Mengenal berbagai sarana yang digunakan untuk meningkatkan kebugaran jasmani siswa SMP.',
        'summary'=>'Sarana kebugaran digunakan untuk membantu latihan kekuatan, daya tahan, kelincahan, koordinasi, dan kemampuan fisik siswa secara bertahap.',
        'fitness_tools'=>[
            [
                'image'=>'assets/sarana/skipping rope.jpg',
                'name'=>'Skipping Rope',
                'desc'=>'Melatih daya tahan dan koordinasi tubuh.'
            ],

            [
                'image'=>'assets/sarana/resistance band.jpg',
                'name'=>'Resistance Band',
                'desc'=>'Melatih kekuatan otot dengan hambatan ringan.'
            ],

            [
                'image'=>'assets/sarana/dumbell.jpg',
                'name'=>'Dumbbell Ringan',
                'desc'=>'Melatih kekuatan tangan dan bahu.'
            ]
        ],

        'components'=>[
            'Kekuatan otot',
            'Daya tahan tubuh',
            'Kelincahan',
            'Koordinasi gerak'
        ],

        'points'=>[
            'Latihan dilakukan sesuai kemampuan fisik siswa.',
            'Gunakan alat dengan teknik yang benar.',
            'Lakukan pemanasan sebelum latihan.'
        ],

        'funfact'=>'Latihan kebugaran secara rutin membantu tubuh menjadi lebih kuat dan aktif dalam melakukan kegiatan sehari-hari.'
    ],

    [
        'id'=>'kardiovaskular',
        'image'=>'assets/sarana/latihan paru2.jpg',
        'label'=>'kebugaran',
        'icon'=>'fa-heart-pulse',
        'type'=>'Daya Tahan Jantung & Paru-Paru',
        'title'=>'Latihan Kardiovaskular',
        'layout'=>'fitness',

        'description'=>'Mengenal berbagai sarana dan prasarana yang digunakan untuk melatih daya tahan jantung dan paru-paru siswa SMP.',

        'summary'=>'Latihan kardiovaskular bertujuan meningkatkan kemampuan jantung, paru-paru, dan sistem peredaran darah dalam memasok oksigen ke tubuh selama aktivitas fisik berlangsung.',

        'fitness_tools'=>[
            [
                'image'=>'assets/sarana/jogging.jpg',
                'name'=>'Jogging',
                'desc'=>'Melancarkan aliran darah serta mengoptimalkan kerja otot, jantung, dan latihan daya tahan secara bertahap.'
            ],

            [
                'image'=>'assets/sarana/skipping rope.jpg',
                'name'=>'Skipping Rope',
                'desc'=>'Membantu meningkatkan daya tahan jantung dan paru-paru melalui gerakan melompat secara berulang.'
            ],

            [
                'image'=>'assets/sarana/cone.jpg',
                'name'=>'Latihan Cone',
                'desc'=>'Digunakan sebagai penanda lintasan pada latihan shuttle run, lari interval, dan berbagai latihan kardiovaskular.'
            ]
        ],

        'components'=>[
            'Daya tahan jantung',
            'Daya tahan paru-paru',
            'Kemampuan tubuh menggunakan oksigen',
            'Daya tahan melakukan aktivitas fisik'
        ],

        'points'=>[
            'Lakukan pemanasan sebelum memulai latihan.',
            'Sesuaikan intensitas latihan dengan kemampuan fisik siswa.',
            'Atur waktu latihan dan waktu istirahat secara seimbang.',
            'Gunakan lintasan dan peralatan dengan aman.',
            'Lakukan pendinginan setelah latihan selesai.'
        ],

        'funfact'=>'Latihan seperti jogging, skipping, dan lari secara teratur dapat membantu meningkatkan kemampuan jantung dan paru-paru dalam memasok oksigen ke seluruh tubuh.'
    ],

   [
        'id'=>'kekuatan-daya-tahan-otot',
        'image'=>'assets/sarana/Latihan Kekuatan dan Daya Tahan Otot.jpg',
        'label'=>'Kebugaran',
        'icon'=>'fa-dumbbell',
        'type'=>'Kekuatan & Daya Tahan Otot',
        'title'=>'Latihan Kekuatan & Daya Tahan Otot',
        'layout'=>'fitness',
        'description'=>'Mengenal berbagai sarana dan prasarana yang digunakan untuk melatih kekuatan serta daya tahan otot siswa SMP.',

        'summary'=>'Latihan kekuatan dan daya tahan otot bertujuan meningkatkan kemampuan otot dalam menghasilkan tenaga serta mempertahankan aktivitas fisik secara berulang dalam waktu tertentu.',

        'fitness_tools'=>[
            [
                'image'=>'assets/sarana/matras senam.jpg',
                'name'=>'Matras Senam',
                'desc'=>'Digunakan sebagai alas untuk latihan seperti sit-up, push-up, plank, dan back-up agar latihan lebih aman dan nyaman.'
            ],

            [
                'image'=>'assets/sarana/pull up bar.jpg',
                'name'=>'Palang Tunggal (Pull-Up Bar)',
                'desc'=>'Digunakan untuk latihan pull-up yang membantu melatih kekuatan dan daya tahan otot lengan, bahu, punggung, serta tubuh bagian atas.'
            ],

        ],

        'components'=>[
            'Kekuatan otot lengan dan bahu',
            'Kekuatan otot perut dan punggung',
            'Kekuatan otot tungkai',
            'Daya tahan otot',
            'Stabilitas dan keseimbangan tubuh'
        ],

        'points'=>[
            'Lakukan pemanasan sebelum memulai latihan.',
            'Gunakan sarana sesuai fungsi dan teknik yang benar.',
            'Sesuaikan jumlah pengulangan dengan kemampuan fisik siswa.',
            'Berikan waktu istirahat yang cukup di antara latihan.',
            'Pastikan matras, palang tunggal, dan bangku dalam kondisi aman sebelum digunakan.'
        ],

        'funfact'=>'Latihan kekuatan dan daya tahan otot secara rutin membantu siswa melakukan aktivitas seperti berlari, melompat, membawa barang, dan mempertahankan postur tubuh dengan lebih baik.'
    ],

    [
        'id'=>'kelincahan-kecepatan',
        'image'=>'assets/sarana/Kelincahan & Kecepatan.jpg',
        'label'=>'Kebugaran',
        'icon'=>'fa-person-running',
        'type'=>'Kelincahan & Kecepatan',
        'title'=>'Latihan Kelincahan & Kecepatan',
        'layout'=>'fitness',

        'description'=>'Mengenal berbagai sarana dan prasarana yang digunakan untuk melatih kelincahan dan kecepatan gerak siswa SMP.',

        'summary'=>'Latihan kelincahan dan kecepatan bertujuan meningkatkan kemampuan siswa dalam bergerak cepat, mengubah arah dengan tepat, menjaga keseimbangan, serta merespons berbagai situasi gerak secara efektif.',

        'fitness_tools'=>[
            [
                'image'=>'assets/sarana/cone.jpg',
                'name'=>'Cone Latihan',
                'desc'=>'Digunakan sebagai penanda lintasan untuk latihan shuttle run, zig-zag run, dan perubahan arah dengan cepat.'
            ],

            [
                'image'=>'assets/sarana/agilty ladder.jpg',
                'name'=>'Agility Ladder',
                'desc'=>'Digunakan untuk melatih kecepatan langkah, koordinasi kaki, kelincahan, dan kemampuan mengubah pola gerakan.'
            ],

            [
                'image'=>'assets/sarana/stopwatch.jpg',
                'name'=>'Stopwatch',
                'desc'=>'Digunakan untuk mengukur waktu saat latihan sprint, shuttle run, dan berbagai latihan kecepatan lainnya.'
            ]
        ],

        'components'=>[
            'Kecepatan berlari',
            'Kelincahan mengubah arah',
            'Kecepatan reaksi',
            'Koordinasi gerak kaki',
            'Keseimbangan tubuh'
        ],

        'points'=>[
            'Lakukan pemanasan sebelum memulai latihan.',
            'Pastikan lintasan latihan tidak licin dan bebas dari benda berbahaya.',
            'Atur jarak cone dan agility ladder sesuai kemampuan siswa.',
            'Lakukan gerakan dengan teknik yang benar sebelum meningkatkan kecepatan.',
            'Berikan waktu istirahat yang cukup setelah latihan berintensitas tinggi.'
        ],

        'funfact'=>'Latihan kelincahan dan kecepatan membantu siswa bergerak lebih cepat dan mampu mengubah arah dengan baik dalam aktivitas seperti sepak bola, basket, bulu tangkis, dan berbagai permainan olahraga lainnya.'
    ],

    [
        'id'=>'senam-lantai',
        'image'=>'assets/sarana/cover senam.jpg',
        'label'=>'Senam',
        'icon'=>'fa-person-falling',
        'type'=>'Senam Lantai',
        'title'=>'Latihan Senam Lantai',
        'layout'=>'senam',
        'description'=>'Mengenal berbagai latihan dan sarana pendukung yang digunakan dalam aktivitas senam lantai untuk meningkatkan kekuatan, kelenturan, keseimbangan, dan koordinasi gerak siswa SMP.',
        'summary'=>'Senam lantai merupakan aktivitas olahraga yang dilakukan di atas permukaan lantai dengan berbagai gerakan tubuh seperti berguling, bertumpu, menahan posisi tubuh, serta latihan kekuatan. Latihan senam lantai membantu meningkatkan kekuatan otot, fleksibilitas, keseimbangan, koordinasi, dan kontrol tubuh siswa.',
        'senam_tools'=>[
            [
                'image'=>'assets/sarana/push up.jpg',
                'name'=>'Push Up',
                'desc'=>'Latihan menggunakan berat badan sendiri untuk meningkatkan kekuatan otot dada, bahu, lengan, dan daya tahan tubuh bagian atas.'
            ],

            [
                'image'=>'assets/sarana/sit up.jpg',
                'name'=>'Sit Up',
                'desc'=>'Latihan untuk memperkuat otot perut serta meningkatkan kemampuan tubuh dalam melakukan gerakan dengan kontrol yang baik.'
            ],

            [
                'image'=>'assets/sarana/back up.jpg',
                'name'=>'Back Up',
                'desc'=>'Latihan yang bertujuan memperkuat otot punggung dan membantu menjaga keseimbangan serta postur tubuh.'
            ],

            [
                'image'=>'assets/sarana/squat.jpg',
                'name'=>'Squat',
                'desc'=>'Latihan untuk meningkatkan kekuatan otot kaki, paha, dan pinggul yang mendukung berbagai gerakan senam.'
            ],

            [
                'image'=>'assets/sarana/plank.jpg',
                'name'=>'Plank',
                'desc'=>'Latihan menahan posisi tubuh untuk meningkatkan kekuatan otot inti, stabilitas, dan keseimbangan tubuh.'
            ],

            [
                'image'=>'assets/sarana/pull up.jpg',
                'name'=>'Pull Up',
                'desc'=>'Latihan menggunakan tumpuan tangan untuk meningkatkan kekuatan otot lengan, bahu, dan punggung bagian atas.'
            ]
        ],

        'components'=>[
            'Kekuatan otot',
            'Kelenturan tubuh',
            'Keseimbangan',
            'Koordinasi gerak',
            'Daya tahan tubuh'
        ],

        'points'=>[
            'Lakukan pemanasan sebelum melakukan aktivitas senam lantai.',
            'Gunakan matras atau permukaan yang aman untuk mengurangi risiko cedera.',
            'Lakukan setiap gerakan dengan teknik yang benar sesuai kemampuan siswa.',
            'Atur jumlah pengulangan latihan secara bertahap.',
            'Berikan waktu istirahat agar tubuh dapat melakukan pemulihan.'
        ],

        'funfact'=>'Senam lantai melatih kemampuan tubuh dalam mengontrol gerakan. Latihan seperti push up, plank, dan squat menjadi dasar untuk meningkatkan kekuatan serta kesiapan fisik dalam berbagai aktivitas olahraga.'
    ],

];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Sarana dan Prasarana - D-SPORT LIB</title>
    <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/sarana.css">
    <link rel="stylesheet" href="style/mobile.css">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <!-- HEADER KHUSUS SIDEBAR MOBILE -->
        <div class="sidebar-mobile-header">
            <div class="sidebar-mobile-brand">
                <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
                <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
            </div>
            <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Tutup menu sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="logo-area sidebar-desktop-logo">
            <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
            <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
        </div>

        <nav class="sidebar-menu">
            <?php foreach ($menu as $item): ?>
                <a href="<?= htmlspecialchars($item[0]) ?>" class="menu-item <?= $item[0] === 'sarana.php' ? 'active' : '' ?>">
                    <i class="fa-solid <?= htmlspecialchars($item[1]) ?>"></i>
                    <span><?= htmlspecialchars($item[2]) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="menu-title">KELAS</div>
            <?php foreach ($kelas as $item): ?>
                <a href="<?= htmlspecialchars($item[0]) ?>" class="menu-item">
                    <i class="fa-solid <?= htmlspecialchars($item[1]) ?>"></i>
                    <span><?= htmlspecialchars($item[2]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="tentang_kami.php" class="menu-item">
                <i class="fa-solid fa-circle-info"></i><span>Tentang Kami</span>
            </a>
            <a href="#" class="menu-item" id="helpButton">
                <i class="fa-solid fa-circle-question"></i><span>Bantuan</span>
            </a>
        </div>
    </aside>

    <!-- Overlay khusus sidebar mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu sidebar" aria-controls="sidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="mobile-logo">
                    <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
                    <div>
                        <strong>D-SPORT LIB</strong>
                        <small>Digital Library of Sport</small>
                    </div>
                </div>
            </div>
            <div class="topbar-right">
                <div class="notification-wrapper">
                    <button class="icon-button notification-button" id="notificationButton" type="button" aria-label="Notifikasi materi terbaru">
                        <i class="fa-solid fa-bell"></i>
                        <?php if ($jumlah_notifikasi > 0) { ?>
                            <span class="notification"><?= $jumlah_notifikasi > 99 ? '99+' : $jumlah_notifikasi; ?></span>
                        <?php } ?>
                    </button>

                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-panel-header">
                            <strong>Materi Terbaru</strong>
                            <span>Diunggah oleh guru</span>
                        </div>

                        <?php if (!empty($daftar_notifikasi)) { ?>
                            <?php foreach ($daftar_notifikasi as $notifikasi) { ?>
                                <a href="<?= notifikasiUrl($notifikasi['jenis'], (int) $notifikasi['id_materi']); ?>" class="notification-item" data-time="<?= (int) strtotime($notifikasi['created_at']); ?>">
                                    <i class="fa-solid <?= $notifikasi['jenis'] === 'video' ? 'fa-circle-play' : 'fa-book'; ?>"></i>
                                    <div>
                                        <strong><?= htmlspecialchars($notifikasi['judul']); ?></strong>
                                        <span><?= htmlspecialchars(implode(' · ', array_filter([$notifikasi['nama_kelas'] ?? '', $notifikasi['nama_guru'] ?? '', notifikasiWaktuLalu($notifikasi['created_at'])]))); ?></span>
                                    </div>
                                </a>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="notification-empty">Belum ada materi terbaru.</div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </header>

        <div class="content">
            <div class="breadcrumb">
                <a href="index.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Sarana dan Prasarana</span>
            </div>

            <section class="page-header">
                <div>
                    <span class="page-kicker">BELAJAR MELALUI GAMBAR</span>
                    <h1>Sarana &amp; Prasarana PJOK</h1>
                </div>
            </section>

            <div class="search-section">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input id="saranaSearch" type="text" placeholder="Cari materi, alat, atau kategori..." autocomplete="off">
                </div>
            </div>

            <div class="filter-area">
                <div class="filter-left">
                    <span class="filter-label">Kategori</span>
                    <button class="filter-btn active" data-filter="semua">Semua</button>
                    <button class="filter-btn" data-filter="bola besar">Bola Besar</button>
                    <button class="filter-btn" data-filter="bola kecil">Bola Kecil</button>
                    <button class="filter-btn" data-filter="fasilitas">Fasilitas</button>
                    <button class="filter-btn" data-filter="senam">Senam</button>
                    <button class="filter-btn" data-filter="peralatan">Peralatan</button>
                    <button class="filter-btn" data-filter="kebugaran">Kebugaran</button>
                </div>

                <a href="galeri.php" class="filter-gallery-btn" title="Buka galeri sarana &amp; prasarana sekolah">
                    <i class="fa-regular fa-images"></i>
                    <span>Galeri Sekolah</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="result-info">
                <strong>Materi Bergambar</strong>
                <span id="resultCount"><?= count($cards) ?> materi tersedia</span>
            </div>

            <div class="module-grid" id="saranaGrid">
                <?php foreach ($cards as $index => $card): ?>
                    <article class="equipment-card"
                        data-title="<?= htmlspecialchars(strtolower($card['title'])) ?>"
                        data-category="<?= htmlspecialchars(strtolower($card['label'])) ?>">

                        <div class="module-image">
                            <img src="<?= htmlspecialchars($card['thumb'] ?? $card['image']) ?>"
                                 alt="<?= htmlspecialchars($card['title']) ?>"
                                 onerror="this.style.display='none'">
                            <span class="class-label"><?= htmlspecialchars($card['label']) ?></span>
                            <span class="card-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        </div>

                        <div class="module-content">
                            <div class="module-type">
                                <i class="fa-solid <?= htmlspecialchars($card['icon']) ?>"></i>
                                <?= htmlspecialchars($card['type']) ?>
                            </div>

                            <h2><?= htmlspecialchars($card['title']) ?></h2>
                            <p><?= htmlspecialchars($card['description']) ?></p>

                            <div class="mini-topics">
                                <span><i class="fa-solid fa-image"></i> Materi visual</span>
                                <span><i class="fa-solid fa-clock"></i> 2–3 menit</span>
                            </div>

                            <button class="detail-btn"
                                type="button"
                                data-modal="<?= htmlspecialchars($card['id']) ?>">
                                Pelajari Materi
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="empty-state" id="emptyState" hidden>
                <div><i class="fa-solid fa-magnifying-glass"></i></div>
                <h3>Materi belum ditemukan</h3>
                <p>Coba gunakan kata kunci atau kategori yang berbeda.</p>
            </div>
        </div>
    </main>
</div>

<?php foreach ($cards as $card): ?>

<div class="material-modal" id="modal-<?= htmlspecialchars($card['id']) ?>" aria-hidden="true">
    <div class="material-modal-backdrop" data-close-modal></div>
    <article class="material-modal-card <?= ($card['layout'] ?? '') == 'facility' ? 'facility-modal active-facility' : '' ?>">
        <button class="modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
        </button>

        <!-- Lapangan -->
        <?php if (($card['layout'] ?? '') == 'facility'): ?>
        <div class="facility-wrapper">
            <div class="facility-hero">
                <img src="<?= $card['image'] ?>">
                <div class="facility-overlay">
                    <span><?= $card['label'] ?></span>
                    <h2><?= $card['title'] ?></h2>
                </div>
            </div>

            <p class="facility-summary"><?= $card['summary'] ?></p>
            <div class="facility-size">
                <?php foreach (($card['size'] ?? []) as $item): ?>
                <div class="facility-size-card">
                    <strong><?= $item['value'] ?></strong>
                    <span><?= $item['label'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="facility-info-box">
                <h3>
                    <i class="fa-solid fa-lightbulb"></i>
                    Apa yang perlu kamu tahu?
                </h3>

                <ul>
                    <?php foreach (($card['points'] ?? []) as $point): ?>
                        <li><?= $point ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php if (!empty($card['spec_image'])): ?>
            <div class="ball-spec">
                <div class="ball-spec-header">
                    <i class="fa-solid fa-ruler-combined"></i>
                    <span><?= htmlspecialchars($card['spec_title'] ?? 'Spesifikasi Bola') ?></span>
                </div>

                <div class="ball-spec-image">
                    <img src="<?= htmlspecialchars($card['spec_image']) ?>"
                         alt="Spesifikasi <?= htmlspecialchars($card['title']) ?>">
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($card['usage_image'])): ?>
            <div class="vertical-usage">
                <div class="vertical-usage-header">
                    <i class="fa-solid fa-camera"></i>
                    <span><?= htmlspecialchars($card['usage_title'] ?? 'Foto Cara Penggunaannya') ?></span>
                </div>

                <div class="vertical-usage-image">
                    <img src="<?= htmlspecialchars($card['usage_image']) ?>"
                         alt="Cara penggunaan <?= htmlspecialchars($card['title']) ?>">
                </div>
            </div>
            <?php endif; ?>

            <div class="field-information">
                <h3>
                    <i class="fa-solid fa-map"></i>
                    Bagian Lapangan
                </h3>

                <img src="<?= $card['image2'] ?>">

                <ul>
                    <?php foreach (($card['field_parts'] ?? []) as $part): ?>
                    <li><?= $part ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>


            <div class="fun-fact">
                <div class="fun-fact-icon">
                    <i class="fa-solid fa-star"></i>
                </div>

                <div>
                    <strong>Fakta Menarik</strong>
                    <p><?= $card['funfact'] ?></p>
                </div>
            </div>

            <button class="modal-done" data-close-modal>
                Sudah paham <i class="fa-solid fa-check"></i>
            </button>
        </div>

        <!-- Kebugaran -->
        <?php elseif (($card['layout'] ?? '') == 'fitness'): ?>
            <div class="fitness-wrapper">

        <div class="fitness-hero">
            <img src="<?= $card['image'] ?>">
            <div>
                <span><?= $card['label'] ?></span>
                <h2><?= $card['title'] ?></h2>
            </div>
        </div>

        <p class="fitness-summary"><?= $card['summary'] ?></p>

        <h3 class="fitness-title">
            <i class="fa-solid fa-dumbbell"></i> Alat yang Digunakan
        </h3>

        <div class="fitness-tools">
            <?php foreach($card['fitness_tools'] as $tool): ?>
                <div class="fitness-tool-card">
                    <img src="<?= $tool['image'] ?>">
                    <h4><?= $tool['name'] ?></h4>
                    <p><?= $tool['desc'] ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <h3 class="fitness-title">
            <i class="fa-solid fa-heart-pulse"></i> Komponen Kebugaran
        </h3>

        <div class="fitness-components">
            <?php foreach($card['components'] as $item): ?>
                <div><?= $item ?></div>
            <?php endforeach; ?>
        </div>

        <div class="facility-info-box">
            <h3>
                <i class="fa-solid fa-lightbulb"></i> Apa yang perlu kamu tahu?
            </h3>

            <ul>
                <?php foreach($card['points'] as $point): ?>
                    <li><?= $point ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="fun-fact">
            <div class="fun-fact-icon">
                <i class="fa-solid fa-star"></i>
            </div>

            <div>
                <strong>Fakta Menarik</strong>
                <p><?= $card['funfact'] ?></p>
            </div>
        </div>
            <button class="modal-done" data-close-modal>
                Sudah paham <i class="fa-solid fa-check"></i>
            </button>
        </div>

        <!---senam---->
        <?php elseif (($card['layout'] ?? '') == 'senam'): ?>

        <div class="senam-wrapper">

            <div class="senam-hero">
                <img src="<?= $card['image'] ?>">
                <div>
                    <span><?= $card['label'] ?></span>
                    <h2><?= $card['title'] ?></h2>
                </div>
            </div>

            <p class="senam-summary">
                <?= $card['summary'] ?>
            </p>

            <h3 class="senam-title">
                <i class="fa-solid fa-dumbbell"></i> Latihan yang digunakan
            </h3>

            <div class="senam-tools">

                <?php foreach($card['senam_tools'] as $tool): ?>

                <div class="senam-tool-card">
                    <img src="<?= $tool['image'] ?>">
                    <h4><?= $tool['name'] ?></h4>
                    <p><?= $tool['desc'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>

            <h3 class="senam-title">
                <i class="fa-solid fa-heart-pulse"></i> Komponen Kebugaran
            </h3>

            <div class="senam-components">
                <?php foreach($card['components'] as $item): ?>
                    <div><?= $item ?></div>
                <?php endforeach; ?>
            </div>

            <div class="facility-info-box">
                <h3>
                    <i class="fa-solid fa-lightbulb"></i> Apa yang perlu kamu tahu?
                </h3>
                <ul>
                    <?php foreach($card['points'] as $point): ?>
                        <li><?= $point ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="fun-fact">
                <div class="fun-fact-icon">
                    <i class="fa-solid fa-star"></i>
                </div>

                <div>
                    <strong>Fakta Menarik</strong>
                    <p><?= $card['funfact'] ?></p>
                </div>
            </div>

            <button class="modal-done" data-close-modal>
                Sudah paham <i class="fa-solid fa-check"></i>
            </button>
        </div>


        <?php else: 
            $labelLower = strtolower($card['label'] ?? '');
            $isVertical = ($labelLower === 'bola besar' || $labelLower === 'peralatan');
        ?>
            <?php if ($isVertical): ?>
                <div class="vertical-detail">
                    <div class="vertical-content">
                        <span class="vertical-category"><?= htmlspecialchars($card['label']) ?></span>

                        <div class="detail-heading">
                            <div class="detail-icon">
                                <i class="fa-solid <?= htmlspecialchars($card['icon']) ?>"></i>
                            </div>

                            <div>
                                <span class="detail-kicker">MATERI BERGAMBAR</span>
                                <h2><?= htmlspecialchars($card['title']) ?></h2>
                            </div>
                        </div>

                        <p class="detail-summary">
                            <?= htmlspecialchars($card['summary']) ?>
                        </p>

                        <div class="detail-learning-box">
                            <div class="detail-box-title">
                                <i class="fa-solid fa-lightbulb"></i>
                                Apa yang perlu kamu tahu?
                            </div>

                            <ul>
                                <?php foreach ($card['points'] as $point): ?>
                                    <li><?= htmlspecialchars($point) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="vertical-usage">
                            <div class="vertical-usage-header">
                                <i class="fa-solid fa-camera"></i>
                                <span>Foto Cara Penggunaannya</span>
                            </div>
                            <div class="vertical-usage-image">
                                <img src="<?= htmlspecialchars($card['image2']) ?>" alt="Cara penggunaan <?= htmlspecialchars($card['title']) ?>">
                            </div>
                        </div>

                        <div class="fun-fact">
                            <div class="fun-fact-icon">
                                <i class="fa-solid fa-star"></i>
                            </div>

                            <div>
                                <strong>Fakta Menarik</strong>
                                <p><?= htmlspecialchars($card['funfact']) ?></p>
                            </div>
                        </div>

                        <button class="modal-done" data-close-modal>
                            Sudah Paham <i class="fa-solid fa-check"></i>
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="detail-gallery">
                    <div class="detail-image-main">
                        <img src="<?= htmlspecialchars($card['image']) ?>">
                        <span class="detail-category"><?= htmlspecialchars($card['label']) ?></span>
                    </div>

                    <div class="detail-image-secondary">
                        <img src="<?= htmlspecialchars($card['image2']) ?>">
                        <span>
                            <i class="fa-solid fa-camera"></i>
                            Contoh penggunaan
                        </span>
                    </div>
                </div>

                <div class="detail-content">
                    <div class="detail-heading">
                        <div class="detail-icon">
                            <i class="fa-solid <?= htmlspecialchars($card['icon']) ?>"></i>
                        </div>

                        <div>
                            <span class="detail-kicker">MATERI BERGAMBAR</span>
                            <h2><?= htmlspecialchars($card['title']) ?></h2>
                        </div>
                    </div>

                    <p class="detail-summary">
                        <?= htmlspecialchars($card['summary']) ?>
                    </p>

                    <div class="detail-learning-box">
                        <div class="detail-box-title">
                            <i class="fa-solid fa-lightbulb"></i>
                            Apa yang perlu kamu tahu?
                        </div>

                        <ul>
                            <?php foreach ($card['points'] as $point): ?>
                            <li><?= htmlspecialchars($point) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="fun-fact">
                        <div class="fun-fact-icon">
                            <i class="fa-solid fa-star"></i>
                        </div>

                        <div>
                            <strong>Fakta Menarik</strong>
                            <p><?= htmlspecialchars($card['funfact']) ?></p>
                        </div>
                    </div>

                    <button class="modal-done" data-close-modal>
                        Sudah paham <i class="fa-solid fa-check"></i>
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </article>
</div>
<?php endforeach; ?>

<!-- HELP MODAL -->
<div class="help-modal" id="helpModal">
    <div class="help-card">
        <button type="button" class="help-close" id="helpClose" aria-label="Tutup bantuan">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="help-icon">
            <i class="fa-solid fa-circle-question"></i>
        </div>

        <h2>Bantuan D-SPORT LIB</h2>

        <div class="help-actions">
            <a href="modulajar.php">
                <i class="fa-solid fa-book"></i>
                Modul Ajar
            </a>

            <a href="video.php">
                <i class="fa-solid fa-circle-play"></i>
                Video
            </a>
        </div>
    </div>
</div>

<script src="js/sarana.js"></script>
</body>
</html>