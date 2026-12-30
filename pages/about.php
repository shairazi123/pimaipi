<?php
$aboutRecipe = db()->query("SELECT * FROM recipes WHERE status = 'published' ORDER BY published_at DESC LIMIT 1")->fetch() ?: null;
$pageTitle = 'Tentang Pimaipi Resepi';
$pageDescription = 'Kisah di sebalik Pimaipi Resepi — dapur kecil yang berkongsi resepi Melayu setiap hari, dengan bantuan AI dan semakan manusia.';
?>

<section class="about-hero">
    <div class="container about-grid">
        <div class="about-copy">
            <p class="eyebrow">Tentang kami</p>
            <h1>Dapur kecil,<br><em style="color:var(--terracotta)">rasa besar.</em></h1>
            <p>Pimaipi Resepi bermula daripada satu soalan mudah: kenapa resepi keluarga yang sedap sering hilang begitu sahaja?</p>
            <p>Jadi kami mulakan satu tempat untuk mengumpul resepi Melayu — yang ditulis dengan sukatan jelas, langkah yang mudah diikuti, dan tip yang benar-benar membantu. Bukan untuk jadi chef, tetapi supaya sesiapa pun boleh masak dengan yakin.</p>
            <p>Hari ini, dapur kami terus berkembang. Setiap pagi, resepi baharu ditambah dengan bantuan AI berdasarkan panduan yang kami tetapkan — kemudian disemak oleh editor sebelum diterbitkan.</p>
            <a class="btn btn-primary" href="<?= url('semua-resepi') ?>" style="margin-top:8px">Jelajah resepi <?= icon('arrow', 'icon-sm') ?></a>
        </div>
        <figure class="about-photo">
            <img src="<?= $aboutRecipe ? e(recipe_img($aboutRecipe)) : asset('assets/img/placeholder.svg') ?>" alt="<?= $aboutRecipe ? e($aboutRecipe['title']) : 'Pimaipi Resepi' ?>" loading="lazy">
        </figure>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Pegangan kami</p>
                <h2>Tiga perkara yang kami jaga</h2>
            </div>
        </div>
        <div class="values-grid">
            <div class="value-card">
                <span class="value-icon"><?= icon('utensils') ?></span>
                <h3>Sukatan yang jujur</h3>
                <p>Gram, sudu, mililiter — bukan “secukup rasa” untuk semua perkara. Kami tulis sukatan yang boleh diulang, supaya hasilnya konsisten.</p>
            </div>
            <div class="value-card">
                <span class="value-icon"><?= icon('leaf') ?></span>
                <h3>Bahan tempatan</h3>
                <p>Kami utamakan bahan yang ada di pasar Malaysia. Jika ada alternatif, kami nyatakan supaya anda tidak tersekat di tengah jalan.</p>
            </div>
            <div class="value-card">
                <span class="value-icon"><?= icon('check') ?></span>
                <h3>Semakan manusia</h3>
                <p>Resepi yang dijana AI tidak terus terbit. Editor menyemak bahan, langkah dan sukatan sebelum ia sampai kepada anda.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="ai">
    <div class="container">
        <div class="ai-panel">
            <div>
                <p class="eyebrow eyebrow--light"><?= icon('sparkles', 'icon-sm') ?> Di sebalik tabir</p>
                <h2>AI yang membantu,<br>bukan menggantikan dapur.</h2>
                <p>Kami menggunakan AI untuk mencadangkan idea resepi dan menulis draf pertama. Tetapi rasa, sukatan dan cara memasak tetap berpandukan pengetahuan masakan Melayu yang kami tetapkan. Setiap resepi AI dilabel dengan jelas dan melalui semakan editor.</p>
            </div>
            <a class="btn btn-light" href="<?= url('semua-resepi') ?>">Lihat koleksi</a>
        </div>

        <div class="ai-steps">
            <div class="ai-step">
                <span class="step-label">01</span>
                <h3>Panduan editor</h3>
                <p>Kami tetapkan jenis masakan, bahan tempatan, nada penulisan dan had sukatan. AI tidak bebas mencipta sesuka hati.</p>
            </div>
            <div class="ai-step">
                <span class="step-label">02</span>
                <h3>Draf AI</h3>
                <p>AI mencadangkan satu resepi baharu setiap hari — lengkap dengan bahan, langkah, masa memasak dan tip dapur.</p>
            </div>
            <div class="ai-step">
                <span class="step-label">03</span>
                <h3>Semakan & terbit</h3>
                <p>Editor menyemak ketepatan dan kelayakan resepi. Hanya selepas itu ia diterbitkan untuk pembaca.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container" style="max-width:840px">
        <p class="eyebrow">Soalan lazim</p>
        <h2 style="font-family:var(--font-display);font-size:clamp(1.8rem,3vw,2.4rem);margin-bottom:24px">Perkara yang mungkin anda tertanya</h2>
        <div class="form-stack" style="gap:12px">
            <details class="value-card" style="padding:20px 22px">
                <summary style="font-weight:700;cursor:pointer">Adakah semua resepi ditulis oleh AI?</summary>
                <p style="margin-top:10px">Tidak. Kebanyakan resepi asas ditulis dan diuji oleh editor. Resepi yang dijana AI dilabel “Dijana AI” dan disemak sebelum terbit.</p>
            </details>
            <details class="value-card" style="padding:20px 22px">
                <summary style="font-weight:700;cursor:pointer">Boleh saya hantar resepi sendiri?</summary>
                <p style="margin-top:10px">Boleh! Gunakan halaman <a href="<?= url('hubungi') ?>" style="color:var(--terracotta);font-weight:700">Hubungi</a> dan ceritakan resepi anda. Kami akan semak dan hubungi anda semula.</p>
            </details>
            <details class="value-card" style="padding:20px 22px">
                <summary style="font-weight:700;cursor:pointer">Bagaimana anda mengendalikan data saya?</summary>
                <p style="margin-top:10px">Kami hanya menyimpan nama dan e-mel jika anda meninggalkan ulasan atau menghantar mesej. E-mel tidak dipaparkan secara awam. Kami tidak menjual data kepada pihak ketiga.</p>
            </details>
            <details class="value-card" style="padding:20px 22px">
                <summary style="font-weight:700;cursor:pointer">Adakah resipi ini halal?</summary>
                <p style="margin-top:10px">Semua resipi menggunakan bahan halal dan tidak mengandungi alkohol atau daging babi. Sila semak label bahan yang dibeli, terutamanya sos dan pes.</p>
            </details>
        </div>
    </div>
</section>

<section class="section">
    <div class="container" style="text-align:center;max-width:620px">
        <p class="eyebrow" style="justify-content:center">Ada cerita atau cadangan?</p>
        <h2 style="font-family:var(--font-display);font-size:clamp(1.8rem,3vw,2.4rem);margin-bottom:10px">Kami suka dengar daripada anda.</h2>
        <p style="color:var(--ink-soft);font-size:14.5px;margin-bottom:22px">Resepi keluarga, soalan, atau idea kerjasama — semua dialu-alukan.</p>
        <a class="btn btn-primary" href="<?= url('hubungi') ?>"><?= icon('mail', 'icon-sm') ?> Hubungi kami</a>
    </div>
</section>
