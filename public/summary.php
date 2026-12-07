<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

$seasons = get_all_seasons();
$activeSeason = get_active_season();
$selectedSeasonId = isset($_GET['season_id']) ? (int)$_GET['season_id'] : ($activeSeason['id'] ?? 0);

if (!$selectedSeasonId) {
    echo 'シーズンが登録されていません。先にシーズンを作成してください。';
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="common.css">
<title>商品別受注集計 - シーズン受注台帳</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif; background: #f5f5f5; color: #222; }
  .page { max-width: 1200px; margin: 0 auto; padding: 24px 16px; }
  .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
  .topbar h1 { font-size: 18px; font-weight: 600; }
  .filters { display: flex; gap: 8px; align-items: center; }
  .filters select { height: 36px; border-radius: 8px; border: 1px solid #ccc; padding: 0 10px; font-size: 13px; background: #fff; }
  .btn-excel { height: 36px; padding: 0 16px; border-radius: 8px; border: 1px solid #2b6cb0; background: #eef5fc; color: #2b6cb0; font-size: 13px; font-weight: 600; cursor: pointer; }
  .alert-banner { display: none; align-items: center; gap: 8px; background: #fdecea; color: #c0392b; border-radius: 8px; padding: 10px 16px; font-size: 13px; margin-bottom: 16px; }
  .alert-banner.show { display: flex; }

  /* ジャンルグループ */
  .genre-group { background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 10px; }
  .genre-header { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #eee; user-select: none; }
  .genre-header:hover { background: #fafafa; }
  .genre-header-left { display: flex; align-items: center; gap: 10px; }
  .genre-name { font-size: 14px; font-weight: 600; color: #222; }
  .genre-badge { font-size: 11px; color: #888; background: #f0f0f0; padding: 2px 8px; border-radius: 999px; }
  .genre-badge.has-needed { background: #fdecea; color: #c0392b; font-weight: 600; }
  .genre-chevron { font-size: 12px; color: #888; transition: transform 0.2s; }
  .genre-chevron.open { transform: rotate(180deg); }
  .genre-body { display: none; }
  .genre-body.open { display: block; }

  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { text-align: left; font-size: 11px; font-weight: 600; color: #888; padding: 8px 14px; border-bottom: 1px solid #eee; white-space: nowrap; }
  td { padding: 10px 14px; border-bottom: 1px solid #eee; vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  tr.urgent td { background: #fdecea; }
  tr:not(.urgent):hover td { background: #fafafa; }
  .num { text-align: right; font-variant-numeric: tabular-nums; }
  .stock-num { font-weight: 700; }
  .stock-minus { color: #c0392b; }
  .stock-plus { color: #222; }
  .action-btn { font-size: 12px; padding: 5px 12px; border-radius: 999px; border: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; pointer-events: none; }
  .btn-done { background: #e6f4ea; color: #1e7e34; }
  .btn-needed { background: #c0392b; color: #fff; }
  .btn-backorder { background: #fff4cc; color: #8a6d00; }
  .backorder-banner { background: #fff4cc; color: #8a6d00; border: 1px solid #f0d97a; }
  .memo-chip { font-size: 11px; color: #555; background: #eef3fb; border: 1px solid #cfdcf0; padding: 1px 6px; border-radius: 4px; margin-left: 6px; }
.genre-badge.has-backorder { background: #fff4cc; color: #8a6d00; font-weight: 600; }
  .backorder-date { font-size: 11px; color: #8a6d00; margin-top: 3px; white-space: nowrap; }
  .product-cell { display: flex; flex-direction: column; gap: 3px; cursor: pointer; }
  .product-name-row { display: flex; align-items: center; gap: 10px; }
  .product-name { font-weight: 600; color: #2b6cb0; }
  .code-chip { font-size: 11px; color: #888; background: #f5f5f5; border: 1px solid #ddd; padding: 2px 8px; border-radius: 999px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; white-space: nowrap; }
  .code-chip:hover { background: #ececec; }
  .code-chip.copied { background: #e6f4ea; border-color: #b7d9bf; color: #1e7e34; }
  .loading { padding: 40px; text-align: center; color: #999; }
  .copy-toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%) translateY(10px); background: #222; color: #fff; font-size: 12px; padding: 8px 16px; border-radius: 8px; opacity: 0; transition: all 0.2s; pointer-events: none; z-index: 100; }
  .copy-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
  .expand-products-btn { font-size: 12px; color: #888; border: 1px solid #ddd; background: #fff; border-radius: 8px; padding: 5px 12px; cursor: pointer; }

  .sp-expand-btn { display: none; }
  @media (max-width: 600px) {
    .page { padding: 12px 8px; }
    .topbar { flex-direction: column; align-items: flex-start; gap: 8px; }
    .topbar h1 { font-size: 16px; }
    .filters { flex-wrap: wrap; gap: 6px; width: 100%; }
    .filters select { font-size: 12px; height: 32px; flex: 1; }
    .btn-excel { font-size: 12px; height: 32px; padding: 0 10px; }
    .expand-all-btn { font-size: 12px; height: 32px; padding: 0 10px; }
    #filter-select { display: none; }
    .sp-expand-btn { display: block; font-size: 12px; height: 32px; padding: 0 10px; border: 1px solid #ccc; background: #fff; border-radius: 8px; cursor: pointer; }
    .sp-expand-btn-wrapper { display: block; margin-bottom: 10px; }
    .genre-header { padding: 10px 12px; }
    .genre-name { font-size: 13px; }
    th { font-size: 11px; padding: 6px 8px; }
    td { padding: 8px 8px; font-size: 13px; }
    .product-name { font-size: 13px; }
    .code-chip { display: none; }
    .unit-qty-label { display: none; }
    .action-btn { font-size: 12px; padding: 5px 10px; }
    .stock-num { font-size: 14px; }
    .col-order-qty { display: none; }
    .col-po-qty { display: none; }
    .col-order-qty-th { display: none; }
    .col-po-qty-th { display: none; }
    .btn-excel { display: none; }
    .bulk-order-btn { display: none; }
    .home-link { display: none; }
  }
</style>
</head>
<body>
<div class="home-link" style="padding:8px 16px;background:#fff;border-bottom:1px solid #eee;"><a href="index.php" style="font-size:12px;color:#888;text-decoration:none;">&laquo; ホーム</a></div>
<div class="page">
  <div class="topbar">
    <h1>商品別 受注集計</h1>
    <div class="filters">
      <select id="season-select">
        <?php foreach ($seasons as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= $s['id'] == $selectedSeasonId ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select id="filter-select">
        <option value="all">すべて表示</option>
        <option value="needed">未発注のみ</option>
      </select>
      <button class="btn-excel" id="expand-all-btn" onclick="toggleAllGenres()" style="background:#fff;color:#222;border-color:#ccc;">すべて展開</button>
      <button class="btn-excel bulk-order-btn" onclick="window.location.href='bulk_order.php?season_id='+seasonSelect.value" style="background:#fff;color:#222;border-color:#ccc;">一括発注</button>
      <button class="btn-excel" id="excel-btn">Excel出力</button>
    </div>
  </div>

  <div class="alert-banner backorder-banner" id="backorder-banner">
    <span id="backorder-text"></span>
  </div>
  <div class="alert-banner" id="alert-banner">
    <span id="alert-text"></span>
  </div>

  <div class="sp-expand-btn-wrapper" style="display:none;">
    <button class="sp-expand-btn" onclick="toggleAllGenres()" id="sp-expand-btn">すべて展開</button>
  </div>
  <div id="summary-container">
    <div class="loading">読み込み中...</div>
  </div>
</div>

<div class="copy-toast" id="copy-toast">コードをコピーしました</div>

<script>
const seasonSelect = document.getElementById('season-select');
const filterSelect = document.getElementById('filter-select');
const container = document.getElementById('summary-container');
const alertBanner = document.getElementById('alert-banner');
const alertText = document.getElementById('alert-text');
let allExpanded = false;

async function loadSummary() {
  const seasonId = seasonSelect.value;
  container.innerHTML = '<div class="loading">読み込み中...</div>';

  try {
    const res = await fetch(`../api/get_summary.php?season_id=${seasonId}`);
    const result = await res.json();
    if (!result.ok) {
      container.innerHTML = '<div class="loading">読み込みに失敗しました</div>';
      return;
    }
    renderGroups(result.data);
  } catch (e) {
    container.innerHTML = '<div class="loading">通信エラーが発生しました</div>';
  }
}

function renderGroups(data) {
  const filter = filterSelect.value;
  const filtered = filter === 'needed' ? data.filter(d => d.status === 'needed') : data;

  const backorderCount = data.filter(d => d.expected_date).length;
  const backorderBanner = document.getElementById('backorder-banner');
  if (backorderCount > 0) {
    backorderBanner.classList.add('show');
    document.getElementById('backorder-text').textContent = `${backorderCount}件 品切れ中の商品があります。`;
  } else {
    backorderBanner.classList.remove('show');
  }

  const neededCount = data.filter(d => d.status === 'needed').length;
  if (neededCount > 0) {
    alertBanner.classList.add('show');
    alertText.textContent = `${neededCount}件 在庫不足で未発注の商品があります。`;
  } else {
    alertBanner.classList.remove('show');
  }

  if (filtered.length === 0) {
    container.innerHTML = '<div class="loading">対象データがありません</div>';
    return;
  }

  // ジャンルごとにグループ化
  const groups = {};
  filtered.forEach(row => {
    if (!groups[row.genre_name]) groups[row.genre_name] = [];
    groups[row.genre_name].push(row);
  });

  container.innerHTML = Object.entries(groups).map(([genreName, rows]) => {
    const hasNeeded = rows.some(r => r.status === 'needed');
    const neededInGenre = rows.filter(r => r.status === 'needed').length;
    const badgeClass = hasNeeded ? 'genre-badge has-needed' : 'genre-badge';
    const badgeText = hasNeeded ? `未発注 ${neededInGenre}件` : '';
    const backorderInGenre = rows.filter(r => r.expected_date).length;
    const backorderBadge = backorderInGenre > 0 ? `<span class="genre-badge has-backorder">品切れ ${backorderInGenre}件</span>` : '';

    const tableRows = rows.map(row => {
      const isUrgent = row.status === 'needed';
      const stockClass = row.stock < 0 ? 'stock-minus' : 'stock-plus';
      let statusBtn;
      if (isUrgent) {
        statusBtn = `<button class="action-btn btn-needed">未発注</button>` + (row.expected_date ? `<div class="backorder-date">${formatMD(row.expected_date)}出荷予定</div>` : '');
      } else if (row.status === 'backorder') {
        statusBtn = `<button class="action-btn btn-backorder">品切れ中</button>` + (row.expected_date ? `<div class="backorder-date">${formatMD(row.expected_date)}出荷予定</div>` : '');
      } else {
        statusBtn = `<button class="action-btn btn-done">発注済</button>`;
      }

      return `
        <tr class="${isUrgent ? 'urgent' : ''}">
          <td>
            <div class="product-cell" onclick="goDetail(${row.product_id})">
              <div class="product-name-row">
                <span class="product-name">${escapeHtml(row.product_name)}</span>
${row.memo ? `<span class="memo-chip">${escapeHtml(row.memo.length > 4 ? row.memo.slice(0, 4) + '…' : row.memo)}</span>` : ''}
                <span class="code-chip" onclick="copyCode(event, '${row.product_code}', this)">
                  ${escapeHtml(row.product_code)}
                </span>
                ${row.unit_quantity ? `<span class="unit-qty-label" style="font-size:11px;color:#2b6cb0;">入数：${escapeHtml(row.unit_quantity)}</span>` : ''}
              </div>
            </div>
          </td>
          <td class="num col-order-qty">${row.order_qty_sum}</td>
          <td class="num col-po-qty">${row.po_qty_sum}</td>
          <td class="num stock-num ${stockClass}">${row.stock}</td>
          <td>${statusBtn}</td>
        </tr>`;
    }).join('');

    return `
      <div class="genre-group">
        <div class="genre-header" onclick="toggleGenre(this)">
          <div class="genre-header-left">
            <span class="genre-name">${escapeHtml(genreName)}</span>
            ${badgeText ? `<span class="${badgeClass}">${badgeText}</span>` : ''}
            ${backorderBadge}
          </div>
          <span class="genre-chevron">▼</span>
        </div>
        <div class="genre-body">
          <table>
            <thead>
              <tr>
                <th>商品名</th>
                <th class="num col-order-qty-th" style="width:90px;">受注数</th>
                <th class="num col-po-qty-th" style="width:90px;">発注数</th>
                <th class="num" style="width:80px;">在庫</th>
                <th style="width:100px;">状態</th>
              </tr>
            </thead>
            <tbody>${tableRows}</tbody>
          </table>
        </div>
      </div>`;
  }).join('');
}

function toggleGenre(header) {
  const chevron = header.querySelector('.genre-chevron');
  const body = header.nextElementSibling;
  body.classList.toggle('open');
  chevron.classList.toggle('open');
}

function toggleAllGenres() {
  allExpanded = !allExpanded;
  document.querySelectorAll('.genre-body').forEach(b => b.classList.toggle('open', allExpanded));
  document.querySelectorAll('.genre-chevron').forEach(c => c.classList.toggle('open', allExpanded));
  document.getElementById('expand-all-btn').textContent = allExpanded ? 'すべて折りたたむ' : 'すべて展開';
  const spBtn = document.getElementById('sp-expand-btn');
  if (spBtn) spBtn.textContent = allExpanded ? 'すべて折りたたむ' : 'すべて展開';
}

function formatMD(dateStr) {
  const p = dateStr.split('-');
  return parseInt(p[1], 10) + '/' + parseInt(p[2], 10);
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function copyCode(event, code, el) {
  event.stopPropagation();
  navigator.clipboard.writeText(code).catch(() => {});
  el.classList.add('copied');
  const toast = document.getElementById('copy-toast');
  toast.classList.add('show');
  setTimeout(() => el.classList.remove('copied'), 1000);
  setTimeout(() => toast.classList.remove('show'), 1400);
}

function goDetail(productId) {
  window.location.href = `product_detail.php?product_id=${productId}&season_id=${seasonSelect.value}`;
}

seasonSelect.addEventListener('change', () => {
  const url = new URL(window.location);
  url.searchParams.set('season_id', seasonSelect.value);
  window.history.replaceState({}, '', url);
  loadSummary();
});
filterSelect.addEventListener('change', loadSummary);

document.getElementById('excel-btn').addEventListener('click', () => {
  window.location.href = `../api/export_excel.php?season_id=${seasonSelect.value}`;
});

loadSummary();
</script>
</body>
</html>
