<div class="modal fade" id="stock-modal" tabindex="-1" aria-labelledby="stock-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="stock-form" autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title fs-4" id="stock-modal-title">Tambah Akun</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="stock-form-feedback" aria-live="polite"></div>
                <fieldset class="border-bottom pb-5 mb-5">
                    <legend class="fs-5 fw-bold">Info Game</legend>
                    <div class="row g-3">
                        <label class="col-md-6 form-label">Game
                            <select name="game_id" required class="form-select mt-1">
                                <option value="">Pilih game</option>
                                @foreach ($games as $game)
                                    <option value="{{ $game->id }}" @disabled(! $game->is_active)>
                                        {{ $game->name }}{{ $game->is_active ? '' : ' (nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class="col-md-6 form-label">Lokasi penyimpanan
                            <select name="simpan_id" class="form-select mt-1">
                                <option value="">Pilih lokasi</option>
                                @foreach ($profiles as $profile)
                                    <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="col-md-6 form-label">Jenis akun
                            <select name="kategori_akun_id" class="form-select mt-1"><option value="">Pilih game dahulu</option></select>
                        </label>
                        <label class="col-md-6 form-label">Server
                            <select name="server_id" class="form-select mt-1"><option value="">Pilih game dahulu</option></select>
                        </label>
                        <label class="col-12 form-label">Karakter
                            <select id="stock-characters" name="character_ids[]" class="form-select mt-1" multiple size="5"></select>
                            <small class="text-muted" id="stock-character-help">Pilih satu atau beberapa karakter. Di desktop, tahan Ctrl atau ⌘ untuk memilih lebih dari satu.</small>
                        </label>
                    </div>
                </fieldset>
                <fieldset class="border-bottom pb-5 mb-5">
                    <legend class="fs-5 fw-bold">Detail Akun</legend>
                    <div class="row g-3">
                        <label class="col-12 form-label">Judul
                            <input name="judul" class="form-control mt-1" maxlength="255" required>
                        </label>
                        <label class="col-md-4 form-label">Level
                            <input name="level" class="form-control mt-1" maxlength="255">
                        </label>
                        <label class="col-md-4 form-label">Gender
                            <select name="gender" class="form-select mt-1">
                                <option value="">Pilih gender</option>
                                <option value="male">Laki-laki</option>
                                <option value="female">Perempuan</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </label>
                        <label class="col-md-4 form-label">Tanggal beli
                            <input name="tanggal_beli" type="date" min="1000-01-01" class="form-control mt-1">
                        </label>
                        <label class="col-12 form-label">Catatan internal
                            <textarea name="catatan" class="form-control mt-1" rows="2" maxlength="5000"></textarea>
                        </label>
                    </div>
                </fieldset>
                <fieldset class="border-bottom pb-5 mb-5">
                    <legend class="fs-5 fw-bold">Harga</legend>
                    <div class="row g-3">
                        <label class="col-md-6 form-label">Harga beli (Rp)
                            <input name="harga_beli" type="number" inputmode="numeric" class="form-control mt-1" min="0" step="1" value="0" required>
                        </label>
                        <label class="col-md-6 form-label">Harga jual (Rp)
                            <input name="harga_jual" type="number" inputmode="numeric" class="form-control mt-1" min="1" step="1" required>
                        </label>
                    </div>
                    <output id="stock-profit" class="d-block rounded bg-light p-3 mt-2" aria-live="polite">Isi harga untuk menghitung laba dan margin.</output>
                </fieldset>
                <fieldset class="border-bottom pb-5 mb-5">
                    <legend class="fs-5 fw-bold">Data Login</legend>
                    <p id="stock-credential-hint" class="text-muted"></p>
                    <div class="row g-3">
                        <label class="col-md-4 form-label">Email login
                            <input name="email" type="email" class="form-control mt-1" maxlength="255" autocomplete="off">
                        </label>
                        <label class="col-md-4 form-label">Password akun
                            <input name="password" type="password" class="form-control mt-1" maxlength="255" autocomplete="new-password">
                        </label>
                        <label class="col-md-4 form-label">Password email
                            <input name="email_password" type="password" class="form-control mt-1" maxlength="255" autocomplete="new-password">
                        </label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="fs-5 fw-bold">Tampilan Katalog</legend>
                    <div class="row g-3">
                        <label class="col-12 form-label">Deskripsi publik
                            <textarea name="deskripsi" class="form-control mt-1" rows="3" maxlength="5000"></textarea>
                        </label>
                        <div class="col-12">
                            <label class="form-label" for="stock-images-input">Foto akun (maks 8 · JPG, PNG, WebP · 2 MB per foto)</label>
                            <input id="stock-images-input" type="file" class="form-control" name="images[]"
                                accept=".jpg,.jpeg,.png,.webp" multiple>
                            <small class="text-muted d-block mt-1">
                                Foto pertama menjadi sampul katalog. Seret foto untuk mengubah urutan.
                                Pastikan screenshot tidak memuat email, password, kode OTP, atau data login lain.
                            </small>
                        </div>
                        <div class="col-12">
                            <div id="stock-gallery" class="d-flex flex-wrap gap-2"></div>
                            <div id="stock-image-deletes"></div>
                            <p id="stock-gallery-empty" class="text-muted small mb-0">Belum ada foto.</p>
                        </div>
                        <label class="form-check form-switch ms-2 mt-4">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1">
                            <span class="form-check-label">Tampilkan di katalog</span>
                        </label>
                    </div>
                </fieldset>
            </div>
            <div class="modal-footer flex-wrap gap-2">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add_another" value="1" class="btn btn-light-primary" id="stock-add-another">Simpan &amp; tambah lagi</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="stock-credentials" tabindex="-1" aria-labelledby="stock-credentials-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-4" id="stock-credentials-title">Kredensial akun</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted" id="stock-credentials-state" role="status"></p>
                <dl class="mb-0" id="stock-credentials-values" hidden>
                    <dt>Email login</dt><dd data-secret="email" class="text-break font-monospace"></dd>
                    <dt>Password akun</dt><dd data-secret="password" class="text-break font-monospace"></dd>
                    <dt>Password email</dt><dd data-secret="email_password" class="text-break font-monospace mb-0"></dd>
                </dl>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
