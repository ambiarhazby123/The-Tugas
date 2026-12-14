<?php
session_start();

$daftar_target = [
    'cat'                => 'Kucing',
    'dog'                => 'Anjing',
    'banana'             => 'Pisang',
    'sports car'         => 'Mobil Balap / Mobil',
    'coffee mug'         => 'Cangkir Kopi',
    'laptop'             => 'Laptop / Komputer',
    'acoustic guitar'    => 'Gitar',
    'cellular telephone' => 'Handphone / HP',
    'water bottle'       => 'Botol Minum'
];

if (isset($_GET['reset']) || !isset($_SESSION['target_key'])) {
    $random_key = array_rand($daftar_target);
    $_SESSION['target_key']   = $random_key;
    $_SESSION['target_label'] = $daftar_target[$random_key];

    if (isset($_GET['reset'])) {
        header("Location: gameai.php");
        exit;
    }
}

$target_key   = $_SESSION['target_key'];
$target_label = $_SESSION['target_label'];

$message = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_label'])) {
    $detected_label = strtolower(trim($_POST['ai_label']));
    $confidence = isset($_POST['ai_confidence']) ? $_POST['ai_confidence'] : '0';

    if (!empty($detected_label)) {
        if (stripos($detected_label, $target_key) !== false || stripos($detected_label, explode(' ', $target_key)[0]) !== false) {
            $status = "success";
            $message = "MISSION SUCCESS! AI mendeteksi " . strtoupper($detected_label) . " (" . $confidence . "%)!";
            $random_key = array_rand($daftar_target);
            $_SESSION['target_key']   = $random_key;
            $_SESSION['target_label'] = $daftar_target[$random_key];
        } else {
            $status = "danger";
            $message = "TARGET MISMATCH! Terdeteksi '" . strtoupper($detected_label) . "', target seharusnya " . strtoupper($target_label) . ".";
        }
    } else {
        $status = "warning";
        $message = "AI tidak mengenali objek pada gambar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cyber Vision AI - Red Protocol</title>
    
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-deep: #050101;
            --surface-glass: rgba(20, 4, 4, 0.85);
            --neon-red: #FF1E38;
            --neon-glow: rgba(255, 30, 56, 0.4);
            --text-main: #FFFFFF;
            --text-muted: #A1A1AA;
            --border-cyber: rgba(255, 30, 56, 0.3);
            --font-head: 'Orbitron', sans-serif;
            --font-body: 'Rajdhani', sans-serif;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            font-family: var(--font-body);
            font-size: 18px;
            margin: 0;
            padding: 40px 20px;
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(255, 30, 56, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 90% 80%, rgba(120, 0, 10, 0.15) 0%, transparent 45%);
        }

        .wrapper {
            max-width: 580px;
            margin: 0 auto;
        }

        .app-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .app-header h1 {
            font-family: var(--font-head);
            font-size: 40px;
            font-weight: 900;
            letter-spacing: 2px;
            margin: 0;
            color: var(--neon-red);
            text-shadow: 0 0 25px var(--neon-glow);
        }

        .app-header p {
            color: var(--text-muted);
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 5px;
        }

        .cyber-card {
            background: var(--surface-glass);
            backdrop-filter: blur(16px);
            border: 1px solid var(--border-cyber);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.8);
            position: relative;
            overflow: hidden;
        }

        .cyber-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 4px; height: 100%;
            background: var(--neon-red);
            box-shadow: 0 0 12px var(--neon-red);
        }

        .mission-header {
            font-family: var(--font-head);
            font-size: 11px;
            letter-spacing: 2px;
            color: var(--neon-red);
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .target-display {
            font-family: var(--font-head);
            font-size: 32px;
            font-weight: 700;
            color: #FFF;
            margin: 5px 0 12px 0;
            text-shadow: 0 0 10px rgba(255,255,255,0.3);
        }

        .signature-tag {
            display: inline-block;
            background: #000;
            color: var(--text-muted);
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid var(--border-cyber);
            font-family: var(--font-head);
            font-size: 11px;
            letter-spacing: 1px;
        }

        .btn-cyber {
            font-family: var(--font-head);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #000;
            color: var(--text-main);
            border: 1px solid var(--border-cyber);
            border-radius: 8px;
            padding: 10px 20px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }

        .btn-cyber:hover {
            background: rgba(255, 30, 56, 0.2);
            border-color: var(--neon-red);
            box-shadow: 0 0 15px var(--neon-glow);
        }

        .btn-action {
            width: 100%;
            background: var(--neon-red);
            color: #FFF;
            border: none;
            border-radius: 8px;
            padding: 15px;
            margin-top: 25px;
            font-family: var(--font-head);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            cursor: pointer;
            box-shadow: 0 0 20px var(--neon-glow);
            transition: 0.3s;
        }

        .btn-action:hover:not(:disabled) {
            background: #FF3B53;
            box-shadow: 0 0 30px rgba(255, 30, 56, 0.8);
        }

        .btn-action:disabled {
            background: #250B10;
            color: #666;
            cursor: not-allowed;
            border: 1px solid #401015;
            box-shadow: none;
        }

        label {
            display: block;
            font-family: var(--font-head);
            font-size: 11px;
            letter-spacing: 1px;
            color: var(--text-muted);
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        input[type="file"] {
            display: block;
            width: 100%;
            padding: 12px;
            background: #000;
            border: 1px dashed var(--border-cyber);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 16px;
            cursor: pointer;
        }

        input[type="file"]::-webkit-file-upload-button {
            background: var(--neon-red);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-family: var(--font-head);
            font-size: 10px;
            cursor: pointer;
            margin-right: 10px;
        }

        #preview {
            max-height: 250px;
            width: 100%;
            object-fit: cover;
            display: none;
            margin-top: 20px;
            border-radius: 8px;
            border: 1px solid var(--border-cyber);
        }

        #loading_status {
            font-family: var(--font-head);
            font-size: 11px;
            letter-spacing: 2px;
            color: var(--neon-red);
            text-align: center;
            display: none;
            margin-top: 15px;
        }

        .alert-box {
            border-radius: 12px;
            padding: 18px;
            margin-top: 20px;
            font-size: 18px;
            border: 1px solid;
        }

        .alert-box.success {
            background: rgba(0, 255, 120, 0.1);
            border-color: rgba(0, 255, 120, 0.4);
            color: #2EE68A;
        }

        .alert-box.danger {
            background: rgba(255, 30, 56, 0.1);
            border-color: rgba(255, 30, 56, 0.4);
            color: #FF5C6C;
        }

        .alert-box.warning {
            background: rgba(255, 180, 0, 0.1);
            border-color: rgba(255, 180, 0, 0.4);
            color: #FFC72C;
        }

        .alert-box h4 {
            font-family: var(--font-head);
            font-size: 11px;
            letter-spacing: 1px;
            margin: 0 0 5px 0;
        }
    </style>
    <link rel="stylesheet" href="network-theme.css">
