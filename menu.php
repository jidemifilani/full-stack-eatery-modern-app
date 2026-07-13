<?php
require_once 'includes/functions.php';
$categories   = getCategories();
$categorySlug = $_GET['category']   ?? '';
$search       = trim($_GET['search']     ?? '');
$orderType    = $_GET['order_type']  ?? '';
$priceRange   = $_GET['price']       ?? '';
$pageTitle    = 'Menu';

// Store chosen order type in session
if ($orderType) $_SESSION['preferred_order_type'] = $orderType;
elseif (!empty($_SESSION['preferred_order_type'])) $orderType = $_SESSION['preferred_order_type'];

$activeCat = null;
foreach ($categories as $cat) {
    if ($cat['slug'] === $categorySlug) { $activeCat = $cat; break; }
}

// Price range map
$priceRanges = [
    'under1500'    => [0,    1499],
    '1500to3000'   => [1500, 3000],
    '3000to5000'   => [3000, 5000],
    'above5000'    => [5001, 999999],
];

$db     = getDB();
$sql    = "SELECT m.*, c.name AS category_name, c.slug AS category_slug
           FROM menu_items m JOIN categories c ON m.category_id = c.id
           WHERE m.is_available = 1 AND c.is_active = 1";
$params = [];
if ($activeCat) { $sql .= " AND m.category_id = ?"; $params[] = $activeCat['id']; }
if ($search)    { $sql .= " AND (m.name LIKE ? OR m.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($priceRange && isset($priceRanges[$priceRange])) {
    [$pMin, $pMax] = $priceRanges[$priceRange];
    $sql .= " AND m.price BETWEEN ? AND ?"; $params[] = $pMin; $params[] = $pMax;
}
$sql .= " ORDER BY c.display_order, m.is_featured DESC, m.name";
$stmt = $db->prepare($sql); $stmt->execute($params);
$items = $stmt->fetchAll();

$grouped = [];
foreach ($items as $item) { $grouped[$item['category_name']][] = $item; }

// Price range label helper
$priceLabels = [
    'under1500'    => 'Under ₦1,500',
    '1500to3000'   => '₦1,500 – ₦3,000',
    '3000to5000'   => '₦3,000 – ₦5,000',
    'above5000'    => 'Above ₦5,000',
];
$orderTypeLabels = ['delivery'=>'Delivery','takeaway'=>'Takeaway','dine_in'=>'Dine In'];
?>
<?php include 'includes/header.php'; ?>

<!-- HERO SEARCH -->
<div class="menu-hero">
    <div class="container">
        <p class="text-muted small mb-1 text-uppercase fw-600 ls-1">What would you like?</p>
        <h1 class="menu-hero-title">Start ordering your meal</h1>
        <form method="GET" id="searchForm" class="menu-search-form">
            <?php if ($categorySlug): ?><input type="hidden" name="category"   value="<?= htmlspecialchars($categorySlug) ?>"><?php endif; ?>
            <?php if ($orderType):   ?><input type="hidden" name="order_type" value="<?= htmlspecialchars($orderType) ?>"><?php endif; ?>
            <?php if ($priceRange):  ?><input type="hidden" name="price"      value="<?= htmlspecialchars($priceRange) ?>"><?php endif; ?>
            <div class="menu-search-wrap">
                <i class="bi bi-search menu-search-icon"></i>
                <input type="text" name="search" class="menu-search-input"
                       placeholder="Search for a meal"
                       value="<?= htmlspecialchars($search) ?>"
                       autocomplete="off" id="searchInput">
                <?php if ($search): ?>
                <a href="menu.php" class="menu-search-clear" title="Clear"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Active filter pills -->
        <?php $hasFilters = $search || $categorySlug || $orderType || $priceRange; ?>
        <?php if ($hasFilters): ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <?php if ($search): ?>
            <span class="filter-active-pill"><?= htmlspecialchars($search) ?><a href="<?= removeParam('search') ?>"><i class="bi bi-x"></i></a></span>
            <?php endif; ?>
            <?php if ($activeCat): ?>
            <span class="filter-active-pill"><i class="bi <?= $activeCat['icon'] ?> me-1"></i><?= htmlspecialchars($activeCat['name']) ?><a href="<?= removeParam('category') ?>"><i class="bi bi-x"></i></a></span>
            <?php endif; ?>
            <?php if ($orderType): ?>
            <span class="filter-active-pill"><i class="bi bi-bag me-1"></i><?= $orderTypeLabels[$orderType] ?? $orderType ?><a href="<?= removeParam('order_type') ?>"><i class="bi bi-x"></i></a></span>
            <?php endif; ?>
            <?php if ($priceRange): ?>
            <span class="filter-active-pill"><i class="bi bi-tag me-1"></i><?= $priceLabels[$priceRange] ?? $priceRange ?><a href="<?= removeParam('price') ?>"><i class="bi bi-x"></i></a></span>
            <?php endif; ?>
            <a href="menu.php" class="filter-active-pill filter-clear-all">Clear all</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
