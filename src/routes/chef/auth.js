'use strict';
const express = require('express');
const router  = express.Router();
const bcrypt  = require('bcryptjs');
const db      = require('../../config/db');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');
const { checkRateLimit, resetRateLimit, rateLimitRemaining } = require('../../middleware/rateLimit');

router.use(csrfMiddleware);
const BASE = () => process.env.BASE_URL || 'http://localhost:3000';

router.get('/login', (req, res) => {
  if (req.session.chef_id) return res.redirect(BASE() + '/chef');
  res.render('chef/login', { errors: [] });
});

router.post('/login', verifyCsrf, async (req, res) => {
  if (req.session.chef_id) return res.redirect(BASE() + '/chef');

  if (!checkRateLimit(req.session, 'chef_login', 5, 300)) {
    const wait = rateLimitRemaining(req.session, 'chef_login');
    return res.render('chef/login', { errors: [`Too many attempts. Wait ${wait}s.`] });
  }

  const { email, password } = req.body;
  try {
    const [rows] = await db.query('SELECT * FROM chef_users WHERE email=? AND is_active=1', [email]);
    const chef = rows[0];
    if (chef && await bcrypt.compare(password, chef.password)) {
      resetRateLimit(req.session, 'chef_login');
      req.session.regenerate(err => {
        if (err) return res.status(500).send('Session error');
        req.session.chef_id   = chef.id;
        req.session.chef_name = chef.name;
        res.redirect(BASE() + '/chef');
      });
    } else {
      res.render('chef/login', { errors: ['Invalid email or password.'] });
    }
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.get('/logout', (req, res) => {
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    res.redirect(BASE() + '/chef/login');
  });
});

module.exports = router;
