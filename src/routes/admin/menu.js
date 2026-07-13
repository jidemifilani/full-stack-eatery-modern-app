const express = require('express');
const router  = express.Router();
const multer  = require('multer');
const path    = require('path');
const fs      = require('fs');
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

const storage = multer.diskStorage({
  destination: (req, file, cb) => {
    const dir = path.join(__dirname, '../../../uploads/menu');
    fs.mkdirSync(dir, { recursive: true });
    cb(null, dir);
  },
  filename: (req, file, cb) => {
    const ext = path.extname(file.originalname).toLowerCase();
    cb(null, Date.now() + '-' + Math.random().toString(36).slice(2) + ext);
  },
});
const upload = multer({
  storage,
  limits: { fileSize: 3 * 1024 * 1024 },
  fileFilter: (req, file, cb) => {
    const allowed = ['.jpg','.jpeg','.png','.webp','.gif'];
    cb(null, allowed.includes(path.extname(file.originalname).toLowerCase()));
  },
});

router.get('/', async (req, res) => {
  try {
    const catFilter = parseInt(req.query.cat) || 0;
    const search    = (req.query.q || '').trim();
    let sql = `SELECT m.*, c.name AS cat_name FROM menu_items m
               JOIN categories c ON m.category_id=c.id WHERE 1=1`;
    const params = [];
    if (catFilter) { sql += ' AND m.category_id=?'; params.push(catFilter); }
    if (search)    { sql += ' AND (m.name LIKE ? OR m.description LIKE ?)'; params.push(`%${search}%`, `%${search}%`); }
    sql += ' ORDER BY c.display_order, m.name';
    const [items]      = await db.query(sql, params);
    const [categories] = await db.query('SELECT * FROM categories ORDER BY display_order, name');
    res.render('admin/menu', { adminTitle: 'Menu Items', items, categories, catFilter, search, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', upload.single('image'), verifyCsrf, async (req, res) => {
  const isAjax = req.headers['x-requested-with'] === 'XMLHttpRequest';
  const fail = (msg) => isAjax ? res.json({ success: false, message: msg }) : (req.flash('error', msg), res.redirect(BASE_URL() + '/admin/menu'));
  const ok   = (msg) => isAjax ? res.json({ success: true,  message: msg }) : (req.flash('success', msg), res.redirect(BASE_URL() + '/admin/menu'));
  try {
  const action = req.body.action || '';

  if (action === 'add' || action === 'edit') {
    const catId       = parseInt(req.body.category_id) || 0;
    const name        = (req.body.name || '').trim();
    const description = (req.body.description || '').trim();
    const price       = parseFloat(req.body.price) || 0;
    const prepTime    = parseInt(req.body.prep_time) || 15;
    const available   = req.body.is_available ? 1 : 0;
    const featured    = req.body.is_featured  ? 1 : 0;
    const soupTypes   = (req.body.soup_types || '').split(',').map(s => s.trim()).filter(Boolean).join(',') || null;

    if (!name || !catId || price <= 0) {
      return fail('Name, category and price are required.');
    }

    const newImg = req.file ? req.file.filename : null;

    if (action === 'add') {
      await db.query(
        'INSERT INTO menu_items (category_id,name,description,price,image,is_available,is_featured,prep_time,soup_types) VALUES (?,?,?,?,?,?,?,?,?)',
        [catId, name, description, price, newImg, available, featured, prepTime, soupTypes]
      );
      ok(`"${name}" added to menu.`); return;
    } else {
      const id = parseInt(req.body.id) || 0;
      if (newImg) {
        const [[old]] = await db.query('SELECT image FROM menu_items WHERE id=?', [id]);
        if (old?.image) {
          try { fs.unlinkSync(path.join(__dirname, '../../../uploads/menu', old.image)); } catch {}
        }
        await db.query(
          'UPDATE menu_items SET category_id=?,name=?,description=?,price=?,image=?,is_available=?,is_featured=?,prep_time=?,soup_types=? WHERE id=?',
          [catId, name, description, price, newImg, available, featured, prepTime, soupTypes, id]
        );
      } else {
        await db.query(
          'UPDATE menu_items SET category_id=?,name=?,description=?,price=?,is_available=?,is_featured=?,prep_time=?,soup_types=? WHERE id=?',
          [catId, name, description, price, available, featured, prepTime, soupTypes, id]
        );
      }
      ok(`"${name}" updated.`); return;
    }
  }

  if (action === 'delete') {
    const id = parseInt(req.body.id) || 0;
    const [[item]] = await db.query('SELECT name,image FROM menu_items WHERE id=?', [id]);
    if (item) {
      if (item.image) {
        try { fs.unlinkSync(path.join(__dirname, '../../../uploads/menu', item.image)); } catch {}
      }
      await db.query('DELETE FROM menu_items WHERE id=?', [id]);
      ok(`"${item.name}" deleted.`); return;
    }
  }

  if (action === 'toggle') {
    const id    = parseInt(req.body.id) || 0;
    const field = req.body.field === 'is_featured' ? 'is_featured' : 'is_available';
    await db.query(`UPDATE menu_items SET ${field} = 1 - ${field} WHERE id=?`, [id]);
  }

  ok('Done');
  } catch (e) { console.error('[Admin menu POST]', e.message); fail('Operation failed: ' + e.message); }
});

module.exports = router;