function removeParam(string $key): string {
    $params = $_GET;
    unset($params[$key]);
    return 'menu.php' . ($params ? '?' . http_build_query($params) : '');
}

function buildUrl(array $extra): string {
    $params = array_merge($_GET, $extra);
    return 'menu.php?' . http_build_query(array_filter($params));
}
?>

<!-- MAIN LAYOUT -->
<div class="container menu-layout py-4">
    <div class="row g-4">

        <!-- ── FILTER SIDEBAR ── -->
        <div class="col-lg-3">

            <!-- Mobile toggle -->
            <button class="btn filter-toggle-btn w-100 d-lg-none mb-3" id="filterToggle">
                <i class="bi bi-sliders me-2"></i>Filters
                <?php if ($orderType || $priceRange || $categorySlug): ?>
                <span class="filter-badge"><?= ($orderType?1:0)+($priceRange?1:0)+($categorySlug?1:0) ?></span>
                <?php endif; ?>
            </button>

            <div class="filter-sidebar" id="filterSidebar">
                <div class="filter-sidebar-header d-none d-lg-flex">
                    <i class="bi bi-sliders me-2"></i>Filters
                    <?php if ($orderType || $priceRange || $categorySlug): ?>
                    <a href="menu.php<?= $search?'?search='.urlencode($search):'' ?>" class="ms-auto small text-muted text-decoration-none">Reset</a>
                    <?php endif; ?>
                </div>

                <!-- ORDER TYPE -->
                <div class="filter-group" id="grpOrderType">
                    <button class="filter-group-toggle" data-target="bodyOrderType">
                        Order Type <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="filter-group-body" id="bodyOrderType">
                        <?php foreach ([''=>'Any','delivery'=>'Delivery','takeaway'=>'Takeaway','dine_in'=>'Dine In'] as $val=>$lbl): ?>
                        <a href="<?= buildUrl(['order_type'=>$val]) ?>"
                           class="filter-option <?= $orderType===$val?'active':'' ?>">
                            <span class="filter-radio"></span>
                            <?= $lbl ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- CATEGORIES -->
                <div class="filter-group" id="grpCategories">
                    <button class="filter-group-toggle" data-target="bodyCategories">
                        Categories / Menu <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="filter-group-body" id="bodyCategories">
                        <a href="<?= buildUrl(['category'=>'']) ?>"
                           class="filter-option <?= !$categorySlug?'active':'' ?>">
                            <span class="filter-radio"></span>
                            <i class="bi bi-grid-fill me-1 opacity-50"></i>All Items
                        </a>
                        <?php foreach ($categories as $cat): ?>
                        <a href="<?= buildUrl(['category'=>$cat['slug']]) ?>"
                           class="filter-option <?= $cat['slug']===$categorySlug?'active':'' ?>">
                            <span class="filter-radio"></span>
                            <i class="bi <?= $cat['icon'] ?> me-1 opacity-50"></i>
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- PRICE -->
                <div class="filter-group" id="grpPrice">
                    <button class="filter-group-toggle" data-target="bodyPrice">
                        Price <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="filter-group-body" id="bodyPrice">
                        <a href="<?= buildUrl(['price'=>'']) ?>"
                           class="filter-option <?= !$priceRange?'active':'' ?>">
                            <span class="filter-radio"></span>Any Price
                        </a>
                        <?php foreach ($priceLabels as $key=>$lbl): ?>
                        <a href="<?= buildUrl(['price'=>$key]) ?>"
                           class="filter-option <?= $priceRange===$key?'active':'' ?>">
                            <span class="filter-radio"></span><?= $lbl ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── MENU ITEMS ── -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="text-muted small">
                    <?php if ($hasFilters): ?>
                    <strong><?= count($items) ?></strong> result<?= count($items)!==1?'s':'' ?> found
                    <?php else: ?>
                    <strong><?= count($items) ?></strong> items available
                    <?php endif; ?>
                </div>
                <!-- Sort (cosmetic pills for now — items already ordered by featured then name) -->
                <div class="d-flex gap-2">
                    <span class="sort-pill active">Popular first</span>
                </div>
            </div>

            <?php if (empty($items)): ?>
            <div class="empty-state">
                <i class="bi bi-search text-muted"></i>
                <h4>No items found</h4>
                <p class="text-muted">Try adjusting your filters or search.</p>
                <a href="menu.php" class="btn btn-primary">View All Items</a>
            </div>
            <?php else: ?>

            <?php foreach ($grouped as $catName => $catItems): ?>
            <div class="mb-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <h4 class="fw-800 mb-0"><?= htmlspecialchars($catName) ?></h4>
                    <div style="flex:1;height:1px;background:#e5e7eb;"></div>
                    <span class="badge" style="background:var(--primary);padding:.35rem .75rem;"><?= count($catItems) ?></span>
                </div>
                <div class="row g-3">
                    <?php foreach ($catItems as $item): ?>
                    <div class="col-6 col-md-4">
                        <div class="menu-card">
                            <div class="menu-card-img">
                                <img src="<?= menuItemImage($item['image']) ?>"
                                     alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                                <?php if ($item['is_featured']): ?>
                                <div class="menu-badge"><i class="bi bi-star-fill me-1"></i>Popular</div>
                                <?php endif; ?>
                                <div style="position:absolute;bottom:8px;right:8px;background:rgba(0,0,0,.55);color:#fff;font-size:.68rem;padding:.2rem .55rem;border-radius:50px;">
                                    <i class="bi bi-clock me-1"></i><?= $item['prep_time'] ?>m
                                </div>
                            </div>
                            <div class="menu-card-body">
                                <div class="menu-card-title"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="menu-card-desc"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 72)) ?><?= strlen($item['description'] ?? '') > 72 ? '…' : '' ?></div>
                                <div class="menu-card-footer">
                                    <div class="menu-price"><?= price($item['price']) ?></div>
                                    <button class="btn-add btn-add-to-cart"
                                            data-id="<?= $item['id'] ?>"
                                            data-name="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>"
                                            data-price="<?= $item['price'] ?>"
                                            title="Add to cart">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FILTER SIDEBAR STYLES -->
