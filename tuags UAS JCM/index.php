<?php
$projectUrl = static function (string $path): string {
    return implode('/', array_map(
        static fn (string $segment): string => rawurlencode($segment),
        explode('/', $path)
    ));
};

$projects = [
    ['name' => 'Network Scanner', 'type' => 'SYSTEM', 'description' => 'Pemindaian domain, server, latensi, dan status jaringan.', 'url' => 'index (2).php', 'code' => 'NET-01'],
    ['name' => 'Cyber Vision AI', 'type' => 'AI SYSTEM', 'description' => 'Deteksi visual dan protokol kecerdasan buatan.', 'url' => 'gameai.php', 'code' => 'AI-02'],
    ['name' => 'Random Quiz', 'type' => 'KNOWLEDGE', 'description' => 'Kuis interaktif dengan sepuluh soal acak.', 'url' => 'index (1).html', 'code' => 'QZ-03'],
    ['name' => 'Snake Arcade', 'type' => 'ARCADE', 'description' => 'Permainan ular pixel dengan tampilan arcade.', 'url' => 'game snake.html', 'code' => 'GM-04'],
    ['name' => 'Tetriks', 'type' => 'ARCADE', 'description' => 'Permainan blok tetris dengan visual neon.', 'url' => 'tetrik uwow.html', 'code' => 'GM-05'],
    ['name' => 'Catur', 'type' => 'STRATEGY', 'description' => 'Permainan catur interaktif di browser.', 'url' => 'Game Catur.html', 'code' => 'GM-06'],
    ['name' => 'TTS Generator', 'type' => 'MULTIMEDIA', 'description' => 'Sintesis teks menjadi suara melalui PHP.', 'url' => 'index (1).php', 'code' => 'TTS-07'],
    ['name' => 'TTS Geografi', 'type' => 'EDUCATION', 'description' => 'Teka-teki silang geografi dengan dukungan suara.', 'url' => 'tts_game.html', 'code' => 'ED-08'],
    ['name' => 'WebAMP', 'type' => 'MULTIMEDIA', 'description' => 'Pemutar musik dengan antarmuka cyber.', 'url' => 'WebAMP.html', 'code' => 'MP-09'],
    ['name' => 'Monolith', 'type' => 'ARCHIVE', 'description' => 'Pengelolaan dan galeri arsip multimedia.', 'url' => 'monolith hazby/index.php', 'code' => 'AR-10'],
    ['name' => 'My File EUY', 'type' => 'ARCHIVE', 'description' => 'Katalog file dan galeri penyimpanan.', 'url' => 'garden/index.php', 'code' => 'AR-11']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JCM Project Directory</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #FFE6C8;
            --background: #000;
            --text: #fff;
            --muted: #A1A1AA;
            --border: #27272A;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            color: var(--text);
            font-family: "Inter", sans-serif;
            background:
                radial-gradient(circle at 82% 18%, rgba(117,90,48,.16), transparent 22rem),
                linear-gradient(rgba(255,255,255,.018) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.018) 1px, transparent 1px),
                var(--background);
            background-size: auto, 32px 32px, 32px 32px, auto;
        }
        .shell { width: min(1180px, calc(100% - 48px)); margin: 0 auto; }
        nav {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border);
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-mark {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border: 1px solid #4b3a21;
            border-radius: 8px;
            color: var(--accent);
            background: rgba(117,90,48,.14);
            font: 600 12px "JetBrains Mono", monospace;
        }
        .brand-name { font-size: 13px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .status {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font: 600 11px "JetBrains Mono", monospace;
        }
        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 12px rgba(255,230,200,.75);
        }
        main { padding: 64px 0 40px; }
        .eyebrow {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            color: var(--accent);
            font: 600 11px "JetBrains Mono", monospace;
            letter-spacing: .16em;
        }
        .eyebrow::before { content: ""; width: 38px; height: 1px; background: #755A30; }
        h1 {
            max-width: 760px;
            margin: 0;
            font-size: clamp(48px, 7vw, 82px);
            font-weight: 500;
            line-height: .98;
            letter-spacing: -.055em;
        }
        h1 em { color: var(--accent); font-style: normal; }
        .lede { max-width: 620px; margin: 22px 0 38px; color: var(--muted); font-size: 16px; line-height: 1.65; }
        .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        .card {
            position: relative;
            min-height: 210px;
            display: flex;
            flex-direction: column;
            padding: 20px;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            text-decoration: none;
            background: rgba(10,10,10,.88);
            transition: 180ms ease;
        }
        .card::after {
            content: "";
            position: absolute;
            right: -70px;
            bottom: -95px;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(117,90,48,.22), transparent 68%);
            transition: 180ms ease;
        }
        .card:hover { transform: translateY(-4px); border-color: #4b3a21; background: rgba(16,14,10,.96); }
        .card:hover::after { transform: scale(1.18); }
        .card-top {
            display: flex;
            justify-content: space-between;
            color: var(--muted);
            font: 600 10px "JetBrains Mono", monospace;
            letter-spacing: .12em;
        }
        .card-code { color: #71717A; }
        .card h2 { margin: 42px 0 10px; font-size: 21px; font-weight: 600; letter-spacing: -.02em; }
        .card p { max-width: 270px; margin: 0; color: var(--muted); font-size: 13px; line-height: 1.55; }
        .launch { margin-top: auto; padding-top: 18px; color: var(--accent); font: 600 10px "JetBrains Mono", monospace; letter-spacing: .08em; }
        footer {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            color: #52525B;
            font: 600 9px "JetBrains Mono", monospace;
            letter-spacing: .08em;
        }
        @media (max-width: 900px) { .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 580px) {
            .shell { width: min(100% - 28px, 1180px); }
            nav { height: 68px; }
            .status { font-size: 9px; }
            main { padding-top: 38px; }
            h1 { font-size: clamp(44px, 16vw, 62px); }
            .grid { grid-template-columns: 1fr; }
            .card { min-height: 190px; }
            footer { display: none; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <nav>
            <div class="brand">
                <div class="brand-mark">JCM</div>
                <div class="brand-name">JCM Projects</div>
            </div>
            <div class="status"><i class="live-dot"></i> ALL MODULES ONLINE</div>
        </nav>
        <main>
            <div class="eyebrow">PROJECT DIRECTORY // EU-1</div>
            <h1>Choose a <em>module.</em></h1>
            <p class="lede">Pusat akses seluruh game, aplikasi multimedia, scanner jaringan, dan arsip yang tersedia di workspace ini.</p>
            <section class="grid" aria-label="Daftar modul">
                <?php foreach ($projects as $project): ?>
                    <a class="card" href="<?= htmlspecialchars($projectUrl($project['url']), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="card-top">
                            <span><?= htmlspecialchars($project['type']) ?></span>
                            <span class="card-code"><?= htmlspecialchars($project['code']) ?></span>
                        </div>
                        <h2><?= htmlspecialchars($project['name']) ?></h2>
                        <p><?= htmlspecialchars($project['description']) ?></p>
                        <span class="launch">OPEN MODULE →</span>
                    </a>
                <?php endforeach; ?>
            </section>
            <footer>
                <span>JCM // PROJECT DIRECTORY</span>
                <span><?= count($projects) ?> MODULES AVAILABLE</span>
            </footer>
        </main>
    </div>
</body>
</html>
