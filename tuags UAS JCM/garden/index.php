<?php
include 'koneksi.php';

$message = "";

// Proses Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['media_file'])) {

    $title = trim($_POST['title']);
    $file = $_FILES['media_file'];

    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];

    // Format file yang diizinkan
    $allowedImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedAudio = ['mp3', 'wav', 'ogg'];

    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileError === 0) {

        if (in_array($fileExt, array_merge($allowedImage, $allowedAudio))) {

            // Maksimal 5MB
            if ($fileSize <= 5 * 1024 * 1024) {

                // Nama file unik
                $newFileName = uniqid('media_', true) . '.' . $fileExt;

                $uploadDir = 'uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileDestination = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpName, $fileDestination)) {

                    // Simpan ke database
                    $stmt = $pdo->prepare(
                        "INSERT INTO garden_assets 
                        (title, file_name, file_type, file_size) 
                        VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $title,
                        $newFileName,
                        $fileExt,
                        $fileSize
                    ]);

                    $message = "
                    <div class='alert success'>
                        <span>🎉</span>
                        <div>
                            <b>Yeay! Aset berhasil diunggah!</b>
                            <small>File kamu sudah tersimpan di server 🙌</small>
                        </div>
                    </div>";

                } else {

                    $message = "
                    <div class='alert error'>
                        ❌ Gagal memindahkan file ke server.
                    </div>";
                }

            } else {

                $message = "
                <div class='alert error'>
                    ⚠️ Ukuran file terlalu besar! Maksimal 5MB.
                </div>";
            }

        } else {

            $message = "
            <div class='alert error'>
                ⚠️ Format file tidak didukung!
                Gunakan JPG, PNG, GIF, WEBP, MP3, WAV, atau OGG.
            </div>";
        }

    } else {

        $message = "
        <div class='alert error'>
            🗿 Terjadi kesalahan saat upload file.
        </div>";
    }
}