<style>
/* ── Hero search ── */
.menu-hero {
    background: #fff8f3;
    padding: 2.5rem 0 2rem;
    border-bottom: 1px solid #f0e8e0;
}
.menu-hero-title {
    font-size: clamp(1.6rem, 4vw, 2.4rem);
    font-weight: 800;
    color: #1a1a2e;
    margin-bottom: 1.25rem;
}
.menu-search-form { max-width: 560px; }
.menu-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1.5px solid #e5e0d8;
    border-radius: 50px;
    padding: .65rem 1.1rem;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
    transition: border-color .2s, box-shadow .2s;
}
.menu-search-wrap:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(230,57,70,.1);
}
.menu-search-icon  { color: #aaa; font-size: 1rem; margin-right: .6rem; flex-shrink: 0; }
.menu-search-input {
    border: none; outline: none; flex: 1;
    font-size: .95rem; background: transparent; color: #1a1a2e;
}
.menu-search-input::placeholder { color: #bbb; }
.menu-search-clear { color: #aaa; text-decoration: none; padding-left: .5rem; }
.menu-search-clear:hover { color: var(--primary); }

/* ── Active filter pills ── */
.filter-active-pill {
    display: inline-flex; align-items: center; gap: .4rem;
    background: #fff; border: 1.5px solid var(--primary);
    color: var(--primary); border-radius: 50px;
    padding: .25rem .75rem; font-size: .78rem; font-weight: 600;
    text-decoration: none; transition: all .18s;
}
.filter-active-pill a { color: inherit; margin-left: .2rem; text-decoration: none; }
.filter-active-pill a:hover { color: #c0392b; }
.filter-clear-all { background: var(--primary); color: #fff !important; border-color: var(--primary); }
.filter-clear-all:hover { background: #c0392b; }

/* ── Filter sidebar ── */
.filter-sidebar {
    background: #fff8f3;
    border: 1.5px solid #f0e8e0;
    border-radius: 20px;
    overflow: hidden;
    position: sticky; top: 80px;
}
.filter-sidebar-header {
    display: flex; align-items: center;
    padding: 1rem 1.25rem;
    font-weight: 800; font-size: 1rem;
    border-bottom: 1px solid #f0e8e0;
    color: #1a1a2e;
}
.filter-group { border-bottom: 1px solid #f0e8e0; }
.filter-group:last-child { border-bottom: none; }
.filter-group-toggle {
    width: 100%; background: none; border: none;
    display: flex; align-items: center; justify-content: space-between;
    padding: .9rem 1.25rem;
    font-weight: 700; font-size: .9rem; color: #1a1a2e;
    cursor: pointer; transition: background .15s;
}
.filter-group-toggle:hover { background: rgba(230,57,70,.04); }
.filter-group-toggle .bi-chevron-down {
    color: var(--primary); font-size: .8rem;
    transition: transform .25s;
}
.filter-group-toggle.collapsed .bi-chevron-down { transform: rotate(-90deg); }
.filter-group-body { padding: .25rem .25rem .75rem; }
.filter-group-body.hidden { display: none; }
.filter-option {
    display: flex; align-items: center; gap: .65rem;
    padding: .5rem 1rem; border-radius: 10px;
    font-size: .875rem; color: #555;
    text-decoration: none; transition: all .15s;
    cursor: pointer;
}
.filter-option:hover { background: rgba(230,57,70,.06); color: var(--primary); }
.filter-option.active { color: var(--primary); font-weight: 700; }
.filter-radio {
    width: 16px; height: 16px; border-radius: 50%;
    border: 2px solid #ddd; flex-shrink: 0;
    transition: all .15s;
}
.filter-option.active .filter-radio {
    border-color: var(--primary); background: var(--primary);
    box-shadow: inset 0 0 0 3px #fff;
}

/* ── Mobile filter toggle ── */
.filter-toggle-btn {
    background: #fff8f3; border: 1.5px solid #f0e8e0;
    border-radius: 50px; font-weight: 700; padding: .65rem 1.25rem;
    display: flex; align-items: center; justify-content: center;
    color: #1a1a2e; position: relative;
}
.filter-badge {
    position: absolute; top: -4px; right: 12px;
    width: 18px; height: 18px; background: var(--primary); color: #fff;
    border-radius: 50%; font-size: .65rem; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
}
@media (max-width: 991px) {
    .filter-sidebar { display: none; position: relative; top: 0; }
    .filter-sidebar.open { display: block; }
}

/* ── Sort pill ── */
.sort-pill {
    display: inline-flex; align-items: center;
    padding: .35rem .85rem; border-radius: 50px;
    font-size: .78rem; font-weight: 600;
    background: #f3f4f6; color: #555;
    cursor: default;
}
.sort-pill.active { background: var(--primary); color: #fff; }
</style>

<script>
// ── Accordion filter groups ──
document.querySelectorAll('.filter-group-toggle').forEach(btn => {
    const targetId = btn.dataset.target;
    const body = document.getElementById(targetId);
    btn.addEventListener('click', () => {
        const isOpen = !body.classList.contains('hidden');
        body.classList.toggle('hidden', isOpen);
        btn.classList.toggle('collapsed', isOpen);
    });
});

// ── Mobile sidebar toggle ──
const filterToggle = document.getElementById('filterToggle');
const filterSidebar = document.getElementById('filterSidebar');
if (filterToggle) {
    filterToggle.addEventListener('click', () => {
        filterSidebar.classList.toggle('open');
    });
}

// ── Live search (debounced) ──
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    let debounceTimer;
    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            document.getElementById('searchForm').submit();
        }, 500);
    });
}
</script>

<?php include 'includes/footer.php'; ?>
