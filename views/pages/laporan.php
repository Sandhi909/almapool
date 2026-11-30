<?php
// Laporan Bulanan — replika format dokumen Kolam Renang Al Ma'soem.
// Seluruh angka dihitung dari $LAPORAN (dummy) + tarif master.
if (!function_exists('e')) require_once __DIR__ . '/../../helpers.php';
$L = $LAPORAN;
$n = function ($v): string {
    if ($v === null || $v === '' || (float) $v == 0) return '-';
    return number_format((float) $v, 0, ',', '.');
};
// peta tarif tiket per nama
$tmap = [];
foreach ($TIKET as $t) $tmap[mb_strtolower($t['name'])] = ['a' => $t['price_a'], 'b' => $t['price_b'], 'c' => $t['price_c']];
// peta tarif member per jenis (normalisasi)
$mmap = [];
foreach ($MEMBER_PAKET as $jenis => $tiers) {
    $mmap[mb_strtolower($jenis)] = ['gold' => $tiers['GOLD']['price'] ?? 0, 'silver' => $tiers['SILVER']['price'] ?? 0];
}
$norm = function ($s): string { return mb_strtolower(trim(preg_replace('/^-\s*/', '', $s))); };
// peta tarif les
$lmap = [];
foreach ($LES_PAKET as $p) {
    $lmap[mb_strtolower($p['name'])] = $p['price'];
    $lmap['les ' . mb_strtolower($p['name'])] = $p['price'];
}