// Ambil data aset
$stmt = $pdo->query("SELECT * FROM garden_assets ORDER BY upload_date DESC");
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My File EUY   🗃️</title>

    <style>

        /* =========================
           RESET
        ========================= */

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Trebuchet MS", Arial, sans-serif;
            background:
                linear-gradient(135deg, #ffe4f1, #eee5ff, #e0f5ff);
            color: #573a39;
            min-height: 100vh;
        }

        /* =========================
           HEADER
        ========================= */

        .topbar {
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 2px solid #f3d5d4;
            padding: 18px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #f72828, #f72828);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: 0 5px 12px rgba(183, 137, 210, 0.2);
        }

        .brand h1 {
            margin: 0;
            font-size: 23px;
            color: #7b7a45;
        }

        .brand p {
            margin: 4px 0 0;
            color: #a18ba9;
            font-size: 13px;
        }

        .top-badge {
            background: #fff0f8;
            color: #fc0707;
            padding: 10px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: bold;
        }

        /* =========================
           CONTAINER
        ========================= */

        .container {
            width: 92%;
            max-width: 1150px;
            margin: 35px auto;
        }

        .welcome {
            text-align: center;
            margin-bottom: 28px;
        }

        .welcome h2 {
            color: #7a7e47;
            font-size: 30px;
            margin: 0 0 10px;
        }

        .welcome p {
            color: #9a85a6;
            margin: 0;
        }

        /* =========================
           UPLOAD CARD
        ========================= */

        .upload-card {
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid #f5dff0;
            border-radius: 28px;
            padding: 30px;
            box-shadow: 0 12px 35px rgba(160, 124, 190, 0.13);
            margin-bottom: 30px;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .section-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: #f5eaff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .section-title h3 {
            margin: 0;
            color: #757a47;
            font-size: 21px;
        }

        .section-title p {
            margin: 5px 0 0;
            font-size: 13px;
            color: #b3b595;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-weight: bold;
            color: #898a56;
            font-size: 14px;
        }

        input[type="text"] {
            width: 100%;
            padding: 14px 17px;
            border: 2px solid #eadcf1;
            border-radius: 14px;
            font-size: 14px;
            color: #767a47;
            outline: none;
            background: #fffaff;
            transition: 0.3s;
        }

        input[type="text"]:focus {
            border-color: #efeea4;
            box-shadow: 0 0 0 4px #f5edff;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #f5edec;
            border-radius: 15px;
            background: #fcf7ff;
            color: #ec4343;
            cursor: pointer;
        }

        .file-info {
            font-size: 12px;
            color: #f32929;
            margin-top: 8px;
        }

        .upload-btn {
            background: linear-gradient(135deg, #fdf904, #fdf904);
            color: white;
            border: none;
            padding: 14px 27px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            box-shadow: 0 6px 14px rgba(215, 137, 137, 0.25);
            transition: 0.3s;
        }

        .upload-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 18px rgba(215, 137, 137, 0.35);
        }

        .upload-btn:active {
            transform: scale(0.97);
        }

        /* =========================
           ALERT
        ========================= */

        .alert {
            padding: 15px 18px;
            border-radius: 15px;
            margin-bottom: 22px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert small {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            opacity: 0.8;
        }

        .success {
            background: #faf5f8;
            color: #4a11b3;
            border: 1px solid #faf5f8;
        }

        .error {
            background: #fff0f3;
            color: #fa0505;
            border: 1px solid #f5d0da;
        }

        /* =========================
           ASSET CARD
        ========================= */

        .asset-card {
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid #faf5f8;
            border-radius: 28px;
            padding: 30px;
            box-shadow: 0 12px 35px rgba(160, 124, 190, 0.13);
        }

        .asset-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .asset-heading h3 {
            margin: 0;
            color: #fd0404;
            font-size: 21px;
        }

        .asset-count {
            background: #faf5f8;
            color: #fc4a04;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* =========================
           TABLE
        ========================= */

        .table-wrapper {
            overflow-x: auto;
            border-radius: 16px;
            border: 1px solid #faf5f8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
            background: white;
        }

        th {
            background: linear-gradient(135deg, #fc2903, #c9ff04);
            color: white;
            padding: 17px 15px;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #faf5f8;
            font-size: 13px;
            color: #fc0505;
        }

        tbody tr:hover {
            background: #faf5f8;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .preview {
            width: 75px;
            height: 75px;
            object-fit: cover;
            border-radius: 14px;
            border: 3px solid #faf5f8;
            background: #faf5f8;
        }

        .media-box {
            width: 85px;
            height: 75px;
            background: #faf5f8;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ff0707;
            font-size: 28px;
        }

        audio {
            width: 190px;
            max-width: 100%;
        }

        .type-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 10px;
            background: #faf5f8;
            color: #eeff04;
            font-size: 11px;
            font-weight: bold;
        }

        .size-text {
            white-space: nowrap;
        }

        .open-btn {
            display: inline-block;
            text-decoration: none;
            background: #faf5f8;
            color: #fd0101;
            border: 1px solid #faf5f8;
            padding: 9px 13px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: bold;
            transition: 0.2s;
            white-space: nowrap;
        }

        .open-btn:hover {
            background: #f9d7eb;
            transform: translateY(-2px);
        }

        .empty {
            text-align: center;
            padding: 45px 20px;
            color: #fc0303;
        }

        .empty .emoji {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .empty h4 {
            color: #f70404;
            margin: 0 0 8px;
            font-size: 17px;
        }

        .empty p {
            margin: 0;
            font-size: 13px;
        }

        /* =========================
           FOOTER
        ========================= */

        footer {
            text-align: center;
            padding: 30px 15px;
            color: #ae03fd;
            font-size: 13px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 600px) {

            .topbar {
                padding: 15px 20px;
            }

            .brand h1 {
                font-size: 18px;
            }

            .brand-icon {
                width: 44px;
                height: 44px;
                font-size: 23px;
            }

            .container {
                width: 94%;
                margin: 25px auto;
            }

            .welcome h2 {
                font-size: 24px;
            }

            .upload-card,
            .asset-card {
                padding: 20px;
                border-radius: 22px;
            }

            .section-title h3,
            .asset-heading h3 {
                font-size: 18px;
            }

            .top-badge {
                font-size: 11px;
                padding: 8px 11px;
            }

            .upload-btn {
                width: 100%;
            }
        }

    </style>
    <link rel="stylesheet" href="../network-theme.css">

</head>

<body class="network-garden">

    <!-- HEADER -->

    <header class="topbar">

        <div class="brand">

            <div class="brand-icon">
                🗃️
            </div>

            <div>
                <h1>My File EUY</h1>
                <p>Manajement Asset Multimedia 🎨</p>
            </div>

        </div>

        <div class="top-badge">
            🙌 Ruang Kreative Anda
        </div>

    </header>


    <!-- CONTENT -->

    <main class="container">

        <div class="welcome">

            <h2>Hello Programer! 🗃️</h2>

            <p>
                Simpan dan kelola semua aset penting multimedia kamu di sini loh REK!🔥
            </p>

        </div>


        <!-- UPLOAD -->

        <section class="upload-card">

            <div class="section-title">

                <div class="section-icon">
                    ⬆️
                </div>

                <div>
                    <h3>Upload Aset Baru</h3>
                    <p>Add images or videos to your collection 🔥</p>
                </div>

            </div>


            <?= $message; ?>


            <form action="" method="POST" enctype="multipart/form-data">

                <div class="form-group">

                    <label>🏷️ Judul / Nama Aset</label>

                    <input
                        type="text"
                        name="title"
                        required
                        placeholder="Example: Sound Efffect / footage"
                    >

                </div>


                <div class="form-group">

                    <label>🖼️ Choose File Picture / Audio</label>

                    <input
                        type="file"
                        name="media_file"
                        accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg"
                        required
                    >

                    <div class="file-info">
                        🚨 Format: JPG, PNG, GIF, WEBP, MP3, WAV, OGG
                        <br>
                        📦 Maximals Size: 5MB
                    </div>

                </div>


                <button type="submit" class="upload-btn">
                    ⬆️ Upload Aset
                </button>

            </form>

        </section>


        <!-- DAFTAR ASET -->

        <section class="asset-card">

            <div class="asset-heading">

                <div class="section-title" style="margin-bottom: 0;">

                    <div class="section-icon">
                        📂
                    </div>

                    <div>
                        <h3>Your Asset Collection</h3>
                        <p>All Files Stored On The Server 🙌</p>
                    </div>

                </div>

                <div class="asset-count">
                    📦 <?= count($assets); ?> Aset
                </div>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>No</th>
                            <th>Preview / Media</th>
                            <th>Judul</th>
                            <th>Tipe</th>
                            <th>Ukuran</th>
                            <th>Aksi</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($assets)): ?>

                            <tr>

                                <td colspan="6">

                                    <div class="empty">

                                        <div class="emoji">
                                            🗃️
                                        </div>

                                        <h4> ndurung onok asset iki loh REK!</h4>

                                        <p>
                                            Jang upload file awal maneh
                                            dan mulai isi koleksi nya !🗃️
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php $no = 1; ?>

                            <?php foreach ($assets as $asset): ?>

                                <?php

                                $ext = strtolower($asset['file_type']);

                                $filePath = 'uploads/' . rawurlencode($asset['file_name']);

                                $safeTitle = htmlspecialchars(
                                    $asset['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                $safeFilePath = htmlspecialchars(
                                    $filePath,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                                <tr>

                                    <td>
                                        <?= $no++; ?>
                                    </td>


                                    <td>

                                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>

                                            <img
                                                src="<?= $safeFilePath; ?>"
                                                class="preview"
                                                alt="<?= $safeTitle; ?>"
                                            >

                                        <?php elseif (in_array($ext, ['mp3', 'wav', 'ogg'])): ?>

                                            <div style="margin-bottom: 6px;">
                                                <span style="font-size: 25px;">🎵</span>
                                            </div>

                                            <audio controls>

                                                <source
                                                    src="<?= $safeFilePath; ?>"
                                                    type="audio/<?= htmlspecialchars($ext, ENT_QUOTES, 'UTF-8'); ?>"
                                                >

                                            </audio>

                                        <?php else: ?>

                                            <div class="media-box">
                                                📁
                                            </div>

                                        <?php endif; ?>

                                    </td>


                                    <td>
                                        <b style="color: #fd0707;">
                                            <?= $safeTitle; ?>
                                        </b>
                                    </td>


                                    <td>

                                        <span class="type-badge">
                                            <?= strtoupper(htmlspecialchars($asset['file_type'], ENT_QUOTES, 'UTF-8')); ?>
                                        </span>

                                    </td>


                                    <td class="size-text">

                                        <?= number_format($asset['file_size'] / 1024, 2); ?>
                                        KB

                                    </td>


                                    <td>

                                        <a
                                            href="<?= $safeFilePath; ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="open-btn"
                                        >
                                            🔓 Buka File
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>


    <!-- FOOTER -->

    <footer>

        Dibuat dengan 🔥 untuk project Multimedia
        <br>
        💫 TULUY NGAJIEUN MESKPUN ETA HARARESE 💫

    </footer>

</body>

</html>