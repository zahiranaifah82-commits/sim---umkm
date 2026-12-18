<?php $districtList = districts(); ?>
<section class="section section-narrow">
    <div class="section-heading">
        <div><span class="eyebrow">Mulai dari sini</span><h1>Bergabung dengan UMKM Kota</h1></div>
    </div>
    <div class="register-grid">
        <form class="panel form-panel" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register_tenant">
            <span class="form-icon">✳</span>
            <h2>Daftarkan toko UMKM</h2>
            <p class="muted">Toko baru mendapatkan status uji coba dan bisa langsung mengatur katalog.</p>
            <label>Nama toko<input name="store_name" required maxlength="150" placeholder="Contoh: Pempek Siger"></label>
            <label>Nama pemilik<input name="owner_name" required maxlength="150"></label>
            <label>Nomor telepon / WhatsApp<input name="phone" required maxlength="30" autocomplete="tel"></label>
            <label>Email untuk masuk<input type="email" name="email" required maxlength="190" autocomplete="email"></label>
            <label>Kata sandi<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Kecamatan dan kelurahan
                <select name="district_id" required>
                    <option value="">Pilih wilayah</option>
                    <?php foreach ($districtList as $district): ?>
                        <option value="<?= (int) $district['id'] ?>"><?= e($district['district_name'] . ' · ' . $district['subdistrict_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Alamat lengkap toko<input name="address_detail" required maxlength="255" placeholder="Nama jalan, nomor, dan patokan"></label>
            <div class="field-row">
                <label>Latitude<input type="number" step="any" name="latitude" required placeholder="-5.397159"></label>
                <label>Longitude<input type="number" step="any" name="longitude" required placeholder="105.266788"></label>
            </div>
            <button class="button button-wide" type="submit">Buat toko</button>
        </form>
        <form class="panel form-panel customer-register" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register_customer">
            <span class="form-icon form-icon-lilac">♡</span>
            <h2>Buat akun pelanggan</h2>
            <p class="muted">Simpan pesanan dan pantau status pengantaran dari satu tempat.</p>
            <label>Nama lengkap<input name="name" required maxlength="150" autocomplete="name"></label>
            <label>Email<input type="email" name="email" required maxlength="190" autocomplete="email"></label>
            <label>Kata sandi<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <button class="button button-wide button-dark" type="submit">Buat akun pelanggan</button>
            <p class="form-foot">Sudah terdaftar? <a href="index.php?page=login">Masuk di sini</a></p>
        </form>
    </div>
</section>
