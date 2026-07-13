const express  = require('express');
const router   = express.Router();
const bcrypt   = require('bcryptjs');
const db       = require('../config/db');
const fn       = require('../helpers/functions');
const { csrfMiddleware, verifyCsrf } = require('../middleware/csrf');
const { checkRateLimit, resetRateLimit, rateLimitRemaining } = require('../middleware/rateLimit');

router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

// LOGIN
router.get('/login', (req, res) => {
  if (req.session.user_id) return res.redirect(BASE_URL() + '/');
  res.render('login', { pageTitle: 'Login', errors: [] });
});

router.post('/login', verifyCsrf, async (req, res) => {
  if (req.session.user_id) return res.redirect(BASE_URL() + '/');

  if (!checkRateLimit(req.session, 'login', 5, 300)) {
    const wait = rateLimitRemaining(req.session, 'login');
    return res.render('login', { pageTitle: 'Login', errors: [`Too many attempts. Wait ${wait} seconds.`] });
  }

  const { email, password } = req.body;
  if (!email || !password) {
    return res.render('login', { pageTitle: 'Login', errors: ['Email and password are required.'] });
  }

  try {
    const [rows] = await db.query('SELECT * FROM users WHERE email=? AND is_active=1', [email]);
    const user = rows[0];
    if (user && await bcrypt.compare(password, user.password)) {
      resetRateLimit(req.session, 'login');
      req.session.regenerate(err => {
        if (err) return res.status(500).send('Session error');
        req.session.user_id    = user.id;
        req.session.user_name  = user.full_name;
        req.session.user_email = user.email;
        req.flash('success', `Welcome back, ${user.full_name}!`);
        const redirect = req.query.redirect || '';
        const safeRedirect = redirect.startsWith(BASE_URL()) ? redirect : BASE_URL() + '/';
        res.redirect(safeRedirect);
      });
    } else {
      res.render('login', { pageTitle: 'Login', errors: ['Invalid email or password.'] });
    }
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// REGISTER
router.get('/register', (req, res) => {
  if (req.session.user_id) return res.redirect(BASE_URL() + '/');
  res.render('register', { pageTitle: 'Create Account', errors: [], body: {} });
});

router.post('/register', verifyCsrf, async (req, res) => {
  const { name, email, phone, password, confirm } = req.body;
  const errors = [];
  if (!name)                            errors.push('Full name is required.');
  if (!email)                           errors.push('Email is required.');
  if (!/\S+@\S+\.\S+/.test(email))      errors.push('Invalid email format.');
  if (!password || password.length < 6) errors.push('Password must be at least 6 characters.');
  if (password !== confirm)             errors.push('Passwords do not match.');

  if (errors.length) return res.render('register', { pageTitle: 'Create Account', errors, body: req.body });

  try {
    const [existing] = await db.query('SELECT id FROM users WHERE email=?', [email]);
    if (existing.length) {
      return res.render('register', { pageTitle: 'Create Account', errors: ['Email already registered.'], body: req.body });
    }
    const hash = await bcrypt.hash(password, 12);
    const [result] = await db.query(
      'INSERT INTO users (full_name, email, phone, password) VALUES (?,?,?,?)',
      [name, email, phone || null, hash]
    );
    req.session.regenerate(err => {
      if (err) return res.status(500).send('Session error');
      req.session.user_id    = result.insertId;
      req.session.user_name  = name;
      req.session.user_email = email;
      req.flash('success', `Account created! Welcome, ${name}!`);
      res.redirect(BASE_URL() + '/');
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// LOGOUT
router.get('/logout', (req, res) => {
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    res.redirect(BASE_URL() + '/');
  });
});

module.exports = router;
