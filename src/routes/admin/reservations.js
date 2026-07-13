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
    const filter = req.query.filter || '';
    let sql = 'SELECT * FROM reservations';
    const params = [];
    if (filter) { sql += ' WHERE status=?'; params.push(filter); }
    sql += ' ORDER BY reservation_date DESC, reservation_time DESC LIMIT 100';
    const [reservations] = await db.query(sql, params);
    res.render('admin/reservations', { adminTitle: 'Reservations', reservations, filter, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', verifyCsrf, async (req, res) => {
  const id     = parseInt(req.body.id) || 0;
  const status = req.body.status || '';
  const valid  = ['pending','confirmed','cancelled','completed'];
  if (id && valid.includes(status)) {
    await db.query('UPDATE reservations SET status=? WHERE id=?', [status, id]);
    req.flash('success', 'Reservation updated.');
  }
  res.redirect(BASE_URL() + '/admin/reservations');
});

module.exports = router;
