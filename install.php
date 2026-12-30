<?php
/**
 * Pimaipi Resepi — pemasangan awal (CLI sahaja)
 *
 * Jalankan dari root projek:
 *   php install.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Akses ditolak. Jalankan fail ini melalui CLI sahaja.');
}

require_once __DIR__ . '/config/config.php';

$rootDbUser  = defined('ROOT_DB_USER') ? ROOT_DB_USER : (getenv('PIMAIPI_ROOT_DB_USER') ?: 'root');
$rootDbPass  = defined('ROOT_DB_PASS') ? ROOT_DB_PASS : (getenv('PIMAIPI_ROOT_DB_PASS') ?: '');
$seedImageDir = getenv('PIMAIPI_SEED_IMAGE_DIR') ?: __DIR__ . '/database/seed-images';

echo "== Pimaipi Resepi — pemasangan ==\n";

/* ---------- 1. Cipta pangkalan data & pengguna ---------- */
try {
    $root = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', $rootDbUser, $rootDbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    foreach (['localhost', '127.0.0.1'] as $host) {
        $root->exec("CREATE USER IF NOT EXISTS '" . DB_USER . "'@'" . $host . "' IDENTIFIED BY '" . DB_PASS . "'");
        $root->exec("ALTER USER '" . DB_USER . "'@'" . $host . "' IDENTIFIED BY '" . DB_PASS . "'");
        $root->exec("GRANT ALL PRIVILEGES ON `" . DB_NAME . "`.* TO '" . DB_USER . "'@'" . $host . "'");
    }
    $root->exec('FLUSH PRIVILEGES');
    echo "[ok] Pangkalan data + pengguna disediakan.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ralat] Gagal mencipta pangkalan data: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Semak ROOT_DB_USER / ROOT_DB_PASS dalam config/config.local.php atau pemboleh ubah PIMAIPI_ROOT_DB_USER / PIMAIPI_ROOT_DB_PASS.\n");
    exit(1);
}

/* ---------- 2. Cipta jadual ---------- */
$pdo = db();
$schema = file_get_contents(__DIR__ . '/database/schema.sql');
if ($schema === false) {
    fwrite(STDERR, "[ralat] database/schema.sql tidak ditemui.\n");
    exit(1);
}
$schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;
foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}
echo "[ok] Jadual database dicipta.\n";

/* ---------- 3. Tetapan asas ---------- */
$defaultSiteUrl = getenv('PIMAIPI_SITE_URL') ?: 'http://localhost:8000';
$defaults = [
    'site_name'        => 'Pimaipi Resepi',
    'site_tagline'     => 'Resepi Melayu autentik, segar setiap hari.',
    'site_description' => 'Koleksi resepi masakan Melayu yang diuji di dapur — dari nasi lemak klasik hingga kuih tradisional. Resepi baharu dihantar setiap hari.',
    'site_url'         => $defaultSiteUrl,
    'site_email'       => 'hello@pimaipi.my',
    'site_phone'       => '',
    'social_facebook'  => '',
    'social_instagram' => '',
    'social_tiktok'    => '',
    'social_youtube'   => '',
    'comments_enabled' => '1',
    'maintenance'      => '0',
    'footer_note'      => 'Dibina dengan sayang di Malaysia.',
    'ai_enabled'       => '0',
    'ai_provider'      => 'openai',
    'ai_base_url'      => 'https://api.openai.com/v1',
    'ai_model'         => 'gpt-4.1-mini',
    'ai_api_key'       => '',
    'ai_image_provider'=> 'none',
    'ai_image_model'   => 'gpt-image-1',
    'ai_auto_publish'  => '1',
    'ai_focus'         => 'Resepi Melayu klasik dan moden: nasi, lauk, mee, sup, kuih dan minuman. Gunakan bahan yang mudah didapati di Malaysia.',
    'ai_post_key'      => bin2hex(random_bytes(24)),
    'ai_last_run'      => '',
];
foreach ($defaults as $k => $v) {
    $stmt = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
    $stmt->execute([$k, $v]);
}

/* ---------- 4. Admin ---------- */
$adminUser = getenv('PIMAIPI_ADMIN_USER') ?: 'admin';
$adminPass = getenv('PIMAIPI_ADMIN_PASSWORD') ?: '';
$generatedAdminPass = false;
if ($adminPass === '') {
    $adminPass = bin2hex(random_bytes(6));
    $generatedAdminPass = true;
}
$adminCreated = false;
$stmt = $pdo->prepare('SELECT COUNT(*) FROM admins');
$stmt->execute();
if ((int) $stmt->fetchColumn() === 0) {
    $stmt = $pdo->prepare('INSERT INTO admins (username, email, name, password_hash) VALUES (?, ?, ?, ?)');
    $stmt->execute([$adminUser, 'hello@pimaipi.my', 'Pentadbir Pimaipi', password_hash($adminPass, PASSWORD_DEFAULT)]);
    $adminCreated = true;
    echo "[ok] Admin dicipta: {$adminUser} / {$adminPass}\n";
} else {
    echo "[info] Admin sudah wujud — tidak diubah.\n";
}

