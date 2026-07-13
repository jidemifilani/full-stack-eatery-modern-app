<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Categories';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['add','edit'])) {
        $name  = trim($_POST['name'] ?? '');
        $slug  = trim($_POST['slug'] ?? strtolower(preg_replace('/\s+/','-',$name)));
        $desc  = trim($_POST['description'] ?? '');
        $icon  = trim($_POST['icon'] ?? 'bi-circle');
        $order = (int)($_POST['display_order'] ?? 0);
        $active= isset($_POST['is_active']) ? 1 : 0;

        if (!$name) { setFlash('error','Name is required.'); header('Location: categories.php'); exit; }

        if ($action === 'add') {
            $db->prepare("INSERT INTO categories (name,slug,description,icon,display_order,is_active) VALUES (?,?,?,?,?,?)")
               ->execute([$name,$slug,$desc,$icon,$order,$active]);
            setFlash('success',"Category \"$name\" added.");
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE categories SET name=?,slug=?,description=?,icon=?,display_order=?,is_active=? WHERE id=?")
               ->execute([$name,$slug,$desc,$icon,$order,$active,$id]);
            setFlash('success',"Category \"$name\" updated.");
        }
        header('Location: categories.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $name = $db->prepare("SELECT name FROM categories WHERE id=?");
        $name->execute([$id]);
        $n = $name->fetchColumn();
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        setFlash('success',"\"$n\" deleted.");
        header('Location: categories.php'); exit;
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("UPDATE categories SET is_active=1-is_active WHERE id=?")->execute([$id]);
        header('Location: categories.php'); exit;
    }
}

$cats = $db->query("SELECT c.*, COUNT(m.id) as item_count FROM categories c LEFT JOIN menu_items m ON c.id=m.category_id GROUP BY c.id ORDER BY c.display_order")->fetchAll();
include '_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="text-muted small"><?= count($cats) ?> categories</div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal" onclick="openAddCat()">
        <i class="bi bi-plus-lg me-1"></i>Add Category
    </button>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Icon</th><th>Name</th><th>Slug</th><th>Items</th><th>Order</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($cats as $cat): ?>
            <tr>
                <td><i class="bi <?= htmlspecialchars($cat['icon']) ?> fs-4 text-primary"></i></td>
                <td>
                    <div class="fw-700"><?= htmlspecialchars($cat['name']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($cat['description'] ?? '',0,50,'…')) ?></div>
                </td>
                <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                <td><span class="badge bg-primary rounded-pill"><?= $cat['item_count'] ?></span></td>
                <td><?= $cat['display_order'] ?></td>
                <td>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                        <button class="btn btn-sm btn-icon <?= $cat['is_active']?'btn-success':'btn-outline-secondary' ?>">
                            <i class="bi bi-<?= $cat['is_active']?'check-lg':'x-lg' ?>"></i>
                        </button>
                    </form>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary btn-icon"
                            onclick='openEditCat(<?= json_encode($cat) ?>)' data-bs-toggle="modal" data-bs-target="#catModal">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger btn-icon"
                                data-confirm="Delete '<?= htmlspecialchars($cat['name'],ENT_QUOTES) ?>'?">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL -->
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrfField() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="catModalTitle">Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="cAction" value="add">
                    <input type="hidden" name="id" id="cId" value="">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" id="cName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input type="text" name="slug" id="cSlug" class="form-control" placeholder="auto-generated">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bootstrap Icon Class</label>
                        <input type="text" name="icon" id="cIcon" class="form-control" placeholder="bi-cup-hot">
                        <div class="form-text">e.g. bi-basket, bi-cup-hot, bi-egg-fried, bi-circle</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="cDesc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Display Order</label>
                            <input type="number" name="display_order" id="cOrder" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-6 d-flex align-items-end pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="cActive" checked>
                                <label class="form-check-label fw-600" for="cActive">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $extraScripts = <<<JS
<script>
function openAddCat() {
    document.getElementById('catModalTitle').textContent = 'Add Category';
    ['cAction','cId','cName','cSlug','cIcon','cDesc','cOrder'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = id === 'cAction' ? 'add' : id === 'cOrder' ? '0' : '';
    });
    document.getElementById('cActive').checked = true;
}
function openEditCat(cat) {
    document.getElementById('catModalTitle').textContent = 'Edit Category';
    document.getElementById('cAction').value  = 'edit';
    document.getElementById('cId').value      = cat.id;
    document.getElementById('cName').value    = cat.name;
    document.getElementById('cSlug').value    = cat.slug;
    document.getElementById('cIcon').value    = cat.icon;
    document.getElementById('cDesc').value    = cat.description || '';
    document.getElementById('cOrder').value   = cat.display_order;
    document.getElementById('cActive').checked = cat.is_active == 1;
}
</script>
JS;
include '_footer.php'; ?>
