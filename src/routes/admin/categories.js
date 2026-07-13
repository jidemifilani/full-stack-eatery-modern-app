const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

router.get('/', async (req, res) => {
  try {
    const [categories] = await db.query(`
      SELECT c.*, COUNT(m.id) as item_count
      FROM categories c LEFT JOIN menu_items m ON c.id=m.category_id
      GROUP BY c.id ORDER BY c.display_order, c.name
    `);
    res.render('admin/categories', { adminTitle: 'Categories', categories, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', verifyCsrf, async (req, res) => {
  const action = req.body.action || '';

  if (action === 'add' || action === 'edit') {
    const name         = (req.body.name || '').trim();
    const description  = (req.body.description || '').trim();
    const slug         = (req.body.slug || '').trim().toLowerCase().replace(/[^a-z0-9-]/g, '-');
    const icon         = (req.body.icon || 'bi-grid').trim();
    const displayOrder = parseInt(req.body.display_order) || 0;
    const isActive     = req.body.is_active ? 1 : 0;

    if (!name || !slug) {
      req.flash('error', 'Name and slug are required.');
      return res.redirect(BASE_URL() + '/admin/categories');
    }

    if (action === 'add') {
      await db.query(
        'INSERT INTO categories (name, description, slug, icon, display_order, is_active) VALUES (?,?,?,?,?,?)',
        [name, description, slug, icon, displayOrder, isActive]
      );
      req.flash('success', `Category "${name}" added.`);
    } else {
      const id = parseInt(req.body.id) || 0;
      await db.query(
        'UPDATE categories SET name=?, description=?, slug=?, icon=?, display_order=?, is_active=? WHERE id=?',
        [name, description, slug, icon, displayOrder, isActive, id]
      );
      req.flash('success', `Category "${name}" updated.`);
    }
    fn.invalidateSettingsCache();
  }

  if (action === 'delete') {
    const id = parseInt(req.body.id) || 0;
    const [[cat]] = await db.query('SELECT name FROM categories WHERE id=?', [id]);
    const [[cnt]] = await db.query('SELECT COUNT(*) as c FROM menu_items WHERE category_id=?', [id]);
    if (cnt.c > 0) {
      req.flash('error', 'Cannot delete category with menu items. Move or delete its items first.');
    } else if (cat) {
      await db.query('DELETE FROM categories WHERE id=?', [id]);
      req.flash('success', `Category "${cat.name}" deleted.`);
      fn.invalidateSettingsCache();
    }
  }

  if (action === 'toggle') {
    const id = parseInt(req.body.id) || 0;
    await db.query('UPDATE categories SET is_active = 1 - is_active WHERE id=?', [id]);
    fn.invalidateSettingsCache();
  }

  res.redirect(BASE_URL() + '/admin/categories');
});

module.exports = router;
