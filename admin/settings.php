<?php
define('IN_ADMIN', true);
require_once '../includes/functions.php';
requireAdmin();
$adminTitle = 'Settings';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $tab = $_POST['tab'] ?? 'general';

    if ($tab === 'general') {
        $fields = ['eatery_name','tagline','address','phone','phone2','email','opening_time','closing_time','about_text'];
        foreach ($fields as $f) {
            updateSetting($f, trim($_POST[$f] ?? ''));
        }
        setFlash('success','General settings saved.');
    }

    if ($tab === 'appearance') {
        // Logo upload
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $newLogo = uploadImage($_FILES['logo'], 'logo');
            if ($newLogo) {
                $old = getSetting('logo');
                if ($old) @unlink(__DIR__.'/../uploads/logo/'.$old);
                updateSetting('logo', $newLogo);
            } else {
                setFlash('error','Logo upload failed. Use JPG/PNG/WEBP under 3MB.');
                header('Location: settings.php?tab=appearance'); exit;
            }
        }
        updateSetting('theme_primary',   trim($_POST['theme_primary']   ?? '#e63946'));
        updateSetting('theme_secondary', trim($_POST['theme_secondary'] ?? '#f4a261'));
        updateSetting('theme_dark',      trim($_POST['theme_dark']      ?? '#1d1d2c'));
        setFlash('success','Appearance settings saved. Reload the site to see theme changes.');
    }

    if ($tab === 'payment') {
        updateSetting('paystack_public_key',  trim($_POST['paystack_public_key']  ?? ''));
        updateSetting('paystack_secret_key',  trim($_POST['paystack_secret_key']  ?? ''));
        updateSetting('delivery_fee',         trim($_POST['delivery_fee']         ?? '500'));
        updateSetting('min_delivery_order',   trim($_POST['min_delivery_order']   ?? '1500'));
        updateSetting('delivery_areas',       trim($_POST['delivery_areas']       ?? 'Akure'));
        setFlash('success','Payment settings saved.');
    }

    if ($tab === 'social') {
        foreach (['facebook','instagram','whatsapp','twitter'] as $f) {
            updateSetting($f, trim($_POST[$f] ?? ''));
        }
        setFlash('success','Social links saved.');
    }

    if ($tab === 'automation') {
        updateSetting('auto_order_enabled',   isset($_POST['auto_order_enabled']) ? '1' : '0');
        updateSetting('auto_confirm_minutes', (string)(int)($_POST['auto_confirm_minutes'] ?? 2));
        updateSetting('auto_prepare_minutes', (string)(int)($_POST['auto_prepare_minutes'] ?? 5));
        updateSetting('auto_ready_minutes',   (string)(int)($_POST['auto_ready_minutes']   ?? 25));
        setFlash('success','Automation settings saved.');
    }

    $redir = 'settings.php?tab=' . urlencode($tab);
    header("Location: $redir"); exit;
}

$s   = getAllSettings();
$tab = $_GET['tab'] ?? 'general';
$logo = logoImage();
include '_header.php';
?>

<!-- TABS -->
<ul class="nav settings-tabs gap-1 mb-4 flex-wrap">
    <?php
    $tabs = [
        'general'    => ['bi-info-circle',  'General Info'],
        'appearance' => ['bi-palette',       'Logo & Theme'],
        'payment'    => ['bi-credit-card',   'Payment'],
        'social'     => ['bi-share',         'Social Links'],
        'automation' => ['bi-robot',         'Automation'],
    ];
    foreach ($tabs as $key => [$icon,$label]): ?>
    <li class="nav-item">
        <a class="nav-link <?= $tab===$key?'active':'' ?>" href="?tab=<?= $key ?>">
            <i class="bi <?= $icon ?> me-1"></i><?= $label ?>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<form method="POST" enctype="multipart/form-data">
<?= csrfField() ?>
<input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">

