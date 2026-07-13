'use strict';
const express = require('express');
const router  = express.Router();
const bcrypt  = require('bcryptjs');
const db      = require('../../config/db');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE = () => process.env.BASE_URL || 'http://localhost:3000';

router.get('/', async (req, res) => {
  try {
    const [chefs] = await db.query('SELECT id, name, email, is_active, created_at FROM chef_users ORDER BY created_at DESC');
    res.render('admin/staff', { adminTitle: 'Kitchen Staff', chefs });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

router.post('/', verifyCsrf, async (req, res) => {
  const action = req.body.action || '';

  if (action === 'create') {
    const name     = (req.body.name  || '').trim();
    const email    = (req.body.email || '').trim().toLowerCase();
    const password = (req.body.password || '').trim();
    if (!name || !email || !password) { req.flash('error', 'All fields are required.'); return res.redirect(BASE() + '/admin/staff'); }
    if (password.length < 6) { req.flash('error', 'Password must be at least 6 characters.'); return res.redirect(BASE() + '/admin/staff'); }
    try {
      const hash = await bcrypt.hash(password, 10);
      await db.query('INSERT INTO chef_users (name, email, password) VALUES (?,?,?)', [name, email, hash]);
      req.flash('success', `Chef account created for ${name}.`);
    } catch (e) {
      if (e.code === 'ER_DUP_ENTRY') req.flash('error', 'That email is already registered.');
      else req.flash('error', 'Could not create account.');
    }
    return res.redirect(BASE() + '/admin/staff');
  }

  if (action === 'toggle') {
    const id = parseInt(req.body.id) || 0;
    if (id) await db.query('UPDATE chef_users SET is_active = NOT is_active WHERE id=?', [id]);
    req.flash('success', 'Staff status updated.');
    return res.redirect(BASE() + '/admin/staff');
  }

  if (action === 'reset_password') {
    const id       = parseInt(req.body.id) || 0;
    const password = (req.body.password || '').trim();
    if (!id || password.length < 6) { req.flash('error', 'Password must be at least 6 characters.'); return res.redirect(BASE() + '/admin/staff'); }
    const hash = await bcrypt.hash(password, 10);
    await db.query('UPDATE chef_users SET password=? WHERE id=?', [hash, id]);
    req.flash('success', 'Password updated.');
    return res.redirect(BASE() + '/admin/staff');
  }

  if (action === 'delete') {
    const id = parseInt(req.body.id) || 0;
    if (id) await db.query('DELETE FROM chef_users WHERE id=?', [id]);
    req.flash('success', 'Staff account deleted.');
    return res.redirect(BASE() + '/admin/staff');
  }

  req.flash('error', 'Unknown action.');
  res.redirect(BASE() + '/admin/staff');
});

module.exports = router;
