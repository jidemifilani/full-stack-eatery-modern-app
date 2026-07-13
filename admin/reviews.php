<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Reviews';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $db->prepare("UPDATE reviews SET is_approved=1 WHERE id=?")->execute([$id]);
        setFlash('success','Review approved.');
    } elseif ($action === 'reject') {
        $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$id]);
        setFlash('success','Review removed.');
    }
    header('Location: reviews.php'); exit;
}

$filter = $_GET['filter'] ?? 'pending';
$reviews = $db->prepare("SELECT * FROM reviews WHERE is_approved=? ORDER BY created_at DESC");
$reviews->execute([$filter === 'approved' ? 1 : 0]);
$reviews = $reviews->fetchAll();

include '_header.php';
?>

<div class="d-flex gap-2 mb-4">
    <a href="?filter=pending"  class="btn btn-sm <?= $filter!=='approved'?'btn-primary':'btn-outline-secondary' ?>">Pending</a>
    <a href="?filter=approved" class="btn btn-sm <?= $filter==='approved'?'btn-primary':'btn-outline-secondary' ?>">Approved</a>
</div>

<div class="row g-3">
<?php if ($reviews): ?>
<?php foreach ($reviews as $r): ?>
<div class="col-md-6">
    <div class="admin-card">
        <div class="admin-card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="fw-700"><?= htmlspecialchars($r['customer_name']) ?></div>
                    <div class="text-muted small"><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                </div>
                <div style="color:#f59e0b;">
                    <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5-$r['rating']) ?>
                </div>
            </div>
            <p class="text-muted small mb-3 fst-italic">"<?= htmlspecialchars($r['comment'] ?? '') ?>"</p>
            <?php if ($filter !== 'approved'): ?>
            <div class="d-flex gap-2">
                <form method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button>
                </form>
                <form method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Remove this review?"><i class="bi bi-trash me-1"></i>Remove</button>
                </form>
            </div>
            <?php else: ?>
            <form method="POST" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-sm btn-outline-danger" data-confirm="Remove this review?"><i class="bi bi-trash me-1"></i>Remove</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="col-12"><div class="admin-card"><div class="empty-state"><i class="bi bi-chat-square-x"></i>No <?= $filter ?> reviews</div></div></div>
<?php endif; ?>
</div>

<?php include '_footer.php'; ?>
