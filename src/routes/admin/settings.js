const express = require('express');
const router  = express.Router();
const multer  = require('multer');
const path    = require('path');
const fs      = require('fs');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

const logoStorage = multer.diskStorage({
  destination: (req, file, cb) => {
    const dir = path.join(__dirname, '../../../uploads/logo');
    fs.mkdirSync(dir, { recursive: true });
    cb(null, dir);
  },
  filename: (req, file, cb) => {
    const ext = path.extname(file.originalname).toLowerCase();
    cb(null, Date.now() + ext);
  },
});
const upload = multer({
  storage: logoStorage,
  limits: { fileSize: 3 * 1024 * 1024 },
  fileFilter: (req, file, cb) => {
    const allowed = ['.jpg','.jpeg','.png','.webp'];
    cb(null, allowed.includes(path.extname(file.originalname).toLowerCase()));
  },
});

router.get('/', async (req, res) => {
  try {
    const s    = await fn.getAllSettings();
    const logo = await fn.logoImage();
    const tab  = req.query.tab || 'general';
    res.render('admin/settings', { adminTitle: 'Settings', s, logo, tab, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', verifyCsrf, upload.single('logo'), async (req, res) => {
  const tab = req.body.tab || 'general';

  if (tab === 'general') {
    const fields = ['eatery_name','tagline','address','phone','phone2','email','opening_time','closing_time','about_text'];
    for (const f of fields) {
      await fn.updateSetting(f, (req.body[f] || '').trim());
    }
    req.flash('success', 'General settings saved.');
  }

  if (tab === 'appearance') {
    if (req.file) {
      const old = await fn.getSetting('logo', '');
      if (old) {
        try { fs.unlinkSync(path.join(__dirname, '../../../uploads/logo', old)); } catch {}
      }
      await fn.updateSetting('logo', req.file.filename);
    }
    await fn.updateSetting('theme_primary',   (req.body.theme_primary   || '#e63946').trim());
    await fn.updateSetting('theme_secondary', (req.body.theme_secondary || '#f4a261').trim());
    await fn.updateSetting('theme_dark',      (req.body.theme_dark      || '#1d1d2c').trim());
    req.flash('success', 'Appearance settings saved.');
  }

  if (tab === 'payment') {
    await fn.updateSetting('paystack_public_key',  (req.body.paystack_public_key  || '').trim());
    await fn.updateSetting('paystack_secret_key',  (req.body.paystack_secret_key  || '').trim());
    await fn.updateSetting('delivery_fee',         (req.body.delivery_fee         || '500').trim());
    await fn.updateSetting('min_delivery_order',   (req.body.min_delivery_order   || '1500').trim());
    await fn.updateSetting('delivery_areas',       (req.body.delivery_areas       || 'Akure').trim());
    await fn.updateSetting('bank_name',            (req.body.bank_name            || '').trim());
    await fn.updateSetting('bank_account_name',    (req.body.bank_account_name    || '').trim());
    await fn.updateSetting('bank_account_number',  (req.body.bank_account_number  || '').trim());
    await fn.updateSetting('bank_instructions',    (req.body.bank_instructions    || '').trim());
    req.flash('success', 'Payment settings saved.');
  }

  if (tab === 'social') {
    const socialFields = ['facebook','instagram','whatsapp','twitter','tiktok','youtube','linkedin','snapchat','threads'];
    for (const f of socialFields) {
      await fn.updateSetting(f, (req.body[f] || '').trim());
    }
    req.flash('success', 'Social media handles saved.');
  }

  if (tab === 'automation') {
    await fn.updateSetting('auto_order_enabled',   req.body.auto_order_enabled ? '1' : '0');
    await fn.updateSetting('auto_confirm_minutes', String(parseInt(req.body.auto_confirm_minutes) || 2));
    await fn.updateSetting('auto_prepare_minutes', String(parseInt(req.body.auto_prepare_minutes) || 5));
    await fn.updateSetting('auto_ready_minutes',   String(parseInt(req.body.auto_ready_minutes)   || 25));
    req.flash('success', 'Automation settings saved.');
  }

  fn.invalidateSettingsCache();
  res.redirect(BASE_URL() + '/admin/settings?tab=' + encodeURIComponent(tab));
});

module.exports = router;