</head>
<body>

    <div class="wrapper">
        <header class="app-header">
            <h1>CYBER VISION AI</h1>
            <p>Neural Target Protocol &bull; Red Edition</p>
        </header>

        <div class="cyber-card">
            <div class="mission-header">Current Objective</div>
            <div class="target-display">
                <?php echo strtoupper($target_label); ?>
            </div>
            <div>
                <span class="signature-tag">REQUIRED SIGNATURE: <?php echo strtoupper($target_key); ?></span>
            </div>
            <div>
                <a href="gameai.php?reset=1" class="btn-cyber">⚡ Refresh Target</a>
            </div>
        </div>

        <div class="cyber-card">
            <form id="game_form" action="" method="POST">
                <div>
                    <label for="image_input">Upload Target Image</label>
                    <input type="file" id="image_input" accept="image/*" onchange="processImage(event)" required>
                </div>

                <img id="preview" src="#" alt="Preview">
                <p id="loading_status">PROCESSING NEURAL NETWORK...</p>

                <input type="hidden" name="ai_label" id="ai_label">
                <input type="hidden" name="ai_confidence" id="ai_confidence">

                <button type="submit" id="submit_btn" class="btn-action" disabled>Analyze Image</button>
            </form>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $status; ?>">
                <h4>Analysis Report</h4>
                <p style="margin: 0;"><?php echo $message; ?></p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let model = null;

        async function loadModel() {
            model = await mobilenet.load();
            console.log("Model AI MobileNet Online!");
        }
        loadModel();

        async function processImage(event) {
            const file = event.target.files[0];
            if (!file) return;

            const preview = document.getElementById('preview');
            const loading = document.getElementById('loading_status');
            const submitBtn = document.getElementById('submit_btn');

            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';

            if (!model) {
                alert("Model AI masih dimuat, mohon tunggu sebentar...");
                return;
            }

            loading.style.display = 'block';
            submitBtn.disabled = true;
            submitBtn.textContent = 'ANALYZING...';

            preview.onload = async () => {
                const predictions = await model.classify(preview);
                loading.style.display = 'none';

                if (predictions.length > 0) {
                    const topPrediction = predictions[0];
                    document.getElementById('ai_label').value = topPrediction.className;
                    document.getElementById('ai_confidence').value = Math.round(topPrediction.probability * 100);

                    submitBtn.disabled = false;
                    submitBtn.textContent = 'ANALYZE IMAGE';
                }
            };
        }
    </script>
</body>
</html>