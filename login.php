<section class="auth-wrap">
    <div class="auth-aside">
        <span class="eyebrow">Selamat datang kembali</span>
        <h1>Senang melihat Anda lagi.</h1>
        <p>Masuk untuk mengelola toko, menelusuri produk, atau melanjutkan pesanan Anda.</p>
    </div>
    <form class="panel form-panel" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">
        <h2>Masuk ke akun</h2>
        <label>Email<input type="email" name="email" autocomplete="email" required maxlength="190"></label>
        <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button button-wide" type="submit">Masuk</button>
        <p class="form-foot">Belum punya akun? <a href="index.php?page=register">Buat akun</a></p>
    </form>
</section>
