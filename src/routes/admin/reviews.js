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
    const filter = req.query.filter || 'pending';
    let sql = 'SELECT r.*, u.email as user_email FROM reviews r LEFT JOIN users u ON r.user_id=u.id';
    if (filter === 'pending')  sql += ' WHERE r.is_approved=0';
    if (filter === 'approved') sql += ' WHERE r.is_approved=1';
    sql += ' ORDER BY r.created_at DESC';
    const [reviews] = await db.query(sql);
    res.render('admin/reviews', { adminTitle: 'Reviews', reviews, filter, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', verifyCsrf, async (req, res) => {
  const action = req.body.action || '';
  const id     = parseInt(req.body.id) || 0;
  if (action === 'approve' && id) {
    await db.query('UPDATE reviews SET is_approved=1 WHERE id=?', [id]);
    req.flash('success', 'Review approved.');
  }
  if (action === 'delete' && id) {
    await db.query('DELETE FROM reviews WHERE id=?', [id]);
    req.flash('success', 'Review deleted.');
  }
  res.redirect(BASE_URL() + '/admin/reviews?filter=' + encodeURIComponent(req.query.filter || 'pending'));
});

module.exports = router;
