<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Reservations';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $valid  = ['pending','confirmed','cancelled','completed'];
    if ($id && in_array($status, $valid)) {
        $db->prepare("UPDATE reservations SET status=? WHERE id=?")->execute([$status, $id]);
        setFlash('success','Reservation updated.');
    }
    header('Location: reservations.php'); exit;
}

$filter = $_GET['status'] ?? '';
$sql    = "SELECT * FROM reservations WHERE 1=1";
$params = [];
if ($filter) { $sql .= " AND status=?"; $params[] = $filter; }
$sql .= " ORDER BY reservation_date DESC, reservation_time DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$reservations = $stmt->fetchAll();

include '_header.php';
?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <form class="d-flex gap-2" method="GET">
        <select name="status" class="form-select" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach(['pending','confirmed','cancelled','completed'] as $st): ?>
            <option value="<?= $st ?>" <?= $filter===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <span class="text-muted small ms-auto d-flex align-items-center"><?= count($reservations) ?> reservation(s)</span>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Guest</th><th>Phone</th><th>Date</th><th>Time</th><th>Party</th><th>Notes</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($reservations): ?>
            <?php foreach ($reservations as $r): ?>
            <tr>
                <td>
                    <div class="fw-700"><?= htmlspecialchars($r['customer_name']) ?></div>
                    <?php if($r['customer_email']): ?><div class="text-muted small"><?= htmlspecialchars($r['customer_email']) ?></div><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($r['customer_phone']) ?></td>
                <td class="fw-600"><?= date('d M Y', strtotime($r['reservation_date'])) ?></td>
                <td><?= date('H:i', strtotime($r['reservation_time'])) ?></td>
                <td><span class="badge bg-primary rounded-pill"><?= $r['party_size'] ?></span></td>
                <td class="text-muted small"><?= htmlspecialchars(mb_strimwidth($r['special_requests'] ?? '', 0, 40, '…')) ?></td>
                <td><span class="badge-status badge-<?= $r['status']==='confirmed'?'delivered':($r['status']==='cancelled'?'cancelled':($r['status']==='completed'?'paid':'pending')) ?>"><?= ucfirst($r['status']) ?></span></td>
                <td>
                    <form method="POST" class="d-flex gap-1">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <select name="status" class="form-select form-select-sm" style="width:120px;">
                            <?php foreach(['pending','confirmed','cancelled','completed'] as $st): ?>
                            <option value="<?= $st ?>" <?= $r['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary btn-icon"><i class="bi bi-check-lg"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="8"><div class="empty-state"><i class="bi bi-calendar-x"></i>No reservations found</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_footer.php'; ?>
