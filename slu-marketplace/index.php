<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/models/Listing.php';
require_once __DIR__ . '/models/User.php';

$filters = [
    'q'         => trim($_GET['q'] ?? ''),
    'category'  => $_GET['category'] ?? '',
    'department'=> $_GET['department'] ?? '',
    'condition' => $_GET['condition'] ?? '',
    'sort'      => $_GET['sort'] ?? 'newest',
];
if ($filters['category'] && !in_array($filters['category'], Listing::CATEGORIES, true)) $filters['category'] = '';
if ($filters['condition'] && !in_array($filters['condition'], Listing::CONDITIONS, true)) $filters['condition'] = '';
if ($filters['department'] && !in_array($filters['department'], Listing::DEPARTMENTS, true)) $filters['department'] = '';

$items = Listing::search($filters);

$maxId = 0;
foreach ($items as $it) {
    if ((int)$it['listing_id'] > $maxId) {
        $maxId = (int)$it['listing_id'];
    }
}
if ($maxId === 0) {
    $maxId = (int)db()->query('SELECT COALESCE(MAX(listing_id), 0) FROM listings')->fetchColumn();
}

$hasActiveFilters = ($filters['q'] !== '' || $filters['category'] !== '' || $filters['department'] !== '' || $filters['condition'] !== '');

$page_title = 'Marketplace';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h3 class="mb-0">Marketplace</h3>
  <?php if (is_logged_in() && !is_admin()): ?>
    <a href="<?= url('listings/create.php') ?>" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Sell an Item
    </a>
  <?php endif; ?>
</div>

