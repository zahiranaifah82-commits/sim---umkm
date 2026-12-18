<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan · SIM UMKM</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container error-page">
    <section class="panel">
        <span class="eyebrow">SIM UMKM</span>
        <h1>Permintaan belum dapat diproses</h1>
        <p><?= e($errorMessage ?? 'Terjadi kesalahan pada aplikasi. Silakan coba kembali.') ?></p>
        <?php if (!empty($debugMessage)): ?><pre class="debug"><?= e($debugMessage) ?></pre><?php endif; ?>
        <a class="button" href="index.php">Kembali ke beranda</a>
    </section>
</main>
</body>
</html>