/* --- hitung tiket --- */
$tiketRows = [];
$totQa = 0; $totQb = 0; $totQc = 0; $totLbr = 0; $totTiket = 0;
foreach ($L['tiket'] as $r) {
    $t = $tmap[mb_strtolower($r['nama'])] ?? ['a' => 0, 'b' => 0, 'c' => 0];
    $ta = $t['a']; $tb = $t['b']; $tc = $t['c'];
    $qa = (float) ($r['qa'] ?? 0);
    $qb = (float) ($r['qb'] ?? 0);
    $qc = (float) ($r['qc'] ?? 0);
    $ja = $qa * $ta;
    $jb = $qb * $tb;
    $jc = $qc * $tc;
    $jml = $ja + $jb + $jc;
    $tiketRows[] = array_merge($r, ['ta' => $ta, 'tb' => $tb, 'tc' => $tc,
        'qa' => $qa, 'qb' => $qb, 'qc' => $qc,
        'ja' => $ja, 'jb' => $jb, 'jc' => $jc, 'jml' => $jml]);
    $totQa += $qa; $totQb += $qb; $totQc += $qc;
    $totLbr += $qa + $qb + $qc;
    $totTiket += $jml;
}
/* --- hitung member --- */
$memberRows = [];
$totQG = 0; $totQS = 0; $totMember = 0;
foreach ($L['member'] as $r) {
    $p = $mmap[$norm($r['jenis'])] ?? ['gold' => 0, 'silver' => 0];
    $jg = $r['qg'] * $p['gold']; $js = $r['qs'] * $p['silver'];
    $memberRows[] = array_merge($r, ['tg' => $p['gold'], 'ts' => $p['silver'], 'jg' => $jg, 'js' => $js, 'jml' => $jg + $js]);
    $totQG += $r['qg']; $totQS += $r['qs']; $totMember += $jg + $js;
}
/* --- hitung les --- */
$lesRows = [];
$totQPutra = 0; $totQPutri = 0; $totLes = 0;
foreach ($L['les'] as $r) {
    $tarif = $lmap[mb_strtolower($r['jenis'])] ?? 0;
    $jpra = $r['qputra'] * $tarif; $jpri = $r['qputri'] * $tarif;
    $lesRows[] = array_merge($r, ['tarif' => $tarif, 'jpra' => $jpra, 'jpri' => $jpri, 'jml' => $jpra + $jpri]);
    $totQPutra += $r['qputra']; $totQPutri += $r['qputri']; $totLes += $jpra + $jpri;
}
$totSewaLes = $L['sewa_alat'] + $totLes;
$tambahan = (float) ($L['tambahan'] ?? 0);
$totPenerimaan = $totTiket + $totMember + $totSewaLes + $tambahan;
$totBiaya = array_sum(array_column($L['biaya'], 'jumlah'));
$bersih = $totPenerimaan - $totBiaya;
$cashbon = $L['setoran'][0]['jumlah'] + $L['setoran'][1]['jumlah'];
$keYab = $cashbon + ($L['setoran'][2]['jumlah'] - $totBiaya);
?>
<style>
.lap-wrap{font-family:Arial,Helvetica,sans-serif;font-size:11.5px;color:#111;background:#fff}
  .lap-wrap table { border-collapse: collapse; width: 100%; margin-bottom: 5px; table-layout: fixed; }
.lap-wrap th,.lap-wrap td{border:1px solid #333;padding:3px 6px;vertical-align:top;box-sizing:border-box}
.lap-wrap thead th{background:#d7e7f7;text-align:center}
.lap-wrap tr.sec td,.lap-wrap tr.sec th{background:#fbe3ae;font-weight:700}
.lap-wrap tr.sec-bop td,.lap-wrap tr.sec-bop th{background:#d7e7f7;font-weight:700}
.lap-wrap tr.sec-bersih td,.lap-wrap tr.sec-bersih th{background:#bae6fd;color:#111;font-weight:700;border:1px solid #333}
.lap-wrap tr.sec-setoran td,.lap-wrap tr.sec-setoran th{background:#d7e7f7;font-weight:700}
.lap-wrap .c{text-align:center}
.lap-wrap .r{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.lap-wrap .b{font-weight:700}
.lap-title{text-align:center;font-weight:700}

@media print {
  .no-print { display: none !important; }
  .kasir-hero { display: none !important; }
  .tt-sidebar, .tt-topbar, .tt-user, .tt-brand { display: none !important; }
  .tt-body { margin-left: 0 !important; }
  .tt-main { padding: 0 !important; margin: 0 !important; }
  .tt-card { box-shadow: none !important; border: 0 !important; padding: 0 !important; }
  .lap-wrap { font-size: 9.5px; }
  .lap-wrap th, .lap-wrap td { padding: 1px 1px; border-color: #000; }
  .lap-wrap thead th { background: #d7e7f7 !important; color: #111 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; vertical-align: middle; line-height: 1.1; }
  .lap-wrap tr.sec td, .lap-wrap tr.sec th { background: #fbe3ae !important; color: #111 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .lap-wrap tr.sec-bop td, .lap-wrap tr.sec-bop th { background: #d7e7f7 !important; color: #111 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .lap-wrap tr.sec-bersih td, .lap-wrap tr.sec-bersih th { background: #bae6fd !important; color: #111 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .lap-wrap tr.sec-setoran td, .lap-wrap tr.sec-setoran th { background: #d7e7f7 !important; color: #111 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .lap-wrap img { max-height: 28px; }
  .lap-wrap table { page-break-inside: auto; width: 100% !important; table-layout: fixed; margin-bottom: 5px; }
  .lap-wrap tr { page-break-inside: avoid; page-break-after: auto; }
  .lap-title { font-size: 12px; }
  @page { margin: 4mm 4mm; size: 210mm 330mm; }
  body { margin: 0; padding: 0; }
}
</style>

<?php
/* --- selector tipe laporan (harian / mingguan / bulanan) --- */
$type = $TYPE ?? 'bulanan';
$P = $PERIOD ?? [];
$judulLap = ['harian' => 'HARIAN', 'mingguan' => 'MINGGUAN', 'bulanan' => 'BULANAN'][$type] ?? 'BULANAN';
// Periode mingguan selalu 4 minggu per bulan: 1-7, 8-14, 15-21, 22-akhir bulan.
$lapMonth = (int) ($P['month'] ?? date('n'));
$lapYear = (int) ($P['year'] ?? date('Y'));
$lapWeek = (int) ($P['week'] ?? current_week_of_month());
$lapLastDay = (int) date('t', mktime(0, 0, 0, $lapMonth, 1, $lapYear));
?>
<div class="kasir-hero p-3 p-md-4 mb-3 d-flex flex-wrap align-items-center gap-3 position-relative no-print" style="z-index:1">
  <div class="d-flex align-items-center gap-3" style="position:relative;z-index:1">
    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white" style="width:48px;height:48px;color:#0ea5e9;box-shadow:0 4px 12px rgba(0,0,0,.12)"><i class="bi bi-file-earmark-bar-graph fs-4"></i></span>
    <div>
      <h5 class="mb-0 fw-bold" style="font-family:'Plus Jakarta Sans'">Laporan <?= e($judulLap) ?> Kolam Renang</h5>
      <small class="opacity-90"><?= e($L['periode']) ?> &bull; Penerimaan &rarr; BOP &rarr; Setoran YAB &bull; Total: <?= e($n($totPenerimaan)) ?></small>
    </div>
  </div>
  <div class="ms-auto d-flex gap-2" style="position:relative;z-index:1">
    <span class="badge bg-white text-primary" style="font-size:.70rem;border-radius:9999px;padding:.4rem .7rem"><?= e($judulLap) ?></span>
    <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25" style="backdrop-filter:blur(8px);border-radius:9999px;padding:.4rem .7rem">Bersih: <?= e($n($bersih)) ?></span>
  </div>
</div>
<div class="d-flex flex-column gap-2 mb-3 no-print">
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
    <form id="lapForm" method="get" action="<?= url('index.php') ?>" class="d-flex align-items-center flex-wrap gap-2" style="max-width: 760px">
      <input type="hidden" name="page" value="laporan">
      <input type="hidden" name="type" id="fType" value="<?= e($type) ?>">
      <div class="btn-group" role="group">
        <button type="button" class="btn btn-outline-secondary btn-sm <?= $type === 'harian' ? 'active' : '' ?>" data-type="harian"><i class="bi bi-calendar-day me-1"></i>Harian</button>
        <button type="button" class="btn btn-outline-secondary btn-sm <?= $type === 'mingguan' ? 'active' : '' ?>" data-type="mingguan"><i class="bi bi-calendar-week me-1"></i>Mingguan</button>
        <button type="button" class="btn btn-outline-secondary btn-sm <?= $type === 'bulanan' ? 'active' : '' ?>" data-type="bulanan"><i class="bi bi-calendar-month me-1"></i>Bulanan</button>
      </div>

      <span id="grpHarian" class="d-none"><input type="date" name="tanggal" class="form-control form-control-sm" style="max-width:200px" value="<?= e($P['date'] ?? date('Y-m-d')) ?>"></span>

      <span id="grpMingguan" class="d-none d-flex align-items-center gap-1">
        <select name="bulan" class="form-select form-select-sm" style="max-width:130px">
          <?php for ($b = 1; $b <= 12; $b++): ?>
          <option value="<?= $b ?>" <?= $b == $lapMonth ? 'selected' : '' ?>><?= bulan_indo($b) ?></option>
          <?php endfor; ?>
        </select>
        <select name="minggu" class="form-select form-select-sm" style="max-width:170px">
          <?php for ($w = 1; $w <= 4; $w++):
            $awal = ($w - 1) * 7 + 1;
            $akhir = $w === 4 ? $lapLastDay : $awal + 6;
          ?>
          <option value="<?= $w ?>" <?= $w === $lapWeek ? 'selected' : '' ?>>Minggu <?= $w ?> (<?= $awal ?>-<?= $akhir ?>)</option>
          <?php endfor; ?>
        </select>
        <select name="tahun" class="form-select form-select-sm" style="max-width:100px">
          <?php for ($t = 2024; $t <= 2027; $t++): ?>
          <option value="<?= $t ?>" <?= $t == $lapYear ? 'selected' : '' ?>><?= $t ?></option>
          <?php endfor; ?>
        </select>
      </span>

      <span id="grpBulanan" class="d-none d-flex align-items-center gap-1">
        <select name="bulan" class="form-select form-select-sm" style="max-width:160px">
          <?php for ($b = 1; $b <= 12; $b++): ?>
          <option value="<?= $b ?>" <?= $b == ($P['month'] ?? date('n')) ? 'selected' : '' ?>><?= bulan_indo($b) ?></option>
          <?php endfor; ?>
        </select>
        <select name="tahun" class="form-select form-select-sm" style="max-width:100px">
          <?php for ($t = 2024; $t <= 2027; $t++): ?>
          <option value="<?= $t ?>" <?= $t == ($P['year'] ?? date('Y')) ? 'selected' : '' ?>><?= $t ?></option>
          <?php endfor; ?>
        </select>
      </span>

      <button class="btn btn-tt btn-sm" type="submit">Tampilkan</button>
    </form>
    <div class="d-flex gap-2 no-print">
      <button class="btn btn-light btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
      <a class="btn btn-light btn-sm" href="<?= url(auth_role() === 'keuangan' ? 'index.php?page=tagihan' : 'index.php?page=transaksi') ?>">Kembali</a>
    </div>
  </div>
  <script>
  (function(){
    var grp = {harian:'grpHarian',mingguan:'grpMingguan',bulanan:'grpBulanan'};
    function show(t){
      document.getElementById('fType').value = t;
      document.querySelectorAll('[id^=grp]').forEach(function(el){el.classList.add('d-none');});
      document.getElementById(grp[t]).classList.remove('d-none');
    }
    document.querySelectorAll('[data-type]').forEach(function(b){
      b.addEventListener('click', function(){ show(b.getAttribute('data-type')); });
    });
    show('<?= e($type) ?>');
  })();
  </script>
</div>
<small class="text-muted d-block mb-2 no-print"><i class="bi bi-info-circle me-1"></i>Seluruh total dihitung otomatis dari transaksi pada periode di atas. Setoran QRIS, Transfer, dan Uang Tunai otomatis dari metode bayar transaksi kasir.</small>

<div class="tt-card lap-wrap" id="lapPrint">
  <div class="text-center mb-1"><img src="<?= url(APP_LOGO) ?>" alt="Logo" style="height:28px"></div>
  <div class="lap-title">LAPORAN <?= e($judulLap) ?> <?= e($APP['nama_kolam']) ?></div>
  <div class="lap-title mb-1"><?= e($L['periode']) ?></div>
  
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:22%">
      <col style="width:20%">
      <col style="width:12%">
      <col style="width:20%">
      <col style="width:23%">
    </colgroup>
    <tbody>
      <tr class="sec"><td style="width:26px">I.</td><td>Saldo Awal Kas</td>
        <td class="c">Bon blm disetor (Rp)</td><td class="r"><?= e($n($L['saldo_awal']['bon'])) ?></td>
        <td class="c">Uang Tunai (Rp)</td><td class="r"><?= e($n($L['saldo_awal']['tunai'])) ?></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:9%">
      <col style="width:21%">
      <col style="width:6%">
      <col style="width:9%">
      <col style="width:6%">
      <col style="width:9%">
      <col style="width:6%">
      <col style="width:9%">
      <col style="width:8%">
      <col style="width:14%">
    </colgroup>
    <thead>
      <tr><th colspan="11" style="text-align:left">II.&nbsp;&nbsp;Penerimaan</th></tr>
      <tr><th style="width:26px" rowspan="2">A</th><th rowspan="2">Kategori</th><th rowspan="2">Tiket</th><th class="c" colspan="2">Tarif A</th><th class="c" colspan="2">Tarif B</th><th class="c" colspan="2">Tarif C</th><th class="c" rowspan="2">Jumlah</th><th class="c" style="white-space:nowrap" rowspan="2">Jumlah (Rp)</th></tr>
      <tr><th class="c">(Rp)</th><th class="c">Pengunjung</th><th class="c">(Rp)</th><th class="c">Pengunjung</th><th class="c">(Rp)</th><th class="c">Pengunjung</th></tr>
    </thead>
    <tbody>
      <?php
      $tByName = [];
      foreach ($TIKET as $t) $tByName[$t['name']] = $t;
      $groupIndex = array_flip(array_keys(ticket_groups()));
      $subIndex = [];
      foreach (ticket_groups() as $g => $def) {
          $i = 0;
          foreach ($def['subs'] as $sk => $sl) { $subIndex[$sk] = $i++; }
      }
      $sortedTiket = $tiketRows;
      usort($sortedTiket, function ($a, $b) use ($tByName, $groupIndex, $subIndex) {
          $ta = $tByName[$a['nama']] ?? null;
          $ka = $ta ? ticket_group_key($ta) : ticket_group_guess($a['nama']);
          $fa = ticket_group_flat()[$ka] ?? null;
          $ga = $fa['group'] ?? 'EKSTERNAL';
          $tb = $tByName[$b['nama']] ?? null;
          $kb = $tb ? ticket_group_key($tb) : ticket_group_guess($b['nama']);
          $fb = ticket_group_flat()[$kb] ?? null;
          $gb = $fb['group'] ?? 'EKSTERNAL';
          $cmp = ($groupIndex[$ga] ?? 99) <=> ($groupIndex[$gb] ?? 99);
          if ($cmp !== 0) return $cmp;
          $sa = $subIndex[$ka] ?? 99;
          $sb = $subIndex[$kb] ?? 99;
          if ($sa !== $sb) return $sa <=> $sb;
          return strcmp($a['nama'], $b['nama']);
      });
      // Kategori tampilan laporan. Tiket dengan kegiatan yang sama bisa
      // digabung ke sub-grup lain khusus untuk laporan (kata kunci => sub-grup).
      $mergeKat = [
          'sport day' => 'INTERNAL_YAB',
          'ekskul psam' => 'INTERNAL_YAB',
          'ekstrakurikuler' => 'INTERNAL_PSAM',
          'cashback' => 'EKSTERNAL_UMUM',
      ];
      // Bersihkan nama tiket untuk ditampilkan (buang kata kategori yang sudah ada di kolom Kategori).
      $cleanName = function (string $s): string {
          $s = preg_replace('/^internal\s+/i', '', $s);
          $s = preg_replace('/\beksternal\b/i', '', $s);
          $s = preg_replace('/\s+/', ' ', trim($s));
          return $s;
      };
      // Info kategori per baris.
      $rowMeta = function (array $r) use ($tByName, $mergeKat) {
          $t = $tByName[$r['nama']] ?? null;
          $k = $t ? ticket_group_key($t) : ticket_group_guess($r['nama']);
          $namaLower = mb_strtolower($r['nama']);
          foreach ($mergeKat as $kw => $to) {
              if (str_contains($namaLower, $kw)) { $k = $to; break; }
          }
          $f = ticket_group_flat()[$k] ?? null;
          $group = $f['group'] ?? 'EKSTERNAL';
          // Tampilan kategori: Internal & Eksternal digabung jadi satu label.
          if ($group === 'INTERNAL' || $group === 'EKSTERNAL') {
              $cat = $f['group_label'] ?? $group; // 'Internal' / 'Eksternal'
          } elseif ($k === 'KHUSUS_EKSTERNAL') {
              $cat = 'Eksternal Khusus';
          } elseif ($group === 'VOUCHER') {
              $cat = 'Voucher';
          } else {
              $cat = ($f['group_label'] ?? '-') . ' › ' . ($f['sub_label'] ?? '-');
          }
          $mergeCat = ($f['group_label'] ?? '-') . ' › ' . ($f['sub_label'] ?? '-');
          return [
              'key' => $k,
              'cat' => $cat,
              'mergeCat' => $mergeCat,
              'group' => $group,
          ];
      };
      // Gabungkan tiket dengan kategori & tarif A sama menjadi satu baris.
      // Tarif B/C hanya dianggap pembeda bila memang ada pengunjungnya.
      $rowsPrint = [];
      foreach ($sortedTiket as $r) {
          $m = $rowMeta($r);
          $target = null;
          foreach ($rowsPrint as $gi => $g) {
              if ($g['mergeCat'] !== $m['mergeCat']) continue;
              if ($g['qa'] > 0 && $r['qa'] > 0 && (float) $g['ta'] !== (float) $r['ta']) continue;
              if ($g['qb'] > 0 && $r['qb'] > 0 && (float) $g['tb'] !== (float) $r['tb']) continue;
              if ($g['qc'] > 0 && $r['qc'] > 0 && (float) $g['tc'] !== (float) $r['tc']) continue;
              $target = $gi;
              break;
          }
          if ($target === null) {
              $rowsPrint[] = [
                  'names' => [$cleanName($r['nama'])],
                  'key' => $m['key'],
                  'cat' => $m['cat'],
                  'mergeCat' => $m['mergeCat'],
                  'group' => $m['group'],
                  'ta' => $r['ta'], 'tb' => $r['tb'], 'tc' => $r['tc'],
                  'qa' => $r['qa'], 'qb' => $r['qb'], 'qc' => $r['qc'],
                  'jml' => $r['jml'],
              ];
              continue;
          }
          $g = &$rowsPrint[$target];
          $g['names'][] = $cleanName($r['nama']);
          if ($g['qa'] == 0 && $r['qa'] > 0) $g['ta'] = $r['ta'];
          if ($g['qb'] == 0 && $r['qb'] > 0) $g['tb'] = $r['tb'];
          if ($g['qc'] == 0 && $r['qc'] > 0) $g['tc'] = $r['tc'];
          $g['qa'] += $r['qa'];
          $g['qb'] += $r['qb'];
          $g['qc'] += $r['qc'];
          $g['jml'] += $r['jml'];
          if ((float) $g['ta'] == 0.0) $g['ta'] = $r['ta'];
          if ((float) $g['tb'] == 0.0) $g['tb'] = $r['tb'];
          if ((float) $g['tc'] == 0.0) $g['tc'] = $r['tc'];
          unset($g);
      }
      // Urutkan hasil gabungan sesuai urutan grup & sub-grup.
      usort($rowsPrint, function ($a, $b) use ($groupIndex, $subIndex) {
          $c = ($groupIndex[$a['group']] ?? 99) <=> ($groupIndex[$b['group']] ?? 99);
          if ($c !== 0) return $c;
          return ($subIndex[$a['key']] ?? 99) <=> ($subIndex[$b['key']] ?? 99);
      });
      // Hitung rowspan untuk kolom Kategori (gabung baris dengan kategori sama).
      $catSpan = array_fill(0, count($rowsPrint), 0);
      $i = 0; $total = count($rowsPrint);
      while ($i < $total) {
          $j = $i;
          while ($j + 1 < $total && $rowsPrint[$j + 1]['cat'] === $rowsPrint[$i]['cat']) $j++;
          $catSpan[$i] = $j - $i + 1;
          $i = $j + 1;
      }
      ?>
      <?php foreach ($rowsPrint as $idx => $r): $lbr = $r['qa'] + $r['qb'] + $r['qc']; ?>
      <?php
      $gKey = $r['group'];
      $gBg = ['INTERNAL' => '#eef4ff', 'EKSTERNAL' => '#fef9e7', 'KHUSUS' => '#fdf2f8', 'VOUCHER' => '#ecfeff'][$gKey] ?? '#f3f4f6';
      ?>
      <tr>
        <?php if ($idx === 0): ?><td rowspan="<?= max(1, count($rowsPrint)) ?>"></td><?php endif; ?>
        <?php if ($catSpan[$idx] > 0): ?>
        <td style="vertical-align:middle;background:<?= e($gBg) ?>;font-weight:600;font-size:1em;word-break:break-word;line-height:1.2" rowspan="<?= $catSpan[$idx] ?>"><?= e($r['cat']) ?></td>
        <?php endif; ?>
        <td><?= e(implode(', ', $r['names'])) ?></td>
        <td class="r"><?= e($n($r['ta'])) ?></td><td class="r"><?= e($n($r['qa'])) ?></td>
        <td class="r"><?= e($n($r['tb'])) ?></td><td class="r"><?= e($n($r['qb'])) ?></td>
        <td class="r"><?= e($n($r['tc'])) ?></td><td class="r"><?= e($n($r['qc'])) ?></td>
        <td class="r b"><?= e($n($lbr)) ?></td>
        <td class="r b"><?= e($n($r['jml'])) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="sec-bop"><td colspan="9">Total Penerimaan dari Tiket</td><td></td><td class="r b"><?= e($n($totTiket)) ?></td></tr>
      <tr class="sec-bop"><td colspan="9">Jumlah Tiket Keluar</td><td class="r b"><?= e($n($totLbr)) ?></td><td></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:20%">
      <col style="width:10%">
      <col style="width:7%">
      <col style="width:10%">
      <col style="width:10%">
      <col style="width:7%">
      <col style="width:13%">
      <col style="width:20%">
    </colgroup>
    <thead>
      <tr><th style="width:26px" rowspan="2">B</th><th rowspan="2">Jenis Member</th><th class="c" colspan="3">Gold</th><th class="c" colspan="3">Silver</th><th class="c" style="white-space:nowrap" rowspan="2">Jumlah (Rp)</th></tr>
      <tr><th class="c">Tarif (Rp)</th><th class="c">Qty</th><th class="c">Jumlah</th><th class="c">Tarif (Rp)</th><th class="c">Qty</th><th class="c">Jumlah</th></tr>
    </thead>
    <tbody>
      <?php $mi = 0; foreach ($memberRows as $r): ?>
      <tr>
        <?php if ($mi === 0 && count($memberRows) > 0): ?><td rowspan="<?= count($memberRows) ?>"></td><?php endif; $mi++; ?>
        <td><?= e($r['jenis']) ?></td>
        <td class="r"><?= e($n($r['tg'])) ?></td><td class="r"><?= e($n($r['qg'])) ?></td><td class="r"><?= e($n($r['jg'])) ?></td>
        <td class="r"><?= e($n($r['ts'])) ?></td><td class="r"><?= e($n($r['qs'])) ?></td><td class="r"><?= e($n($r['js'])) ?></td>
        <td class="r"><?= e($n($r['jml'])) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="sec-bop"><td></td><td>Total Penerimaan dari Member</td>
        <td></td><td class="r b"><?= e($n($totQG)) ?></td><td></td>
        <td></td><td class="r b"><?= e($n($totQS)) ?></td><td></td>
        <td class="r b"><?= e($n($totMember)) ?></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:20%">
      <col style="width:12%">
      <col style="width:9%">
      <col style="width:13%">
      <col style="width:9%">
      <col style="width:14%">
      <col style="width:20%">
    </colgroup>
    <thead>
      <tr><th style="width:26px" rowspan="2">C</th><th rowspan="2">Jenis</th><th class="c" rowspan="2">Tarif (Rp)</th><th class="c" colspan="2">Putra</th><th class="c" colspan="2">Putri</th><th class="c" style="white-space:nowrap" rowspan="2">Jumlah (Rp)</th></tr>
      <tr><th class="c">Qty</th><th class="c">Jumlah</th><th class="c">Qty</th><th class="c">Jumlah</th></tr>
    </thead>
    <tbody>
      <?php
      // Separate Privat and Reguler
      $privatRows = []; $regulerRows = [];
      foreach ($lesRows as $r) {
          $name = strtolower(preg_replace('/^les\s+/i', '', (string)($r['jenis'] ?? '')));
          if (str_contains($name, 'private') || str_contains($name, 'privat')) $privatRows[] = $r;
          elseif (str_contains($name, 'reguler') || str_contains($name, 'regular')) $regulerRows[] = $r;
      }
      $lesRowCount = count($privatRows) + count($regulerRows) + 1;
      $lesFirstCellDone = false;
      ?>
      <!-- PRIVATE rows -->
      <?php foreach ($privatRows as $r): ?>
      <tr>
        <?php if (!$lesFirstCellDone): ?><td rowspan="<?= $lesRowCount ?>"></td><?php $lesFirstCellDone = true; endif; ?>
        <td><?= e(preg_replace('/^les\s+/i', '', (string)($r['jenis'] ?? ''))) ?></td><td class="r"><?= e($n($r['tarif'])) ?></td>
        <td class="r"><?= e($n($r['qputra'])) ?></td><td class="r"><?= e($n($r['jpra'])) ?></td>
        <td class="r"><?= e($n($r['qputri'])) ?></td><td class="r"><?= e($n($r['jpri'])) ?></td>
        <td class="r b"><?= e($n($r['jml'])) ?></td>
      </tr>
      <?php endforeach; ?>

      <!-- REGULER rows -->
      <?php foreach ($regulerRows as $r): ?>
      <tr>
        <?php if (!$lesFirstCellDone): ?><td rowspan="<?= $lesRowCount ?>"></td><?php $lesFirstCellDone = true; endif; ?>
        <td><?= e(preg_replace('/^les\s+/i', '', (string)($r['jenis'] ?? ''))) ?></td><td class="r"><?= e($n($r['tarif'])) ?></td>
        <td class="r"><?= e($n($r['qputra'])) ?></td><td class="r"><?= e($n($r['jpra'])) ?></td>
        <td class="r"><?= e($n($r['qputri'])) ?></td><td class="r"><?= e($n($r['jpri'])) ?></td>
        <td class="r b"><?= e($n($r['jml'])) ?></td>
      </tr>
      <?php endforeach; ?>

      <!-- SEWA ALAT row -->
      <tr>
        <?php if (!$lesFirstCellDone): ?><td rowspan="<?= $lesRowCount ?>"></td><?php $lesFirstCellDone = true; endif; ?>
        <td colspan="6">Sewa Alat</td>
        <td class="r b"><?= e($n($L['sewa_alat'])) ?></td>
      </tr>

      <tr class="sec-bop"><td></td><td colspan="6">Total Penerimaan dari Alat Sewa dan Les</td>
        <td class="r b"><?= e($n($totSewaLes)) ?></td></tr>
      <?php if ($tambahan > 0): ?>
      <tr><td></td><td colspan="6">Biaya Tambahan Silver Hari Libur</td><td class="r"><?= e($n($tambahan)) ?></td></tr>
      <?php endif; ?>
      <tr class="sec"><td></td><td colspan="6">Total Penerimaan</td><td class="r b"><?= e($n($totPenerimaan)) ?></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:20%">
      <col style="width:12%">
      <col style="width:9%">
      <col style="width:13%">
      <col style="width:9%">
      <col style="width:14%">
      <col style="width:20%">
    </colgroup>
    <tbody>
      <tr class="sec"><td style="width:26px">III.</td><td colspan="6">Biaya Operasional Kolam</td><td class="c">Jumlah (Rp)</td></tr>
      <?php $bi = 0; foreach ($L['biaya'] as $b): ?>
      <tr>
        <?php if ($bi === 0 && count($L['biaya']) > 0): ?><td rowspan="<?= count($L['biaya']) ?>"></td><?php endif; $bi++; ?>
        <td colspan="6"><?= e($b['nama']) ?></td><td class="r"><?= e($n($b['jumlah'])) ?></td></tr>
      <?php endforeach; ?>
      <tr class="sec"><td></td><td colspan="6">Total Biaya Operasional</td><td class="r b"><?= e($n($totBiaya)) ?></td></tr>
      <tr class="sec"><td>IV.</td><td colspan="6">Penerimaan di Kurang BOP Kolam</td><td class="r b"><?= e($n($bersih)) ?></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:22%">
      <col style="width:55%">
      <col style="width:20%">
    </colgroup>
    <tbody>
      <tr class="sec-setoran"><td style="width:26px">V.</td><td>Setoran</td><td class="c">Keterangan</td><td class="c">Jumlah (Rp)</td></tr>
      <tr><td rowspan="5"></td><td rowspan="3" style="vertical-align:middle">Cashbon disetor</td><td><?= e($L['setoran'][0]['nama']) ?></td><td class="r"><?= e($n($L['setoran'][0]['jumlah'])) ?></td></tr>
      <tr><td><?= e($L['setoran'][1]['nama']) ?></td><td class="r"><?= e($n($L['setoran'][1]['jumlah'])) ?></td></tr>
      <tr class="sec"><td>Total Cashbon</td><td class="r b"><?= e($n($cashbon)) ?></td></tr>
      <tr><td>Setoran Uang Tunai</td><td></td><td class="r"><?= e($n($L['setoran'][2]['jumlah'] - $totBiaya)) ?></td></tr>
      <tr class="sec"><td>Jumlah Setoran ke YAB</td><td></td><td class="r b"><?= e($n($keYab)) ?></td></tr>
    </tbody>
  </table>
  <table style="table-layout:fixed">
    <colgroup>
      <col style="width:26px">
      <col style="width:17%">
      <col style="width:18%">
      <col style="width:12%">
      <col style="width:18%">
      <col style="width:12%">
      <col style="width:8%">
      <col style="width:12%">
    </colgroup>
    <tbody>
      <tr class="sec"><td style="width:26px">VI.</td><td>Saldo Akhir Kas</td>
        <td class="c">Bon blm disetor (Rp)</td><td class="r" style="width:110px"><?= e($n($L['saldo_akhir']['bon'])) ?></td>
        <td class="c">Uang Tunai (Rp)</td><td class="r" style="width:110px"><?= e($n($L['saldo_akhir']['tunai'])) ?></td>
        <td class="c" style="width:70px">Total</td><td class="r" style="width:110px">-</td></tr>
    </tbody>
  </table>

  <div class="mt-3" style="margin-top:12px">
    <b>Keterangan :</b>
    <?php foreach ($L['keterangan'] as $k): ?><div style="margin-left:20px;font-size:8px">- <?= e($k) ?></div><?php endforeach; ?>
  </div>

  <table style="margin-top:12px;border:0;width:100%">
    <tbody>
      <tr>
        <?php $wTtd = $L['ttd'] ? (100 / count($L['ttd'])) : 33; foreach ($L['ttd'] as $t): ?>
        <td class="c" style="border:0;width:<?= $wTtd ?>%;padding:0;vertical-align:top">
          <div style="height:40px"></div>
          <div style="border-top:1px solid #333;padding-top:3px;font-size:8.5px;font-weight:700"><?= e($t['nama']) ?></div>
          <div style="font-size:7.5px"><?= e($t['jabatan']) ?></div>
        </td>
        <?php endforeach; ?>
      </tr>
    </tbody>
  </table>
</div>