/* ---------- 5. Kategori ---------- */
$categories = [
    ['Nasi', 'nasi', 'Hidangan nasi klasik Melayu, daripada nasi lemak hingga nasi kerabu.', '🍚', '#C2410C', 1],
    ['Lauk', 'lauk', 'Lauk-pauk berkuah, bergoreng dan bersambal untuk melengkapkan hidangan.', '🍗', '#B45309', 2],
    ['Mee & Laksa', 'mee-laksa', 'Mee, laksa dan bihun berkuah yang membangkitkan selera.', '🍜', '#0F766E', 3],
    ['Sup & Soto', 'sup-soto', 'Sup hangat dan soto berempah untuk hari-hari yang sejuk.', '🥣', '#0369A1', 4],
    ['Kuih', 'kuih', 'Kuih tradisional dan pencuci mulut manis warisan.', '🍮', '#9D174D', 5],
    ['Minuman', 'minuman', 'Minuman klasik kedai kopi dan air tradisional Malaysia.', '🫖', '#7C3AED', 6],
];
$catIds = [];
foreach ($categories as [$name, $slug, $desc, $icon, $color, $order]) {
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
    $stmt->execute([$slug]);
    $id = $stmt->fetchColumn();
    if (!$id) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$name, $slug, $desc, $icon, $color, $order]);
        $id = (int) $pdo->lastInsertId();
    }
    $catIds[$slug] = (int) $id;
}
echo "[ok] " . count($catIds) . " kategori sedia.\n";

/* ---------- 6. Resepi contoh ---------- */
$recipeCount = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();

