<?php
$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetUrl = trim($_POST['url'] ?? '');

    if (!preg_match("~^(?:f|ht)tps?://~i", $targetUrl)) {
        $targetUrl = "https://" . $targetUrl;
    }

    $parsedUrl = parse_url($targetUrl);
    $domain = $parsedUrl['host'] ?? '';

    if ($domain) {
        $ip = gethostbyname($domain);
        $startTime = microtime(true);
        $port = ($parsedUrl['scheme'] ?? 'https') === 'https' ? 443 : 80;

        $connection = @fsockopen($domain, $port, $errno, $errstr, 2);
        $latency = 0;

        if ($connection) {
            $latency = round((microtime(true) - $startTime) * 1000, 2);
            fclose($connection);
        } else {
            $latency = -1;
        }

        $ch = curl_init($targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $headersResponse = curl_exec($ch);
        $curlInfo = curl_getinfo($ch);
        curl_close($ch);

        $httpCode = $curlInfo['http_code'] ?? 0;
        preg_match('/Server: (.*)\r/i', $headersResponse ?: '', $matches);
        $serverSoftware = trim($matches[1] ?? 'Unknown / Hidden');

        $aiScore = 100;
        $predictedHardware = "Standard Cloud Instance (2 vCPU, 4GB RAM)";
        $networkQuality = "Excellent";

        if ($latency > 300 || $latency === -1) {
            $aiScore -= 40;
            $networkQuality = "Poor / High Congestion";
        } elseif ($latency > 150) {
            $aiScore -= 20;
            $networkQuality = "Moderate / Average";
        }

        if (stripos($serverSoftware, 'cloudflare') !== false) {
            $predictedHardware = "Edge CDN Network (Distributed Proxy)";
        } elseif (stripos($serverSoftware, 'nginx') !== false && $latency < 100) {
            $predictedHardware = "High-Performance Dedicated Server";
        } elseif ($httpCode >= 400) {
            $aiScore -= 30;
            $predictedHardware = "Server Down / Restricted Access";
        }

        $result = [
            'domain' => $domain,
            'ip' => $ip,
            'latency' => $latency,
            'http_code' => $httpCode,
            'server_software' => $serverSoftware,
            'ai_score' => max(0, $aiScore),
            'network_quality' => $networkQuality,
            'predicted_hardware' => $predictedHardware
        ];
    } else {
        $error = "Domain tidak valid. Silakan masukkan URL yang benar.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Scanner Terminal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #755A30;
            --accent: #FFE6C8;
            --background: #000000;
            --surface: #755A30;
            --text: #FFFFFF;
            --muted: #A1A1AA;
            --border: #27272A;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            font-family: "Inter", sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at 78% 34%, rgba(117, 90, 48, 0.14), transparent 22rem),
                linear-gradient(rgba(255,255,255,0.018) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.018) 1px, transparent 1px),
                var(--background);
            background-size: auto, 32px 32px, 32px 32px, auto;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(115deg, transparent 0 58%, rgba(255,230,200,0.025) 58% 58.2%, transparent 58.2%);
            z-index: -1;
        }

        .shell {
            width: min(1180px, calc(100% - 48px));
            margin: 0 auto;
        }

        nav {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-mark {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border: 1px solid #4b3a21;
            border-radius: 8px;
            color: var(--accent);
            font: 600 12px "JetBrains Mono", monospace;
            background: rgba(117,90,48,0.14);
            box-shadow: inset 0 0 16px rgba(255,230,200,0.04);
        }

        .brand-name {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .nav-status {
            display: flex;
            align-items: center;
            gap: 18px;
            color: var(--muted);
            font: 600 11px "JetBrains Mono", monospace;
            letter-spacing: 0.08em;
        }

        .nav-status span {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 12px rgba(255,230,200,0.75);
            animation: pulse 2s ease-in-out infinite;
        }

        main {
            min-height: calc(100vh - 76px);
            display: grid;
            grid-template-rows: auto 1fr auto;
            padding: 64px 0 32px;
        }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(320px, 0.75fr);
            gap: 64px;
            align-items: center;
        }

        .eyebrow {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            color: var(--accent);
            font: 600 11px "JetBrains Mono", monospace;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 38px;
            height: 1px;
            background: var(--primary);
        }

        h1 {
            max-width: 720px;
            margin: 0;
            font-size: clamp(52px, 7vw, 88px);
            font-weight: 500;
            line-height: 0.98;
            letter-spacing: -0.055em;
        }

        h1 em {
            color: var(--accent);
            font-style: normal;
        }

        .lede {
            max-width: 590px;
            margin: 26px 0 34px;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.65;
        }

        .scan-form {
            max-width: 680px;
            display: flex;
            gap: 8px;
            padding: 7px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: rgba(0,0,0,0.74);
            box-shadow: 0 20px 60px rgba(0,0,0,0.45);
        }

        .url-input {
            min-width: 0;
            flex: 1;
            border: 0;
            outline: 0;
            padding: 14px 16px;
            border-radius: 6px;
            background: transparent;
            color: var(--text);
            font: 500 14px "JetBrains Mono", monospace;
        }

        .url-input::placeholder { color: #71717A; }

        .url-input:focus { box-shadow: inset 0 0 0 1px rgba(255,230,200,0.12); }

        .scan-button {
            border: 0;
            border-radius: 6px;
            padding: 0 18px;
            background: var(--accent);
            color: #17110A;
            font: 700 12px "JetBrains Mono", monospace;
            letter-spacing: 0.06em;
            cursor: pointer;
            transition: 180ms ease;
        }

        .scan-button:hover {
            transform: translateY(-1px);
            background: #FFFFFF;
            box-shadow: 0 8px 24px rgba(255,230,200,0.12);
        }

        .node-panel {
            position: relative;
            min-height: 390px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background:
                radial-gradient(circle at 50% 48%, rgba(117,90,48,0.22), transparent 33%),
                rgba(10,10,10,0.78);
            overflow: hidden;
        }

        .node-panel::before {
            content: "";
            position: absolute;
            inset: 32px;
            border: 1px solid rgba(255,230,200,0.055);
            border-radius: 50%;
            box-shadow: 0 0 0 34px rgba(255,255,255,0.012), 0 0 0 68px rgba(255,255,255,0.008);
        }

        .orb {
            position: absolute;
            left: 50%;
            top: 49%;
            width: 116px;
            height: 116px;
            transform: translate(-50%, -50%);
            border: 1px solid rgba(255,230,200,0.24);
            border-radius: 50%;
            background:
                radial-gradient(circle at 38% 32%, rgba(255,230,200,0.26), transparent 8%),
                radial-gradient(circle, rgba(117,90,48,0.5), rgba(117,90,48,0.05) 62%, transparent 64%);
            box-shadow: 0 0 48px rgba(117,90,48,0.18);
        }

        .orb::before, .orb::after {
            content: "";
            position: absolute;
            border: 1px solid rgba(255,230,200,0.11);
            border-radius: 50%;
        }
        .orb::before { inset: 18px; }
        .orb::after { inset: 38px; background: var(--accent); box-shadow: 0 0 22px var(--accent); }

        .node-meta {
            position: absolute;
            left: 18px;
            right: 18px;
            display: flex;
            justify-content: space-between;
            color: var(--muted);
            font: 600 10px "JetBrains Mono", monospace;
            letter-spacing: 0.08em;
        }
        .node-meta.top { top: 16px; }
        .node-meta.bottom { bottom: 16px; }

        .node-grid {
            position: absolute;
            left: 18px;
            right: 18px;
            bottom: 43px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .node-grid div {
            padding: 9px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: rgba(0,0,0,0.72);
            color: var(--muted);
            font: 600 9px "JetBrains Mono", monospace;
            text-align: center;
        }

        .node-grid strong {
            display: block;
            margin-top: 4px;
            color: var(--accent);
            font-size: 11px;
        }

        .error-box {
            margin: 18px 0 0;
            padding: 14px 16px;
            border: 1px solid #5C3B35;
            border-radius: 8px;
            background: rgba(92,59,53,0.12);
            color: #FFD5CC;
            font: 600 12px "JetBrains Mono", monospace;
        }

        .results {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 64px;
            animation: reveal 500ms ease both;
        }

        .metric-card {
            min-height: 118px;
            padding: 18px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: rgba(10,10,10,0.9);
            transition: 180ms ease;
        }

        .metric-card:hover {
            transform: translateY(-3px);
            border-color: #4b3a21;
        }

        .metric-label {
            color: var(--muted);
            font: 600 10px "JetBrains Mono", monospace;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .metric-value {
            display: block;
            margin-top: 22px;
            color: var(--accent);
            font: 600 19px "JetBrains Mono", monospace;
            word-break: break-word;
        }

        .metric-sub {
            display: block;
            margin-top: 8px;
            color: #71717A;
            font: 500 10px "JetBrains Mono", monospace;
        }

        footer {
            height: 62px;
            display: flex;
            align-items: end;
            justify-content: space-between;
            padding-bottom: 4px;
            color: #52525B;
            font: 600 9px "JetBrains Mono", monospace;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        @keyframes pulse {
            50% { opacity: 0.45; box-shadow: 0 0 4px rgba(255,230,200,0.45); }
        }
        @keyframes reveal {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 900px) {
            .hero { grid-template-columns: 1fr; gap: 38px; }
            .node-panel { min-height: 320px; }
            .results { grid-template-columns: repeat(2, 1fr); margin-top: 38px; }
        }

        @media (max-width: 580px) {
            .shell { width: min(100% - 28px, 1180px); }
            nav { height: 68px; }
            .nav-status span:not(:last-child) { display: none; }
            main { padding-top: 38px; }
            h1 { font-size: clamp(44px, 16vw, 62px); }
            .lede { margin: 20px 0 26px; }
            .scan-form { display: grid; }
            .scan-button { height: 48px; }
            .node-panel { min-height: 300px; }
            .results { grid-template-columns: 1fr; }
            footer { display: none; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <nav>
            <div class="brand">
                <div class="brand-mark">NU</div>
                <div class="brand-name">Network Scanner</div>
            </div>
            <div class="nav-status">
                <span><i class="live-dot"></i> SYSTEM ONLINE</span>
                <span>NODE EU-1</span>
            </div>
        </nav>

        <main>
            <section class="hero">
                <div>
                    <div class="eyebrow">SYSTEM NODE-99</div>
                    <h1>Probe the <em>network.</em></h1>
                    <p class="lede">Analisis target server, status protokol, latensi jaringan, dan perkiraan infrastruktur dalam satu terminal jaringan.</p>

                    <form class="scan-form" method="POST">
                        <input
                            class="url-input"
                            type="text"
                            name="url"
                            value="<?= htmlspecialchars($_POST['url'] ?? '') ?>"
                            placeholder="DOMAIN TARGET / IP ADDRESS"
                            aria-label="Domain target"
                            required
                        >
                        <button class="scan-button" type="submit">INITIATE SCAN</button>
                    </form>

                    <?php if ($error): ?>
                        <div class="error-box"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                </div>

                <aside class="node-panel" aria-label="Status jaringan">
                    <div class="node-meta top">
                        <span>DATA LINK</span>
                        <span>SRV-1</span>
                    </div>
                    <div class="orb"></div>
                    <div class="node-grid">
                        <div>CPU<strong>92%</strong></div>
                        <div>MEM<strong>68%</strong></div>
                        <div>NET<strong>14MS</strong></div>
                    </div>
                    <div class="node-meta bottom">
                        <span>NODE SELECTOR</span>
                        <span>ONLINE / STABLE</span>
                    </div>
                </aside>
            </section>

            <?php if ($result): ?>
                <section class="results" aria-label="Hasil pemindaian">
                    <article class="metric-card">
                        <span class="metric-label">Target Node</span>
                        <strong class="metric-value"><?= htmlspecialchars($result['domain']) ?></strong>
                        <span class="metric-sub"><?= htmlspecialchars($result['ip']) ?></span>
                    </article>
                    <article class="metric-card">
                        <span class="metric-label">Network Latency</span>
                        <strong class="metric-value"><?= $result['latency'] < 0 ? 'TIMEOUT' : htmlspecialchars($result['latency']) . ' MS' ?></strong>
                        <span class="metric-sub"><?= htmlspecialchars($result['network_quality']) ?></span>
                    </article>
                    <article class="metric-card">
                        <span class="metric-label">HTTP Protocol</span>
                        <strong class="metric-value"><?= htmlspecialchars($result['http_code'] ?: 'NO RESPONSE') ?></strong>
                        <span class="metric-sub"><?= htmlspecialchars($result['server_software']) ?></span>
                    </article>
                    <article class="metric-card">
                        <span class="metric-label">AI Stability</span>
                        <strong class="metric-value"><?= htmlspecialchars($result['ai_score']) ?>%</strong>
                        <span class="metric-sub"><?= htmlspecialchars($result['predicted_hardware']) ?></span>
                    </article>
                </section>
            <?php endif; ?>

            <footer>
                <span>SYSTEM // ACTIVE</span>
                <span>PING 14MS · LOSS 0%</span>
            </footer>
        </main>
    </div>
</body>
</html>