<form class="card card-body mb-4" method="get">
  <div class="row g-2">
    <div class="col-md-4">
      <input type="search" name="q" class="form-control" placeholder="Search title, keyword, or course code…"
             value="<?= e($filters['q']) ?>">
    </div>
    <div class="col-md-2">
      <select name="category" class="form-select">
        <option value="">All categories</option>
        <?php foreach (Listing::CATEGORIES as $c): ?>
          <option value="<?= e($c) ?>" <?= $filters['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="department" class="form-select">
        <option value="">All departments</option>
        <?php foreach (Listing::DEPARTMENTS as $d): ?>
          <option value="<?= e($d) ?>" <?= $filters['department'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="condition" class="form-select">
        <option value="">Any condition</option>
        <?php foreach (Listing::CONDITIONS as $c): ?>
          <option value="<?= e($c) ?>" <?= $filters['condition'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="sort" class="form-select">
        <option value="newest" <?= $filters['sort']==='newest'?'selected':'' ?>>Newest</option>
        <option value="oldest" <?= $filters['sort']==='oldest'?'selected':'' ?>>Oldest</option>
        <option value="price_asc" <?= $filters['sort']==='price_asc'?'selected':'' ?>>Price: Low → High</option>
        <option value="price_desc" <?= $filters['sort']==='price_desc'?'selected':'' ?>>Price: High → Low</option>
      </select>
    </div>
    <div class="col-12">
      <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Apply Filters</button>
      <a href="<?= url('index.php') ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
  </div>
</form>

<p class="text-muted" id="listingCount" data-count="<?= count($items) ?>"><?= count($items) ?> listing(s) found</p>
<div class="text-center text-muted py-5 <?= $items ? 'd-none' : '' ?>" id="emptyListings">
  <i class="bi bi-search fs-1 d-block mb-2"></i>
  No listings found. Try different keywords or filters.
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3"
     id="listingsGrid"
     data-max-listing-id="<?= $maxId ?>"
     data-filtered="<?= $hasActiveFilters ? '1' : '0' ?>">
  <?php foreach ($items as $item): ?>
    <div class="col" data-listing-id="<?= (int)$item['listing_id'] ?>">
      <div class="card h-100 listing-card">
        <a href="<?= url('listings/view.php?id=' . (int)$item['listing_id']) ?>" class="text-decoration-none text-dark">
          <?php if ($item['image_path']): ?>
            <img src="<?= url(e($item['image_path'])) ?>" class="card-img-top listing-img" alt="">
          <?php else: ?>
            <div class="card-img-top listing-img bg-light d-flex align-items-center justify-content-center">
              <i class="bi bi-book fs-1 text-secondary"></i>
            </div>
          <?php endif; ?>
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <h6 class="card-title mb-1"><?= e($item['title']) ?></h6>
              <span class="badge bg-<?= $item['status']==='available'?'success':($item['status']==='reserved'?'warning text-dark':($item['status']==='sold'?'secondary':'danger')) ?>"
                    data-status-badge="1">
                <?= ucfirst($item['status']) ?>
              </span>
            </div>
            <div class="text-primary fw-bold mb-1"><?= money($item['price']) ?></div>
            <div class="small text-muted">
              <?= e($item['category']) ?> · <?= e($item['condition']) ?>
              <?php if ($item['course_code']): ?><br><i class="bi bi-journal-code"></i> <?= e($item['course_code']) ?><?php endif; ?>
              <?php if ($item['department']): ?><br><i class="bi bi-building"></i> <?= e($item['department']) ?><?php endif; ?>
            </div>
            <div class="small mt-2 text-muted">
              <i class="bi bi-person"></i> <?= e($item['seller_name']) ?>
            </div>
          </div>
        </a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
(() => {
  const API = '<?= url('api.php') ?>';
  const BASE = '<?= app_base() ?>';
  const grid = document.getElementById('listingsGrid');
  const countEl = document.getElementById('listingCount');
  const emptyEl = document.getElementById('emptyListings');
  if (!grid) return;

  let maxId = Number(grid.dataset.maxListingId || 0);
  const isFiltered = grid.dataset.filtered === '1';
  let polling = false;

  function badgeClass(status) {
    if (status === 'available') return 'bg-success';
    if (status === 'reserved') return 'bg-warning text-dark';
    if (status === 'sold') return 'bg-secondary';
    return 'bg-danger';
  }

  function formatLabel(status) {
    const s = String(status || '');
    return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
  }

  function formatPeso(val) {
    const num = Number(val || 0);
    return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function updateCount(delta) {
    if (!countEl || delta === 0) return;
    const next = Math.max(0, Number(countEl.dataset.count || 0) + delta);
    countEl.dataset.count = String(next);
    countEl.textContent = `${next} listing(s) found`;
    if (emptyEl) emptyEl.classList.toggle('d-none', next > 0);
  }

  function buildCardContent(link, item) {
    const id = Number(item.listing_id);
    link.replaceChildren();
    link.href = `${BASE}listings/view.php?id=${id}`;

    if (item.image_path) {
      const img = document.createElement('img');
      img.className = 'card-img-top listing-img';
      img.alt = '';
      img.src = BASE + String(item.image_path).replace(/^\/+/, '');
      link.appendChild(img);
    } else {
      const ph = document.createElement('div');
      ph.className = 'card-img-top listing-img bg-light d-flex align-items-center justify-content-center';
      const icon = document.createElement('i');
      icon.className = 'bi bi-book fs-1 text-secondary';
      ph.appendChild(icon);
      link.appendChild(ph);
    }

    const body = document.createElement('div');
    body.className = 'card-body';

    const topRow = document.createElement('div');
    topRow.className = 'd-flex justify-content-between align-items-start gap-2';

    const title = document.createElement('h6');
    title.className = 'card-title mb-1';
    title.textContent = String(item.title || '');

    const badge = document.createElement('span');
    badge.className = `badge ${badgeClass(item.status)}`;
    badge.dataset.statusBadge = '1';
    badge.textContent = formatLabel(item.status);

    topRow.appendChild(title);
    topRow.appendChild(badge);

    const price = document.createElement('div');
    price.className = 'text-primary fw-bold mb-1';
    price.textContent = formatPeso(item.price);

    const meta = document.createElement('div');
    meta.className = 'small text-muted';
    meta.textContent = `${item.category || ''} · ${item.condition || ''}`;

    if (item.course_code) {
      meta.appendChild(document.createElement('br'));
      const cIcon = document.createElement('i');
      cIcon.className = 'bi bi-journal-code';
      meta.appendChild(cIcon);
      meta.appendChild(document.createTextNode(' ' + String(item.course_code)));
    }
    if (item.department) {
      meta.appendChild(document.createElement('br'));
      const dIcon = document.createElement('i');
      dIcon.className = 'bi bi-building';
      meta.appendChild(dIcon);
      meta.appendChild(document.createTextNode(' ' + String(item.department)));
    }

    const seller = document.createElement('div');
    seller.className = 'small mt-2 text-muted';
    const sIcon = document.createElement('i');
    sIcon.className = 'bi bi-person';
    seller.appendChild(sIcon);
    seller.appendChild(document.createTextNode(' ' + String(item.seller_name || '')));

    body.appendChild(topRow);
    body.appendChild(price);
    body.appendChild(meta);
    body.appendChild(seller);
    link.appendChild(body);
  }

  function createCardCol(item) {
    const id = Number(item.listing_id);
    if (grid.querySelector(`[data-listing-id="${id}"]`)) return null;

    const col = document.createElement('div');
    col.className = 'col';
    col.dataset.listingId = String(id);

    const card = document.createElement('div');
    card.className = 'card h-100 listing-card';

    const link = document.createElement('a');
    link.className = 'text-decoration-none text-dark';
    buildCardContent(link, item);

    card.appendChild(link);
    col.appendChild(card);

    return col;
  }

  function removeListingCard(id) {
    const col = grid.querySelector(`[data-listing-id="${Number(id)}"]`);
    if (!col) return;
    col.remove();
    updateCount(-1);
  }

  function applySnapshots(snapshots) {
    for (const item of snapshots) {
      const id = Number(item.listing_id);
      const s = String(item.status || '');
      if (s === 'removed') {
        removeListingCard(id);
        continue;
      }
      const col = grid.querySelector(`[data-listing-id="${id}"]`);
      if (col) {
        const link = col.querySelector('a.text-decoration-none');
        if (link) {
          buildCardContent(link, item);
        }
      }
    }
  }

  function applyStatuses(statuses) {
    for (const st of statuses) {
      const id = Number(st.listing_id);
      const s = String(st.status || '');
      if (s === 'removed') {
        removeListingCard(id);
        continue;
      }
      const col = grid.querySelector(`[data-listing-id="${id}"]`);
      if (!col) continue;
      const badge = col.querySelector('[data-status-badge="1"]');
      if (!badge) continue;
      badge.className = `badge ${badgeClass(s)}`;
      badge.textContent = formatLabel(s);
    }
  }

  function getVisibleIds() {
    return Array.from(grid.querySelectorAll('[data-listing-id]'))
      .map((el) => Number(el.dataset.listingId))
      .filter((n) => n > 0);
  }

  async function pollListings() {
    if (polling || document.hidden) return;
    polling = true;
    try {
      const params = { action: 'listings_poll', after_id: String(maxId) };
      const visibleIds = getVisibleIds();
      if (visibleIds.length > 0) {
        params.visible_ids = visibleIds.join(',');
      }
      const qs = new URLSearchParams(params);
      const res = await fetch(`${API}?${qs.toString()}`, { credentials: 'same-origin' });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok) return;

      if (Array.isArray(data.listings) && data.listings.length > 0) {
        let added = 0;
        for (const item of data.listings) {
          const itemId = Number(item.listing_id);
          if (itemId > maxId) maxId = itemId;
          if (!isFiltered && String(item.status || '') !== 'removed') {
            const col = createCardCol(item);
            if (col) {
              grid.prepend(col);
              added++;
            }
          }
        }
        if (added > 0) updateCount(added);
      }

      if (Array.isArray(data.snapshots) && data.snapshots.length > 0) {
        applySnapshots(data.snapshots);
      } else if (Array.isArray(data.statuses) && data.statuses.length > 0) {
        applyStatuses(data.statuses);
      }

      if (Array.isArray(data.deleted_ids) && data.deleted_ids.length > 0) {
        for (const delId of data.deleted_ids) {
          removeListingCard(delId);
        }
      }
    } catch (_) {
      // Transient shared-hosting hiccup; next tick retries
    } finally {
      polling = false;
    }
  }

  const timer = setInterval(pollListings, 6000);
  window.addEventListener('beforeunload', () => clearInterval(timer));
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>