<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/includes/aws_clients.php';

$pageTitle = 'Pengaturan';
$activeNav = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['action']) && $_POST['action'] === 'update_region') {
        $newRegion = $_POST['region'] ?? '';
        if (setRegion($newRegion)) {
            flash('success', 'Region berhasil diubah ke ' . $newRegion . '.');
        } else {
            flash('error', 'Region tidak valid.');
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $newName = $_POST['display_name'] ?? '';
        if (trim($newName) !== '') {
            setDisplayName($newName);
            flash('success', 'Nama tampilan berhasil diubah.');
        } else {
            flash('error', 'Nama tampilan tidak boleh kosong.');
        }
    }

    header('Location: /settings.php');
    exit;
}

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Konfigurasi</div>
    <h1>Pengaturan</h1>
    <div class="subtitle">Preferensi tampilan dan koneksi LocalStack.</div>
  </div>
</div>

<div class="two-col-panels">

  <div class="panel">
    <div class="panel-header"><h2>Region Default</h2></div>
    <div class="panel-body pad">
      <form method="post">
        <input type="hidden" name="action" value="update_region">
        <label>Pilih Region</label>
        <select name="region">
          <?php foreach (availableRegions() as $code => $label): ?>
            <option value="<?= htmlspecialchars($code) ?>" <?= $code === currentRegion() ? 'selected' : '' ?>>
              <?= htmlspecialchars($label) ?> (<?= htmlspecialchars($code) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <div class="alert alert-info" style="margin-bottom:16px;">
          Region ini dipakai di seluruh halaman (Dashboard, S3, EC2, CloudWatch). LocalStack tidak membedakan region
          secara fisik, tapi resource tetap dipisah per-region seperti AWS asli.
        </div>
        <button type="submit" class="btn btn-primary">Simpan Region</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Profil Tampilan</h2></div>
    <div class="panel-body pad">
      <form method="post">
        <input type="hidden" name="action" value="update_profile">
        <label>Nama Tampilan</label>
        <input type="text" name="display_name" value="<?= htmlspecialchars(currentDisplayName()) ?>" maxlength="40">
        <div class="alert alert-info" style="margin-bottom:16px;">
          Aplikasi ini berjalan dalam mode LocalStack tanpa sistem login sungguhan (lihat <code>includes/auth.php</code>),
          jadi belum ada fitur ganti password. Nama ini hanya untuk personalisasi tampilan dan tersimpan di session browser Anda.
        </div>
        <button type="submit" class="btn btn-primary">Simpan Nama</button>
      </form>
    </div>
  </div>

</div>

<div class="panel">
  <div class="panel-header"><h2>Informasi Koneksi</h2></div>
  <div class="panel-body pad">
    <table class="plain">
      <tr>
        <th style="width:200px;">Endpoint LocalStack</th>
        <td><?= htmlspecialchars(LOCALSTACK_ENDPOINT) ?></td>
      </tr>
      <tr>
        <th>Region Aktif</th>
        <td><?= htmlspecialchars(currentRegion()) ?></td>
      </tr>
      <tr>
        <th>Mode Kredensial</th>
        <td>Dummy (test/test) — sesuai konvensi LocalStack, tidak divalidasi.</td>
      </tr>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>