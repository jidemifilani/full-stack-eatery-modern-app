const express  = require('express');
const router   = express.Router();
const bcrypt   = require('bcryptjs');
const db       = require('../../config/db');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');
const { checkRateLimit, resetRateLimit, rateLimitRemaining } = require('../../middleware/rateLimit');

router.use(csrfMiddleware);
const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

router.get('/login', (req, res) => {
  if (req.session.admin_id) return res.redirect(BASE_URL() + '/admin');
  res.render('admin/login', { adminTitle: 'Admin Login', errors: [] });
});

router.post('/login', verifyCsrf, async (req, res) => {
  if (req.session.admin_id) return res.redirect(BASE_URL() + '/admin');

  if (!checkRateLimit(req.session, 'admin_login', 5, 300)) {
    const wait = rateLimitRemaining(req.session, 'admin_login');
    return res.render('admin/login', { adminTitle: 'Admin Login', errors: [`Too many attempts. Wait ${wait} seconds.`] });
  }

  const { email, password } = req.body;
  try {
    const [rows] = await db.query('SELECT * FROM admin_users WHERE email=? AND is_active=1', [email]);
    const admin = rows[0];
    if (admin && await bcrypt.compare(password, admin.password)) {
      resetRateLimit(req.session, 'admin_login');
      req.session.regenerate(err => {
        if (err) return res.status(500).send('Session error');
        req.session.admin_id   = admin.id;
        req.session.admin_name = admin.full_name;
        req.session.admin_role = admin.role;
        req.flash('success', `Welcome back, ${admin.full_name}!`);
        res.redirect(BASE_URL() + '/admin');
      });
    } else {
      res.render('admin/login', { adminTitle: 'Admin Login', errors: ['Invalid email or password.'] });
    }
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.get('/logout', (req, res) => {
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    res.redirect(BASE_URL() + '/admin/login');
  });
});

module.exports = router;
