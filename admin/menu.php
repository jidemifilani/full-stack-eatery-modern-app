<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Menu Items';

$db  = getDB();
$msg = '';

// ── Handle POST actions ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['add', 'edit'])) {
        $catId       = (int)($_POST['category_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $prepTime    = (int)($_POST['prep_time'] ?? 15);
        $available   = isset($_POST['is_available']) ? 1 : 0;
        $featured    = isset($_POST['is_featured'])  ? 1 : 0;

        if (!$name || !$catId || $price <= 0) {
            setFlash('error', 'Name, category and price are required.');
            header('Location: menu.php'); exit;
        }

        $newImg = uploadImage($_FILES['image'] ?? [], 'menu');

        if ($action === 'add') {
            $db->prepare("INSERT INTO menu_items (category_id,name,description,price,image,is_available,is_featured,prep_time) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$catId,$name,$description,$price,$newImg,$available,$featured,$prepTime]);
            setFlash('success', "\"$name\" added to menu.");
        } else {
            $id = (int)($_POST['id'] ?? 0);
            if ($newImg) {
                // delete old image
                $old = $db->prepare("SELECT image FROM menu_items WHERE id=?");
                $old->execute([$id]);
                $oldImg = $old->fetchColumn();
                if ($oldImg) @unlink(__DIR__.'/../uploads/menu/'.$oldImg);

                $db->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,image=?,is_available=?,is_featured=?,prep_time=? WHERE id=?")
                   ->execute([$catId,$name,$description,$price,$newImg,$available,$featured,$prepTime,$id]);
            } else {
                $db->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,is_available=?,is_featured=?,prep_time=? WHERE id=?")
                   ->execute([$catId,$name,$description,$price,$available,$featured,$prepTime,$id]);
            }
            setFlash('success', "\"$name\" updated.");
        }
        header('Location: menu.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $row = $db->prepare("SELECT name,image FROM menu_items WHERE id=?");
        $row->execute([$id]);
        $item = $row->fetch();
        if ($item) {
            if ($item['image']) @unlink(__DIR__.'/../uploads/menu/'.$item['image']);
            $db->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]);
            setFlash('success', "\"{$item['name']}\" deleted.");
        }
        header('Location: menu.php'); exit;
    }

    if ($action === 'toggle') {
        $id    = (int)($_POST['id'] ?? 0);
        $field = $_POST['field'] === 'is_featured' ? 'is_featured' : 'is_available';
        $db->prepare("UPDATE menu_items SET $field = 1 - $field WHERE id=?")->execute([$id]);
        header('Location: menu.php'); exit;
    }
}

// ── Fetch data ────────────────────────────────────────────────────────
$catFilter = (int)($_GET['cat'] ?? 0);
$search    = trim($_GET['q'] ?? '');

$sql = "SELECT m.*, c.name AS cat_name FROM menu_items m
        JOIN categories c ON m.category_id=c.id WHERE 1=1";
$params = [];
if ($catFilter) { $sql .= " AND m.category_id=?"; $params[] = $catFilter; }
if ($search)    { $sql .= " AND m.name LIKE ?";    $params[] = "%$search%"; }
$sql .= " ORDER BY c.display_order, m.is_featured DESC, m.name";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$categories = getAllCategories();

include '_header.php';
?>

<!-- TOOLBAR -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <form class="d-flex gap-2 flex-wrap me-auto" method="GET">
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Search items…" value="<?= htmlspecialchars($search) ?>" style="min-width:200px;">
        </div>
        <select name="cat" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $catFilter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#itemModal" onclick="openAddModal()">
        <i class="bi bi-plus-lg me-1"></i>Add Item
    </button>
</div>

<!-- TABLE -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:56px">Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Prep</th>
                    <th>Available</th>
                    <th>Featured</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($items): ?>
            <?php foreach ($items as $item): ?>
            <tr>
                <td>
                    <img src="<?= menuItemImage($item['image']) ?>" class="item-thumb" alt="">
                </td>
                <td>
                    <div class="fw-700"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($item['description'] ?? '', 0, 55, '…')) ?></div>
                </td>
                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($item['cat_name']) ?></span></td>
                <td class="fw-700">₦<?= number_format($item['price'], 2) ?></td>
                <td><?= $item['prep_time'] ?>m</td>
                <td>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <input type="hidden" name="field" value="is_available">
                        <button type="submit" class="btn btn-sm <?= $item['is_available']?'btn-success':'btn-outline-secondary' ?> btn-icon" title="Toggle availability">
                            <i class="bi bi-<?= $item['is_available']?'check-lg':'x-lg' ?>"></i>
                        </button>
                    </form>
                </td>
                <td>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <input type="hidden" name="field" value="is_featured">
                        <button type="submit" class="btn btn-sm <?= $item['is_featured']?'btn-warning':'btn-outline-secondary' ?> btn-icon" title="Toggle featured">
                            <i class="bi bi-star<?= $item['is_featured']?'-fill':'' ?>"></i>
                        </button>
                    </form>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary btn-icon" title="Edit"
                            onclick='openEditModal(<?= json_encode($item) ?>)' data-bs-toggle="modal" data-bs-target="#itemModal">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"
                                data-confirm="Delete '<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>'?" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="8"><div class="empty-state"><i class="bi bi-journal-x"></i>No menu items found</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="text-muted small mt-2"><?= count($items) ?> item(s)</div>