$seed = [
    [
        'title' => 'Nasi Lemak Pandan',
        'category' => 'nasi',
        'excerpt' => 'Nasi lemak wangi pandan dengan sambal tumis pedas manis, ikan bilis rangup dan telur separuh masak — sarapan kebangsaan yang tak pernah jemu.',
        'description' => "Nasi lemak ialah hidangan yang menyatukan rakyat Malaysia. Versi ini menggunakan daun pandan dalam nasi dan santan untuk aroma yang lebih wangi, serta sambal tumis yang dimasak perlahan sehingga pecah minyak.\n\nRahsia nasi lemak yang sedap bukan pada banyaknya bahan, tetapi pada kesabaran. Santan perlu dipanaskan perlahan-lahan dan sambal perlu ditumis hingga betul-betul naik minyak. Hasilnya, setiap suapan terasa lemak, pedas dan wangi secara seimbang.",
        'prep' => 20, 'cook' => 35, 'servings' => 4, 'difficulty' => 'Sederhana', 'calories' => 620,
        'ingredients' => [
            '3 cawan beras basmati atau beras wangi',
            '400 ml santan pekat',
            '4 helai daun pandan, disimpul',
            '2 cm halia, dihiris',
            '1 batang serai, dititik',
            '1½ sudu kecil garam',
            '2 sudu besar minyak masak',
            '12 tangkai cili kering, direndam air panas',
            '6 ulas bawang merah',
            '4 ulas bawang putih',
            '2 cm belacan',
            '3 sudu besar minyak masak (untuk sambal)',
            '2 sudu besar asam jawa, dicampur 100 ml air',
            '1½ sudu besar gula Melaka',
            'Garam secukup rasa',
            '4 biji telur, direbus separuh masak',
            '1 batang timun, dihiris',
            '100 g ikan bilis, digoreng rangup',
            '100 g kacang tanah, digoreng',
            '1 papan kecil tempe, digoreng (pilihan)',
        ],
        'steps' => [
            ['title' => 'Sediakan beras', 'text' => 'Cuci beras tiga kali sehingga air jernih. Rendam selama 20 minit, kemudian toskan.'],
            ['title' => 'Panaskan santan', 'text' => 'Masak santan bersama daun pandan, halia, serai dan garam dengan api perlahan. Kacau sekali-sekala dan jangan biarkan pecah. Tutup api sebelum mendidih.'],
            ['title' => 'Masak nasi', 'text' => 'Masukkan beras ke dalam rice cooker, tuang santan panas dan masak seperti biasa. Selepas nasi masak, biarkan 10 minit sebelum dikacau perlahan dengan garfu.'],
            ['title' => 'Tumis sambal', 'text' => 'Kisar cili kering, bawang merah, bawang putih dan belacan hingga halus. Tumis dengan minyak menggunakan api sederhana selama 8–10 minit sehingga pecah minyak dan warna menjadi gelap.'],
            ['title' => 'Perasakan sambal', 'text' => 'Masukkan air asam jawa, gula Melaka dan garam. Masak 5 minit lagi hingga sambal pekat dan berkilat. Sesuaikan rasa pedas, masam dan manis.'],
            ['title' => 'Hidang', 'text' => 'Goreng ikan bilis, kacang tanah dan tempe. Rebus telur 7 minit untuk telur separuh masak. Hidangkan nasi panas bersama sambal, telur, timun dan pelengkap.'],
        ],
        'tips' => "Jangan kacau nasi terlalu kerap selepas masak — nasi akan patah dan lembik.\nSambal boleh disimpan dalam bekas kedap udara di dalam peti sejuk sehingga 5 hari. Panaskan semula dengan sedikit air.\nUntuk telur separuh masak yang mudah dikupas, masukkan telur ke dalam air mendidih, rebus 7 minit, kemudian sejukkan segera dalam air ais.",
        'tags' => ['nasi lemak', 'sarapan', 'sambal', 'pandan', 'klasik'],
        'image' => 'nasi-lemak.jpg',
        'credit' => 'Meandkancil2020, CC BY-SA 4.0, Wikimedia Commons',
        'featured' => 1, 'views' => 1284, 'rating_sum' => 218, 'rating_count' => 46, 'days_ago' => 0,
    ],
    [
        'title' => 'Rendang Daging Minang',
        'category' => 'lauk',
        'excerpt' => 'Daging lembut yang meresap rempah, dimasak perlahan bersama santan dan kerisik hingga kuahnya pekat dan gelap. Lauk wajib hari raya.',
        'description' => "Rendang bukan sekadar daging berkuah — ia adalah proses. Rempah ditumis hingga wangi, santan dimasak hingga pecah minyak, dan daging dibiarkan meresap selama berjam-jam sehingga setiap helai serat terasa rempah.\n\nKerisik ialah kunci tekstur dan aroma rendang. Sangai kelapa parut hingga keperangan sebelum ditumbuk halus. Jika anda tergesa-gesa, rendang tetap boleh dimakan, tetapi kesabaranlah yang menjadikannya rendang sebenar.",
        'prep' => 30, 'cook' => 120, 'servings' => 6, 'difficulty' => 'Sederhana', 'calories' => 540,
        'ingredients' => [
            '1 kg daging lembut (bahagian batang pinang), dipotong 3 cm',
            '400 ml santan pekat',
            '200 g kerisik',
            '12 tangkai cili kering, direndam',
            '8 ulas bawang merah',
            '5 ulas bawang putih',
            '3 batang serai, dihiris halus',
            '2 cm halia',
            '2 cm lengkuas',
            '1 sudu kecil serbuk kunyit',
            '4 helai daun limau purut',
            '2 helai daun kunyit, dihiris',
            '1 sudu besar gula Melaka',
            '1½ sudu kecil garam',
            '3 sudu besar minyak masak',
            '500 ml air',
        ],
        'steps' => [
            ['title' => 'Sediakan rempah', 'text' => 'Rendam cili kering dalam air panas 10 minit. Kisar cili, bawang merah, bawang putih, serai, halia, lengkuas dan kunyit hingga menjadi pes halus.'],
            ['title' => 'Tumis rempah', 'text' => 'Panaskan minyak dalam kuali besar. Tumis pes rempah bersama daun limau purut dan daun kunyit dengan api sederhana selama 10–15 minit sehingga wangi dan pecah minyak.'],
            ['title' => 'Masak daging', 'text' => 'Masukkan daging dan gaul rata dengan rempah. Masak 10 minit sehingga daging berubah warna, kemudian tuang 500 ml air. Tutup dan reneh 45 minit.'],
            ['title' => 'Masukkan santan', 'text' => 'Tuang santan pekat, masukkan gula Melaka dan garam. Kacau perlahan dan masak tanpa tudung selama 30–40 minit sehingga kuah mengurang.'],
            ['title' => 'Tambah kerisik', 'text' => 'Masukkan kerisik, kacau rata dan masak lagi 15–20 minit dengan api kecil sehingga kuah pekat, gelap dan berminyak. Korek rasa sebelum tutup api.'],
        ],
        'tips' => "Gunakan daging yang mempunyai sedikit lemak supaya rendang tidak kering.\nSangai kelapa parut dengan api kecil hingga kuning keemasan, kemudian tumbuk semasa masih panas untuk kerisik yang lebih wangi.\nRendang lebih sedap jika direneh semalaman dan dipanaskan semula esok hari.",
        'tags' => ['rendang', 'daging', 'hari raya', 'minang', 'kerisik'],
        'image' => 'rendang.jpg',
        'credit' => 'Miansari66, CC0, Wikimedia Commons',
        'featured' => 1, 'views' => 982, 'rating_sum' => 186, 'rating_count' => 39, 'days_ago' => 2,
    ],
    [
        'title' => 'Ayam Masak Merah',
        'category' => 'lauk',
        'excerpt' => 'Ayam goreng rangup disaluti kuah merah tomato dan cili yang pekat, manis dan sedikit pedas. Lauk simple yang selalu habis dulu.',
        'description' => "Ayam masak merah ialah lauk kegemaran di majlis kenduri dan warung nasi campur. Versi rumah ini menggunakan ayam yang digoreng separuh masak dahulu supaya kulitnya kekal rangup, kemudian dimasukkan ke dalam kuah merah yang dimasak berasingan.\n\nKuahnya tidak perlu terlalu pedas. Kunci utamanya ialah keseimbangan antara tomato, cili dan sedikit gula yang menjadikan rasa bulat dan menyelerakan.",
        'prep' => 20, 'cook' => 35, 'servings' => 4, 'difficulty' => 'Mudah', 'calories' => 430,
        'ingredients' => [
            '1 kg ayam, dipotong 8 bahagian',
            '1 sudu kecil kunyit',
            '1 sudu kecil garam',
            '3 sudu besar minyak untuk menggoreng',
            '5 ulas bawang merah',
            '3 ulas bawang putih',
            '2 cm halia',
            '2 batang serai',
            '4 sudu besar pes cili',
            '3 sudu besar sos tomato',
            '2 sudu besar sos cili',
            '200 ml santan',
            '1 biji bawang besar, dihiris bulat',
            '2 biji tomato, dipotong baji',
            '1 sudu besar gula',
            'Garam secukup rasa',
            'Bawang goreng untuk taburan',
        ],
        'steps' => [
            ['title' => 'Perap ayam', 'text' => 'Gaul ayam dengan kunyit dan garam. Perap 15 minit, kemudian goreng dalam minyak panas hingga keemasan. Ketepikan.'],
            ['title' => 'Kisar bahan', 'text' => 'Kisar bawang merah, bawang putih, halia dan serai hingga halus.'],
            ['title' => 'Tumis', 'text' => 'Tumis bahan kisar bersama pes cili dengan api sederhana selama 8 minit sehingga wangi dan pecah minyak.'],
            ['title' => 'Masukkan sos', 'text' => 'Masukkan sos tomato, sos cili, gula dan garam. Kacau rata, kemudian tuang santan dan masak sehingga kuah pekat.'],
            ['title' => 'Gabungkan', 'text' => 'Masukkan ayam, bawang besar dan tomato. Masak 5–7 minit dengan api kecil supaya ayam menyerap kuah. Tabur bawang goreng sebelum dihidang.'],
        ],
        'tips' => "Goreng ayam separuh masak sahaja supaya ia tidak kering apabila dimasak semula dalam kuah.\nJika suka kuah lebih merah, tambah sedikit pewarna makanan atau paprika kisar.\nHidangkan bersama nasi putih, nasi biryani atau roti.",
        'tags' => ['ayam', 'masak merah', 'kenduri', 'pedas manis'],
        'image' => 'ayam-merah.jpg',
        'credit' => 'Ahmad Shazlan, CC0, Wikimedia Commons',
        'featured' => 0, 'views' => 864, 'rating_sum' => 148, 'rating_count' => 33, 'days_ago' => 4,
    ],
    [
        'title' => 'Satay Ayam & Kuah Kacang',
        'category' => 'lauk',
        'excerpt' => 'Satay ayam berempah yang dibakar hingga berkerak, dicicah dengan kuah kacang lembut dan wangi serai. Boleh buat sendiri di rumah.',
        'description' => "Satay yang sedap bermula dengan perapan. Serai, bawang, ketumbar dan kunyit perlu ditumbuk atau dikisar halus supaya rasa menyerap ke dalam daging. Gunakan paha ayam tanpa tulang kerana bahagian ini lebih lembut dan tidak mudah kering.\n\nKuah kacang pula perlu dikisar separuh halus — terlalu halus ia menjadi pes, terlalu kasar ia tidak menyatu. Kacang tanah sangai sendiri memberikan aroma yang jauh lebih baik daripada kacang siap goreng.",
        'prep' => 30, 'cook' => 25, 'servings' => 4, 'difficulty' => 'Sederhana', 'calories' => 480,
        'ingredients' => [
            '600 g paha ayam tanpa tulang, dipotong kecil',
            '2 batang serai, dihiris',
            '4 ulas bawang merah',
            '3 ulas bawang putih',
            '1 sudu besar serbuk ketumbar',
            '1 sudu kecil jintan putih',
            '1 sudu kecil serbuk kunyit',
            '2 sudu besar gula Melaka',
            '2 sudu besar kicap manis',
            '1 sudu besar minyak masak',
            '20 batang lidi satay, direndam air',
            '200 g kacang tanah, disangai',
            '3 ulas bawang merah (kuah kacang)',
            '2 ulas bawang putih (kuah kacang)',
            '3 tangkai cili kering (kuah kacang)',
            '1 batang serai (kuah kacang)',
            '2 sudu besar asam jawa (kuah kacang)',
            '1 sudu besar gula Melaka (kuah kacang)',
            '200 ml santan (kuah kacang)',
            'Garam secukup rasa',
            'Timun, bawang besar dan ketupat untuk hidangan',
        ],
        'steps' => [
            ['title' => 'Kisar perapan', 'text' => 'Kisar serai, bawang merah, bawang putih, ketumbar, jintan dan kunyit hingga halus. Gaul dengan gula Melaka, kicap, minyak dan garam.'],
            ['title' => 'Perap ayam', 'text' => 'Gaul ayam dengan perapan sehingga rata. Tutup dan simpan dalam peti sejuk sekurang-kurangnya 2 jam, lebih baik semalaman.'],
            ['title' => 'Cucuk satay', 'text' => 'Cucuk 3–4 ketul ayam pada setiap lidi. Jangan terlalu padat supaya ayam masak sekata.'],
            ['title' => 'Bakar', 'text' => 'Bakar di atas pemanggang atau kuali grill dengan api sederhana. Sapu sedikit minyak dan balikkan setiap 3–4 minit sehingga masak dan sedikit hangus di tepi.'],
            ['title' => 'Masak kuah kacang', 'text' => 'Kisar kacang sangai, bawang merah, bawang putih, cili kering dan serai. Masak pes bersama santan, air asam jawa, gula dan garam dengan api kecil selama 15 minit, kacau selalu.'],
            ['title' => 'Hidang', 'text' => 'Hidangkan satay panas bersama kuah kacang, timun, bawang besar dan ketupat.'],
        ],
        'tips' => "Rendam lidi satay 30 minit supaya tidak terbakar semasa membakar.\nJika tiada pemanggang, panggang dalam air fryer pada 190°C selama 12–15 minit, balikkan separuh masa.\nKuah kacang boleh dicairkan dengan sedikit air jika terlalu pekat.",
        'tags' => ['satay', 'ayam', 'kuah kacang', 'bakar', 'pesta'],
        'image' => 'satay.jpg',
        'credit' => 'Elly Suhailee, CC BY-SA 4.0, Wikimedia Commons',
        'featured' => 0, 'views' => 731, 'rating_sum' => 126, 'rating_count' => 28, 'days_ago' => 6,
    ],
    [
        'title' => 'Asam Laksa Penang',
        'category' => 'mee-laksa',
        'excerpt' => 'Kuah asam yang masam pedas berbau harum bunga kantan, disiram atas laksa licin dengan timun, nanas dan daun pudina. Ikon Pulau Pinang.',
        'description' => "Asam laksa Penang berbeza daripada laksa kari. Kuahnya berasaskan ikan rebus yang dikisar dan direbus semula bersama asam jawa, cili dan rempah. Rasa masamnya datang daripada asam jawa, manakala aroma uniknya daripada bunga kantan dan daun kesum.\n\nHidangan ini paling sedap dimakan panas-panas, dengan laksa yang lembut dan topping segar yang banyak. Jangan lupa petis udang di atasnya — ia memberi rasa umami yang sukar diganti.",
        'prep' => 30, 'cook' => 45, 'servings' => 4, 'difficulty' => 'Sederhana', 'calories' => 390,
        'ingredients' => [
            '500 g ikan kembung, dibersihkan',
            '1.5 liter air',
            '400 g mee laksa',
            '3 sudu besar asam jawa, dicampur 200 ml air',
            '8 tangkai cili kering, direndam',
            '6 ulas bawang merah',
            '3 ulas bawang putih',
            '2 batang serai, dihiris',
            '2 cm lengkuas',
            '1 sudu kecil belacan',
            '1 kuntum bunga kantan, dibelah',
            '1 ikat daun kesum',
            '1 batang timun, dihiris',
            '¼ biji nanas, dihiris',
            '2 biji bawang merah, dihiris',
            '2 biji cili merah, dihiris',
            '3 sudu besar petis udang',
            '1 sudu besar gula',
            'Garam secukup rasa',
            'Daun pudina secukupnya',
        ],
        'steps' => [
            ['title' => 'Rebus ikan', 'text' => 'Rebus ikan kembung dalam 1.5 liter air selama 10 minit. Angkat ikan, buang tulang dan kulit, dan simpan air rebusan.'],
            ['title' => 'Kisar bahan', 'text' => 'Kisar isi ikan bersama cili kering, bawang merah, bawang putih, serai, lengkuas dan belacan hingga halus.'],
            ['title' => 'Masak kuah', 'text' => 'Masukkan pes ikan ke dalam air rebusan. Tambah air asam jawa, bunga kantan dan daun kesum. Masak dengan api sederhana 20–25 minit.'],
            ['title' => 'Perasakan', 'text' => 'Masukkan gula dan garam. Kacau dan rasakan — kuah sepatutnya masam, pedas dan sedikit manis. Tapis jika suka kuah yang licin.'],
            ['title' => 'Hidang', 'text' => 'Celur mee laksa sebentar, toskan dan masukkan ke dalam mangkuk. Tuang kuah panas dan hiaskan dengan timun, nanas, bawang, cili, pudina dan petis udang.'],
        ],
        'tips' => "Gunakan ikan kembung segar kerana ia memberikan rasa kuah yang lebih manis dan kurang hanyir.\nJangan overcook mee laksa — celur 30 saat sahaja supaya tidak lembik.\nKuah boleh dibekukan dan disimpan sehingga sebulan.",
        'tags' => ['laksa', 'penang', 'asam', 'ikan', 'pedas'],
        'image' => 'laksa.jpg',
        'credit' => 'ProjectManhattan, CC BY-SA 3.0, Wikimedia Commons',
        'featured' => 1, 'views' => 1102, 'rating_sum' => 203, 'rating_count' => 42, 'days_ago' => 3,
    ],
    [
        'title' => 'Soto Ayam Johor',
        'category' => 'sup-soto',
        'excerpt' => 'Sup ayam berempah yang jernih dan harum, disajikan dengan mee hun, taugeh, telur dan bawang goreng. Hangat dan menyelesakan.',
        'description' => "Soto ayam ialah makanan comfort yang sesuai untuk sarapan, makan tengah hari atau ketika tidak sihat. Setiap negeri mempunyai versi sendiri; versi Johor ini menggunakan sup ayam yang jernih dengan rempah yang tidak terlalu kuat.\n\nKunci soto yang sedap ialah sup yang dimasak perlahan daripada tulang ayam, kemudian ditapis. Ini memberikan rasa yang dalam tanpa perlu banyak bahan tambahan.",
        'prep' => 25, 'cook' => 40, 'servings' => 4, 'difficulty' => 'Mudah', 'calories' => 310,
        'ingredients' => [
            '800 g ayam (campur tulang untuk sup)',
            '2 liter air',
            '5 ulas bawang merah',
            '4 ulas bawang putih',
            '2 batang serai, dititik',
            '2 cm halia',
            '1 sudu kecil serbuk ketumbar',
            '½ sudu kecil jintan putih',
            '3 helai daun bay',
            '3 helai daun limau purut',
            '2 biji kentang, dipotong (pilihan)',
            '100 g mee hun, direndam',
            '100 g taugeh',
            '2 biji telur, direbus',
            '2 batang daun bawang, dihiris',
            'Bawang goreng untuk taburan',
            '2 biji limau nipis',
            'Kicap manis dan sambal kicap',
            'Garam secukup rasa',
        ],
        'steps' => [
            ['title' => 'Rebus ayam', 'text' => 'Rebus ayam bersama air, serai, halia, daun bay dan daun limau purut dengan api perlahan selama 30 minit. Buang buih di permukaan.'],
            ['title' => 'Tumis rempah', 'text' => 'Kisar bawang merah, bawang putih, ketumbar dan jintan. Tumis dengan sedikit minyak sehingga wangi, kemudian masukkan ke dalam sup.'],
            ['title' => 'Perasakan', 'text' => 'Masukkan kentang dan garam. Rebus sehingga kentang lembut. Angkat ayam, sejukkan dan suir.'],
            ['title' => 'Sediakan mangkuk', 'text' => 'Celur mee hun dan taugeh. Masukkan ke dalam mangkuk bersama ayam suir, telur dan kentang.'],
            ['title' => 'Hidang', 'text' => 'Tuang sup panas, tabur daun bawang dan bawang goreng. Hidangkan dengan limau nipis, kicap manis dan sambal kicap.'],
        ],
        'tips' => "Untuk sup yang lebih jernih, tapis sup selepas ayam empuk dan buang lemak di permukaan.\nJangan biarkan mee hun terlalu lama dalam sup — ia akan menyerap kuah dan menjadi lembik.\nSoto lebih sedap jika sup direneh lebih lama dan disimpan semalaman.",
        'tags' => ['soto', 'ayam', 'sup', 'johor', 'comfort food'],
        'image' => 'soto.jpg',
        'credit' => 'Gunawan Kartapranata, CC BY-SA 3.0, Wikimedia Commons',
        'featured' => 0, 'views' => 552, 'rating_sum' => 97, 'rating_count' => 22, 'days_ago' => 8,
    ],
    [
        'title' => 'Nasi Kerabu Biru',
        'category' => 'nasi',
        'excerpt' => 'Nasi biru daripada bunga telang, disajikan dengan ulam segar, serunding, telur masin dan ayam bakar. Warna dan rasanya sama mempesona.',
        'description' => "Nasi kerabu ialah hidangan Kelantan yang terkenal dengan nasi berwarna biru, ulam segar dan pelbagai lauk sampingan. Warna biru semula jadi datang daripada bunga telang yang direndam dalam air panas.\n\nTidak ada satu cara yang betul untuk menghidangkannya — setiap keluarga mempunyai kombinasi ulam dan lauk kegemaran sendiri. Yang penting ialah keseimbangan antara nasi yang lemak, ulam yang segar dan sambal yang pedas.",
        'prep' => 35, 'cook' => 30, 'servings' => 4, 'difficulty' => 'Sederhana', 'calories' => 510,
        'ingredients' => [
            '3 cawan beras',
            '20 kuntum bunga telang, direndam 100 ml air panas',
            '400 ml santan',
            '2 batang serai, dititik',
            '3 helai daun limau purut',
            '1 sudu kecil garam',
            '½ ekor ayam, diperap dengan kunyit dan garam',
            '100 g kelapa parut, disangai',
            '100 g ikan kering, digoreng dan ditumbuk',
            '1 kuntum bunga kantan, dihiris',
            '1 cm lengkuas, dihiris halus',
            '5 ulas bawang merah, dihiris',
            '3 ulas bawang putih, dihiris',
            '4 tangkai cili kering, dikisar',
            '2 sudu besar asam jawa',
            '1 batang timun, dihiris',
            '4 biji telur masin, dibelah',
            'Keropok dan ulam (daun pudina, selasih)',
        ],
        'steps' => [
            ['title' => 'Warnakan beras', 'text' => 'Rendam bunga telang dalam air panas 10 minit sehingga biru pekat. Tapis dan ambil airnya.'],
            ['title' => 'Masak nasi', 'text' => 'Cuci beras, masukkan air bunga telang, santan, serai, daun limau purut dan garam. Masak dalam rice cooker sehingga empuk.'],
            ['title' => 'Sediakan kerabu', 'text' => 'Gaul kelapa sangai, ikan kering tumbuk, bunga kantan, lengkuas, bawang merah, bawang putih, cili kisar, air asam jawa dan garam. Korek rasa.'],
            ['title' => 'Bakar ayam', 'text' => 'Bakar ayam yang diperap sehingga masak dan keemasan. Boleh bakar dalam air fryer pada 190°C selama 20 minit.'],
            ['title' => 'Hidang', 'text' => 'Scoop nasi biru ke dalam pinggan. Letakkan ayam, kerabu, timun, telur masin, keropok dan ulam. Hidangkan segera.'],
        ],
        'tips' => "Bunga telang kering boleh dibeli di pasar atau kedai runcit; gunakan 15–20 kuntum untuk warna yang cantik.\nJangan rendam beras terlalu lama dalam air bunga telang kerana warna akan menjadi terlalu gelap.\nKerabu lebih sedap jika digaul sebentar sebelum dihidang supaya rasa sebati.",
        'tags' => ['nasi kerabu', 'kelantan', 'bunga telang', 'ulam', 'tradisional'],
        'image' => 'nasi-kerabu.jpg',
        'credit' => 'Encik Tekateki, CC BY-SA 4.0, Wikimedia Commons',
        'featured' => 1, 'views' => 943, 'rating_sum' => 172, 'rating_count' => 36, 'days_ago' => 1,
    ],
    [
        'title' => 'Kuih Seri Muka',
        'category' => 'kuih',
        'excerpt' => 'Lapisan pulut lembut di bawah, lapisan pandan manis dan lembut di atas. Kuih tradisional yang sentiasa jadi rebutan di meja minum petang.',
        'description' => "Seri muka bermaksud 'muka yang berseri' — sesuai dengan penampilannya yang cantik dengan dua lapisan berbeza warna. Lapisan bawah ialah pulut yang dimasak bersama santan, manakala lapisan atas ialah custard pandan yang lembut.\n\nRahsia seri muka yang cantik ialah mengukus lapisan pulut sehingga betul-betul masak sebelum menuang lapisan atas, dan mengukus lapisan atas dengan api sederhana supaya permukaannya licin tanpa gelembung.",
        'prep' => 25, 'cook' => 40, 'servings' => 8, 'difficulty' => 'Sederhana', 'calories' => 210,
        'ingredients' => [
            '300 g beras pulut, direndam 2 jam',
            '200 ml santan',
            '1 sudu kecil garam',
            '3 helai daun pandan',
            '4 biji telur',
            '180 g gula pasir',
            '400 ml santan (lapisan atas)',
            '120 g tepung gandum',
            '2 sudu besar tepung jagung',
            '150 ml air pandan (8 helai daun pandan dikisar)',
            'Secubit garam',
        ],
        'steps' => [
            ['title' => 'Kukus pulut', 'text' => 'Toskan pulut, gaul dengan santan dan garam. Susun dalam loyang 8x8 inci yang dialas daun pisang. Kukus 25–30 minit sehingga masak.'],
            ['title' => 'Sediakan adunan pandan', 'text' => 'Kisar daun pandan dengan sedikit air, tapis dan ambil 150 ml. Pukul telur, gula dan santan hingga gula larut. Masukkan tepung, tepung jagung, air pandan dan garam. Tapis adunan.'],
            ['title' => 'Masak adunan', 'text' => 'Masak adunan pandan dengan api kecil, kacau sentiasa sehingga sedikit pekat (tidak terlalu pekat). Jangan biarkan mendidih.'],
            ['title' => 'Tuang dan kukus', 'text' => 'Tuang adunan perlahan-lahan atas pulut yang sudah dikukus. Ratakan permukaan dengan spatula. Kukus 25–30 minit dengan api sederhana.'],
            ['title' => 'Sejukkan', 'text' => 'Sejukkan sepenuhnya sebelum dipotong. Gunakan pisau yang dibasah dengan air panas untuk potongan yang kemas.'],
        ],
        'tips' => "Tapis adunan pandan sebelum dikukus untuk menghilangkan ketulan tepung.\nJangan kukus dengan api terlalu besar — permukaan akan bergelembung dan tidak licin.\nSimpan seri muka dalam peti sejuk sehingga 3 hari. Biarkan pada suhu bilik sebelum dihidang.",
        'tags' => ['seri muka', 'kuih', 'pandan', 'pulut', 'minum petang'],
        'image' => 'seri-muka.jpg',
        'credit' => 'Mingknow, CC BY-SA 4.0, Wikimedia Commons',
        'featured' => 0, 'views' => 689, 'rating_sum' => 139, 'rating_count' => 29, 'days_ago' => 10,
    ],
    [
        'title' => 'Teh Tarik Klasik',
        'category' => 'minuman',
        'excerpt' => 'Teh susu pekat yang ditarik tinggi sehingga berbuih, menghasilkan rasa lembut dan buih tebal. Minuman wajib di kedai mamak.',
        'description' => "Teh tarik bukan sekadar teh dengan susu. Proses menarik teh antara dua cawan mengoksidakan teh, menyejukkan suhu dan menghasilkan buih halus yang menjadikan teksturnya lembut.\n\nGunakan teh serbuk 'tea dust' yang kuat untuk rasa yang pekat. Susu sejat memberikan rasa lembut, manakala susu pekat manis menambah kemanisan dan kepekatan.",
        'prep' => 5, 'cook' => 10, 'servings' => 2, 'difficulty' => 'Mudah', 'calories' => 120,
        'ingredients' => [
            '2 sudu besar serbuk teh (tea dust)',
            '400 ml air mendidih',
            '150 ml susu sejat',
            '3 sudu besar susu pekat manis',
            'Gula secukup rasa (pilihan)',
            'Ais batu (pilihan)',
        ],
        'steps' => [
            ['title' => 'Seduh teh', 'text' => 'Masukkan serbuk teh ke dalam teko. Tuang air mendidih dan biarkan 5–7 minit sehingga teh pekat dan wangi.'],
            ['title' => 'Tapis', 'text' => 'Tapis teh ke dalam cawan atau jag untuk membuang serbuk.'],
            ['title' => 'Campur susu', 'text' => 'Masukkan susu sejat dan susu pekat manis. Kacau rata dan panaskan sebentar jika suka.'],
            ['title' => 'Tarik', 'text' => 'Tuang teh dari ketinggian antara dua cawan beberapa kali sehingga berbuih tebal. Hidangkan panas atau dengan ais.'],
        ],
        'tips' => "Jarak antara cawan semasa menarik menentukan buih — mula dengan jarak dekat, kemudian jauhkan sedikit.\nJangan seduh teh terlalu lama kerana ia akan menjadi pahit.\nUntuk versi kurang manis, kurangkan susu pekat dan tambah sedikit susu sejat.",
        'tags' => ['teh tarik', 'minuman', 'mamak', 'teh', 'klasik'],
        'image' => 'teh-tarik.jpg',
        'credit' => 'Jonathan Lin, CC BY-SA 2.0, Wikimedia Commons',
        'featured' => 0, 'views' => 421, 'rating_sum' => 93, 'rating_count' => 19, 'days_ago' => 12,
    ],
    [
        'title' => 'Roti Jala',
        'category' => 'kuih',
        'excerpt' => 'Roti jaringan berwarna kuning keemasan yang lembut, dimakan bersama kari ayam. Mudah dibuat dengan acuan roti jala atau botol squeeze.',
        'description' => "Roti jala mendapat namanya daripada bentuknya yang menyerupai jala. Adunannya ringkas — tepung, telur, santan dan sedikit kunyit — tetapi teknik menuangnya menentukan corak yang cantik.\n\nRoti ini paling sedap dimakan segar bersama kari ayam atau kari daging. Jika tiada acuan roti jala, gunakan botol plastik yang lubangnya kecil untuk melukis corak jala.",
        'prep' => 15, 'cook' => 20, 'servings' => 4, 'difficulty' => 'Mudah', 'calories' => 250,
        'ingredients' => [
            '200 g tepung gandum',
            '1 biji telur',
            '250 ml santan',
            '100 ml air',
            '½ sudu kecil garam',
            '½ sudu kecil serbuk kunyit',
            '1 sudu besar minyak masak',
            'Acuan roti jala atau botol squeeze',
            'Kari ayam untuk dihidang',
        ],
        'steps' => [
            ['title' => 'Gaul adunan', 'text' => 'Pukul telur, santan, air dan garam. Masukkan tepung dan kunyit sedikit demi sedikit sehingga menjadi adunan licin. Tapis.'],
            ['title' => 'Rehatkan', 'text' => 'Biarkan adunan rehat 15 minit supaya tepung menyerap cecair dan roti tidak mudah pecah.'],
            ['title' => 'Panaskan kuali', 'text' => 'Panaskan kuali non-stick dengan api sederhana. Sapu sedikit minyak.'],
            ['title' => 'Buat corak', 'text' => 'Tuang adunan melalui acuan dalam gerakan bulat dan bersilang untuk membentuk jala. Masak 1–2 minit sehingga matang, jangan terlalu kering.'],
            ['title' => 'Lipat dan hidang', 'text' => 'Lipat roti jala kepada empat dan hidangkan bersama kari ayam panas.'],
        ],
        'tips' => "Adunan perlu licin dan tidak terlalu pekat; jika pekat, tambah air sedikit demi sedikit.\nJangan masak terlalu lama — roti jala sepatutnya lembut, bukan rangup.\nBoleh buat corak lebih kecil untuk roti jala saiz gigitan.",
        'tags' => ['roti jala', 'kuih', 'kari', 'tradisional', 'minum petang'],
        'image' => 'roti-jala.jpg',
        'credit' => 'Popo le Chien, CC0, Wikimedia Commons',
        'featured' => 0, 'views' => 398, 'rating_sum' => 81, 'rating_count' => 17, 'days_ago' => 15,
    ],
];