<?php if ($tab === 'general'): ?>
<div class="admin-card">
    <div class="admin-card-header"><h6><i class="bi bi-info-circle me-2 text-primary"></i>General Information</h6></div>
    <div class="admin-card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <label class="form-label">Restaurant Name *</label>
                <input type="text" name="eatery_name" class="form-control" value="<?= htmlspecialchars($s['eatery_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tagline</label>
                <input type="text" name="tagline" class="form-control" value="<?= htmlspecialchars($s['tagline'] ?? '') ?>" placeholder="Taste the Best of Akure">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($s['address'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Primary Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($s['phone'] ?? '') ?>" placeholder="08012345678">
            </div>
            <div class="col-md-6">
                <label class="form-label">Secondary Phone</label>
                <input type="text" name="phone2" class="form-control" value="<?= htmlspecialchars($s['phone2'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($s['email'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Opening Time</label>
                <input type="time" name="opening_time" class="form-control" value="<?= htmlspecialchars($s['opening_time'] ?? '07:00') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Closing Time</label>
                <input type="time" name="closing_time" class="form-control" value="<?= htmlspecialchars($s['closing_time'] ?? '22:00') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">About / Description</label>
                <textarea name="about_text" class="form-control" rows="3" placeholder="Short description shown in footer and about sections…"><?= htmlspecialchars($s['about_text'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'appearance'): ?>
<div class="row g-4">
    <!-- LOGO -->
    <div class="col-md-5">
        <div class="admin-card h-100">
            <div class="admin-card-header"><h6><i class="bi bi-image me-2 text-primary"></i>Restaurant Logo</h6></div>
            <div class="admin-card-body">
                <div class="img-preview-box mb-3" id="logoBox" onclick="document.getElementById('logoFile').click()" style="height:200px;">
                    <img id="logoPreview" src="<?= $logo ?: '' ?>" alt="" style="<?= $logo?'display:block':'display:none' ?>">
                    <div class="placeholder" id="logoPlaceholder" style="<?= $logo?'display:none':'' ?>">
                        <i class="bi bi-image"></i>
                        <div class="small">Click to upload logo</div>
                        <div style="font-size:.72rem;margin-top:.25rem;">JPG, PNG, WEBP · Max 3MB</div>
                    </div>
                </div>
                <input type="file" name="logo" id="logoFile" accept="image/*" class="d-none"
                       onchange="previewImage(this,'logoBox')">
                <?php if ($logo): ?>
                <p class="text-muted small text-center mb-0">Current logo uploaded. Upload new to replace.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- THEME COLORS -->
    <div class="col-md-7">
        <div class="admin-card h-100">
            <div class="admin-card-header"><h6><i class="bi bi-palette me-2 text-primary"></i>Theme Colors</h6></div>
            <div class="admin-card-body">
                <div class="mb-4">
                    <label class="form-label">Primary Color <span class="text-muted small">(buttons, badges, accents)</span></label>
                    <div class="color-field color-pair">
                        <input type="color" value="<?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>"
                               oninput="document.querySelector('[name=theme_primary]').value=this.value">
                        <input type="text" name="theme_primary" value="<?= htmlspecialchars($s['theme_primary'] ?? '#e63946') ?>" maxlength="7">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Secondary Color <span class="text-muted small">(highlights, badges)</span></label>
                    <div class="color-field color-pair">
                        <input type="color" value="<?= htmlspecialchars($s['theme_secondary'] ?? '#f4a261') ?>"
                               oninput="document.querySelector('[name=theme_secondary]').value=this.value">
                        <input type="text" name="theme_secondary" value="<?= htmlspecialchars($s['theme_secondary'] ?? '#f4a261') ?>" maxlength="7">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Dark Color <span class="text-muted small">(hero, navbar, footer)</span></label>
                    <div class="color-field color-pair">
                        <input type="color" value="<?= htmlspecialchars($s['theme_dark'] ?? '#1d1d2c') ?>"
                               oninput="document.querySelector('[name=theme_dark]').value=this.value">
                        <input type="text" name="theme_dark" value="<?= htmlspecialchars($s['theme_dark'] ?? '#1d1d2c') ?>" maxlength="7">
                    </div>
                </div>
                <!-- Preview -->
                <div class="mt-3">
                    <div class="form-label mb-2">Live Preview</div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-primary">Primary Button</button>
                        <span class="badge rounded-pill" style="background:var(--secondary);padding:.4rem .8rem;font-size:.8rem;">Secondary Badge</span>
                        <span class="badge rounded-pill" style="background:var(--dark);padding:.4rem .8rem;font-size:.8rem;color:#fff;">Dark</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'payment'): ?>
<div class="admin-card">
    <div class="admin-card-header"><h6><i class="bi bi-shield-check me-2 text-primary"></i>Paystack Payment Gateway</h6></div>
    <div class="admin-card-body">
        <div class="alert alert-info small mb-4">
            <i class="bi bi-info-circle me-2"></i>
            Get your API keys from <strong>dashboard.paystack.com → Settings → API Keys & Webhooks</strong>.
            Use <strong>Test keys</strong> during development and <strong>Live keys</strong> in production.
        </div>
        <div class="row g-4">
            <div class="col-md-6">
                <label class="form-label">Paystack Public Key</label>
                <input type="text" name="paystack_public_key" class="form-control"
                       value="<?= htmlspecialchars($s['paystack_public_key'] ?? '') ?>"
                       placeholder="pk_test_xxxxxxxxxxxxxxxxxxxxxxxx">
                <div class="form-text">Used in the browser to initialise the payment popup.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Paystack Secret Key</label>
                <input type="password" name="paystack_secret_key" class="form-control"
                       value="<?= htmlspecialchars($s['paystack_secret_key'] ?? '') ?>"
                       placeholder="paste your Paystack secret key here"
                       autocomplete="new-password">
                <div class="form-text">Used on the server to verify payments. Keep this secret!</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Delivery Fee (₦)</label>
                <input type="number" name="delivery_fee" class="form-control"
                       value="<?= htmlspecialchars($s['delivery_fee'] ?? '500') ?>" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label">Min. Delivery Order (₦)</label>
                <input type="number" name="min_delivery_order" class="form-control"
                       value="<?= htmlspecialchars($s['min_delivery_order'] ?? '1500') ?>" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label">Delivery Areas</label>
                <input type="text" name="delivery_areas" class="form-control"
                       value="<?= htmlspecialchars($s['delivery_areas'] ?? 'Akure') ?>"
                       placeholder="e.g. Akure, Ondo">
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'automation'): ?>
<div class="admin-card">
    <div class="admin-card-header"><h6><i class="bi bi-robot me-2 text-primary"></i>Order Auto-Advance</h6></div>
    <div class="admin-card-body">
        <div class="alert alert-info small mb-4">
            <i class="bi bi-info-circle me-2"></i>
            When enabled, orders advance through stages automatically based on elapsed time.
            <strong>Auto-confirm only runs on paid orders.</strong> Set a stage to <strong>0</strong> to disable it.
        </div>
        <div class="row g-4">
            <div class="col-12">
                <div class="form-check form-switch fs-5">
                    <input class="form-check-input" type="checkbox" name="auto_order_enabled" id="autoEnabled"
                           <?= ($s['auto_order_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label fw-700" for="autoEnabled">Enable Automation</label>
                </div>
                <div class="text-muted small mt-1">Automation runs whenever any admin order page is loaded.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-600">
                    <i class="bi bi-hourglass-split me-1 text-warning"></i>Pending → Confirmed
                </label>
                <div class="input-group">
                    <input type="number" name="auto_confirm_minutes" class="form-control"
                           value="<?= (int)($s['auto_confirm_minutes'] ?? 2) ?>" min="0" max="120">
                    <span class="input-group-text">min</span>
                </div>
                <div class="form-text">Only for <strong>paid</strong> orders. Set 0 to disable.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-600">
                    <i class="bi bi-check-circle me-1 text-info"></i>Confirmed → Preparing
                </label>
                <div class="input-group">
                    <input type="number" name="auto_prepare_minutes" class="form-control"
                           value="<?= (int)($s['auto_prepare_minutes'] ?? 5) ?>" min="0" max="120">
                    <span class="input-group-text">min</span>
                </div>
                <div class="form-text">After admin confirms. Set 0 to disable.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-600">
                    <i class="bi bi-fire me-1 text-danger"></i>Preparing → Ready
                </label>
                <div class="input-group">
                    <input type="number" name="auto_ready_minutes" class="form-control"
                           value="<?= (int)($s['auto_ready_minutes'] ?? 25) ?>" min="0" max="180">
                    <span class="input-group-text">min</span>
                </div>
                <div class="form-text">Typical prep time. Set 0 to disable.</div>
            </div>

            <div class="col-12">
                <div class="p-3 rounded" style="background:#f8fafc;border:1px dashed #e2e8f0;">
                    <div class="small fw-700 mb-2 text-muted">Current Flow Preview</div>
                    <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:.82rem;">
                        <span class="badge-status badge-pending">Pending (paid)</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="text-muted"><?= (int)($s['auto_confirm_minutes'] ?? 2) ?> min</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="badge-status badge-confirmed">Confirmed</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="text-muted"><?= (int)($s['auto_prepare_minutes'] ?? 5) ?> min</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="badge-status badge-preparing">Preparing</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="text-muted"><?= (int)($s['auto_ready_minutes'] ?? 25) ?> min</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="badge-status badge-ready">Ready</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="text-muted">Admin</span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="badge-status badge-delivered">Delivered</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'social'): ?>
<div class="admin-card">
    <div class="admin-card-header"><h6><i class="bi bi-share me-2 text-primary"></i>Social Media Links</h6></div>
    <div class="admin-card-body">
        <div class="row g-4">
            <?php foreach ([
                'facebook'  => ['bi-facebook',  'Facebook URL',   'https://facebook.com/yourpage'],
                'instagram' => ['bi-instagram',  'Instagram URL',  'https://instagram.com/yourpage'],
                'whatsapp'  => ['bi-whatsapp',   'WhatsApp Number','2348012345678 (with country code)'],
                'twitter'   => ['bi-twitter-x',  'Twitter/X URL',  'https://twitter.com/yourhandle'],
            ] as $field => [$icon, $label, $placeholder]): ?>
            <div class="col-md-6">
                <label class="form-label"><i class="bi <?= $icon ?> me-1"></i><?= $label ?></label>
                <input type="text" name="<?= $field ?>" class="form-control"
                       value="<?= htmlspecialchars($s[$field] ?? '') ?>"
                       placeholder="<?= htmlspecialchars($placeholder) ?>">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="mt-4 d-flex gap-3">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-lg me-2"></i>Save Settings
    </button>
    <a href="<?= BASE_URL ?>/index.php" target="_blank" class="btn btn-outline-secondary">
        <i class="bi bi-box-arrow-up-right me-1"></i>Preview Site
    </a>
</div>
</form>

<?php include '_footer.php'; ?>