<!-- ADD / EDIT MODAL -->
<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data" id="itemForm">
                <?= csrfField() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="itemModalTitle">Add Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id"     id="formId"     value="">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Item Name *</label>
                                    <input type="text" name="name" id="fName" class="form-control" required placeholder="e.g. Chicken Shawarma">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Category *</label>
                                    <select name="category_id" id="fCat" class="form-select" required>
                                        <option value="">Select…</option>
                                        <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Price (₦) *</label>
                                    <input type="number" name="price" id="fPrice" class="form-control" min="0" step="0.01" required placeholder="1500">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Prep Time (min)</label>
                                    <input type="number" name="prep_time" id="fPrep" class="form-control" min="1" value="15">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" id="fDesc" class="form-control" rows="3" placeholder="Short description of this item…"></textarea>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" name="is_available" id="fAvail" checked>
                                        <label class="form-check-label fw-600" for="fAvail">Available</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" name="is_featured" id="fFeat">
                                        <label class="form-check-label fw-600" for="fFeat">Featured</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Item Image</label>
                            <div class="img-preview-box" id="imgPreviewBox" onclick="document.getElementById('fImage').click()">
                                <img id="imgPreview" src="" alt="">
                                <div class="placeholder" id="imgPlaceholder">
                                    <i class="bi bi-cloud-upload"></i>
                                    <div class="small">Click to upload</div>
                                    <div style="font-size:.72rem;margin-top:.25rem;">JPG, PNG, WEBP · Max 3MB</div>
                                </div>
                            </div>
                            <input type="file" name="image" id="fImage" accept="image/*" class="d-none"
                                   onchange="previewImage(this,'imgPreviewBox')">
                            <div id="currentImgWrap" class="mt-2 d-none">
                                <div class="text-muted small">Current: <span id="currentImgName"></span></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<JS
<script>
function openAddModal() {
    document.getElementById('itemModalTitle').textContent = 'Add Menu Item';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value     = '';
    document.getElementById('fName').value      = '';
    document.getElementById('fCat').value       = '';
    document.getElementById('fPrice').value     = '';
    document.getElementById('fPrep').value      = '15';
    document.getElementById('fDesc').value      = '';
    document.getElementById('fAvail').checked   = true;
    document.getElementById('fFeat').checked    = false;
    document.getElementById('fImage').value     = '';
    const img = document.getElementById('imgPreview');
    img.src = ''; img.style.display = 'none';
    document.getElementById('imgPlaceholder').style.display = '';
    document.getElementById('currentImgWrap').classList.add('d-none');
}

function openEditModal(item) {
    document.getElementById('itemModalTitle').textContent = 'Edit Menu Item';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value     = item.id;
    document.getElementById('fName').value      = item.name;
    document.getElementById('fCat').value       = item.category_id;
    document.getElementById('fPrice').value     = item.price;
    document.getElementById('fPrep').value      = item.prep_time;
    document.getElementById('fDesc').value      = item.description || '';
    document.getElementById('fAvail').checked   = item.is_available == 1;
    document.getElementById('fFeat').checked    = item.is_featured  == 1;
    document.getElementById('fImage').value     = '';

    const imgPreview = document.getElementById('imgPreview');
    const placeholder = document.getElementById('imgPlaceholder');
    const currentWrap = document.getElementById('currentImgWrap');

    if (item.image) {
        imgPreview.src = '<?= BASE_URL ?>/uploads/menu/' + item.image;
        imgPreview.style.display = 'block';
        placeholder.style.display = 'none';
        currentWrap.classList.remove('d-none');
        document.getElementById('currentImgName').textContent = item.image;
    } else {
        imgPreview.src = ''; imgPreview.style.display = 'none';
        placeholder.style.display = '';
        currentWrap.classList.add('d-none');
    }
}
</script>
JS;
include '_footer.php';
?>