if ($recipeCount === 0) {
    $imageMap = [];
    foreach (glob(rtrim($seedImageDir, '/\\') . '/*.jpg') ?: [] as $file) {
        $imageMap[basename($file)] = $file;
    }

    foreach ($seed as $s) {
        $imageName = '';
        if (isset($imageMap[$s['image']])) {
            $stored = store_image_file($imageMap[$s['image']]);
            if ($stored !== null) {
                $imageName = $stored;
            }
        }
        $id = save_recipe([
            'title'            => $s['title'],
            'category_id'      => $catIds[$s['category']] ?? null,
            'excerpt'          => $s['excerpt'],
            'description'      => $s['description'],
            'image'            => $imageName,
            'image_credit'     => $s['credit'],
            'prep_minutes'     => $s['prep'],
            'cook_minutes'     => $s['cook'],
            'servings'         => $s['servings'],
            'difficulty'       => $s['difficulty'],
            'ingredients'      => $s['ingredients'],
            'steps'            => $s['steps'],
            'tips'             => $s['tips'],
            'tags'             => implode(', ', $s['tags']),
            'calories'         => $s['calories'],
            'is_featured'      => $s['featured'],
            'status'           => 'published',
            'meta_title'       => $s['title'] . ' — Resepi Melayu | Pimaipi Resepi',
            'meta_description' => mb_substr($s['excerpt'], 0, 155),
        ], 'manual', null);

        $published = date('Y-m-d H:i:s', strtotime('-' . (int) $s['days_ago'] . ' days'));
        $pdo->prepare('UPDATE recipes SET views = ?, rating_sum = ?, rating_count = ?, published_at = ?, created_at = ? WHERE id = ?')
            ->execute([$s['views'], $s['rating_sum'], $s['rating_count'], $published, $published, $id]);
    }
    echo "[ok] " . count($seed) . " resepi contoh ditambah.\n";

    // Ulasan contoh
    $commentSeed = [
        ['nasi-lemak-pandan', 'Nurul Huda', 'Sambal dia memang sedap! Anak-anak tambah nasi. Saya kurangkan gula sikit sebab tak suka manis.', 'approved', 2],
        ['rendang-daging-minang', 'Hafiz Rahman', 'Saya masak 2 jam lebih, daging lembut sangat. Kerisik memang bagi beza. Terima kasih!', 'approved', 3],
        ['kuih-seri-muka', 'Aina Zulkifli', 'Lapisan atas cantik dan tak berketul. Berjaya pada percubaan pertama!', 'approved', 4],
        ['asam-laksa-penang', 'Syafiq', 'Nak tanya, boleh guna ikan selar kalau tak jumpa kembung?', 'pending', 1],
    ];
    foreach ($commentSeed as [$slug, $name, $comment, $status, $days]) {
        $stmt = $pdo->prepare('SELECT id FROM recipes WHERE slug = ?');
        $stmt->execute([$slug]);
        $rid = $stmt->fetchColumn();
        if ($rid) {
            $pdo->prepare('INSERT INTO comments (recipe_id, name, email, comment, status, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$rid, $name, '', $comment, $status, date('Y-m-d H:i:s', strtotime('-' . $days . ' days'))]);
        }
    }
    echo "[ok] Ulasan contoh ditambah.\n";
} else {
    echo "[info] Resepi sudah wujud (" . $recipeCount . ") — seed dilangkau.\n";
}

/* ---------- 7. Ringkasan ---------- */
$postKey = (string) $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'ai_post_key'")->fetchColumn();
echo "\n== SELESAI ==\n";
echo "Admin   : " . base_url('admin/login.php') . "\n";
echo "Login   : {$adminUser}\n";
if ($adminCreated) {
    echo "Kata laluan: {$adminPass}" . ($generatedAdminPass ? ' (dijana automatik — simpan sekarang)' : '') . "\n";
} else {
    echo "Kata laluan: (tidak diubah — admin sudah wujud)\n";
}
echo "AI key  : {$postKey}\n";
echo "Endpoint: " . base_url('api/ai-post.php') . "\n\n";
echo "Penting: tukar kata laluan admin selepas log masuk pertama.\n";
