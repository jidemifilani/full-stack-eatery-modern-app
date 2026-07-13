const express  = require('express');
const router   = express.Router();
const db       = require('../config/db');
const fn       = require('../helpers/functions');
const { csrfMiddleware, verifyCsrf } = require('../middleware/csrf');

router.use(csrfMiddleware);

// HOME
router.get('/', async (req, res) => {
  try {
    const [featured, categories, reviews, s] = await Promise.all([
      fn.getMenuItems(null, true),
      fn.getCategories(),
      fn.getApprovedReviews(4),
      fn.getAllSettings(),
    ]);
    res.render('index', { pageTitle: 'Home', featured, categories, reviews, s, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// MENU
router.get('/menu', async (req, res) => {
  try {
    const categories   = await fn.getCategories();
    const categorySlug = req.query.category || '';
    const search       = (req.query.search || '').trim();
    const orderType    = req.query.order_type || '';
    const priceRange   = req.query.price || '';
    const tableNum     = (req.query.table || '').trim();

    if (orderType) req.session.preferred_order_type = orderType;
    const effectiveOrderType = orderType || req.session.preferred_order_type || '';

    // When scanned from a table QR, restrict to that table's assigned categories
    let tableCatIds = null;
    let tableInfo   = null;
    if (tableNum) {
      const [tRows] = await db.query(
        `SELECT t.id, t.name, t.table_number,
                GROUP_CONCAT(tmc.category_id) AS cat_ids
         FROM dine_tables t
         LEFT JOIN table_menu_categories tmc ON tmc.table_id = t.id
         WHERE t.table_number = ? AND t.is_active = 1
         GROUP BY t.id`,
        [tableNum]
      );
      if (tRows.length) {
        tableInfo = tRows[0];
        if (tableInfo.cat_ids) {
          tableCatIds = tableInfo.cat_ids.split(',').map(Number);
        }
      }
    }

    let activeCat = null;
    for (const cat of categories) {
      if (cat.slug === categorySlug) { activeCat = cat; break; }
    }

    // If table has assigned categories, restrict the tab list shown to customer
    const visibleCategories = tableCatIds
      ? categories.filter(c => tableCatIds.includes(c.id))
      : categories;

    const priceRanges = {
      under1500:  [0, 1499], '1500to3000': [1500, 3000],
      '3000to5000': [3000, 5000], above5000: [5001, 999999],
    };

    let sql = `SELECT m.*, c.name AS category_name, c.slug AS category_slug
               FROM menu_items m JOIN categories c ON m.category_id=c.id
               WHERE m.is_available=1 AND c.is_active=1`;
    const params = [];
    if (tableCatIds && tableCatIds.length) {
      sql += ` AND m.category_id IN (${tableCatIds.map(() => '?').join(',')})`;
      params.push(...tableCatIds);
    }
    if (activeCat)  { sql += ' AND m.category_id=?'; params.push(activeCat.id); }
    if (search)     { sql += ' AND (m.name LIKE ? OR m.description LIKE ?)'; params.push(`%${search}%`, `%${search}%`); }
    if (priceRange && priceRanges[priceRange]) {
      const [pMin, pMax] = priceRanges[priceRange];
      sql += ' AND m.price BETWEEN ? AND ?'; params.push(pMin, pMax);
    }
    sql += ' ORDER BY c.display_order, m.is_featured DESC, m.name';
    const [items] = await db.query(sql, params);

    let userFavIds = [];
    if (req.session && req.session.user_id) {
      try {
        const [favRows] = await db.query(
          'SELECT menu_item_id FROM user_favourites WHERE user_id=?',
          [req.session.user_id]
        );
        userFavIds = favRows.map(r => r.menu_item_id);
      } catch {}
    }

    const grouped = {};
    items.forEach(item => {
      if (!grouped[item.category_name]) grouped[item.category_name] = [];
      grouped[item.category_name].push(item);
    });

    const priceLabels = {
      under1500: 'Under ₦1,500', '1500to3000': '₦1,500 – ₦3,000',
      '3000to5000': '₦3,000 – ₦5,000', above5000: 'Above ₦5,000',
    };

    res.render('menu', {
      pageTitle: 'Menu', categories: visibleCategories, items, grouped, activeCat,
      categorySlug, search, orderType: effectiveOrderType, priceRange,
      priceLabels, query: req.query, fn, userFavIds,
      tableNum, tableInfo,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// ABOUT
router.get('/about', async (req, res) => {
  try {
    const s = await fn.getAllSettings();
    res.render('about', { pageTitle: 'About Us', s, fn });
  } catch (e) { res.status(500).send('Server error'); }
});

// CONTACT + REVIEWS
router.get('/contact', async (req, res) => {
  try {
    const s = await fn.getAllSettings();
    res.render('contact', { pageTitle: 'Contact & Reviews', s, fn, errors: [], reviewSuccess: false });
  } catch (e) { res.status(500).send('Server error'); }
});

router.post('/contact', verifyCsrf, async (req, res) => {
  const { rname, rating, comment } = req.body;
  const errors = [];
  if (!rname)                       errors.push('Your name is required.');
  if (!rating || +rating < 1 || +rating > 5) errors.push('Please select a rating.');
  if (!comment)                     errors.push('Please write a comment.');

  if (errors.length) {
    const s = await fn.getAllSettings();
    return res.render('contact', { pageTitle: 'Contact & Reviews', s, fn, errors, reviewSuccess: false, body: req.body });
  }

  try {
    await db.query(
      'INSERT INTO reviews (user_id, customer_name, rating, comment) VALUES (?,?,?,?)',
      [req.session.user_id || null, rname, +rating, comment]
    );
    const s = await fn.getAllSettings();
    res.render('contact', { pageTitle: 'Contact & Reviews', s, fn, errors: [], reviewSuccess: true });
  } catch (e) {
    console.error(e);
    res.status(500).send('Server error');
  }
});

// RESERVATIONS
router.get('/reservations', async (req, res) => {
  try {
    const s = await fn.getAllSettings();
    res.render('reservations', { pageTitle: 'Reserve a Table', s, fn, errors: [], success: false });
  } catch (e) { res.status(500).send('Server error'); }
});

router.post('/reservations', verifyCsrf, async (req, res) => {
  const { name, phone, email, date, time, party, preference, requests } = req.body;
  const errors = [];
  if (!name)  errors.push('Name is required.');
  if (!phone) errors.push('Phone number is required.');
  if (!date)  errors.push('Reservation date is required.');
  if (!time)  errors.push('Reservation time is required.');
  if (!party || +party < 1) errors.push('Party size is required.');

  const s = await fn.getAllSettings();
  if (errors.length) {
    return res.render('reservations', { pageTitle: 'Reserve a Table', s, fn, errors, success: false, body: req.body });
  }
  try {
    await db.query(
      'INSERT INTO reservations (customer_name,customer_phone,customer_email,reservation_date,reservation_time,party_size,table_preference,special_requests) VALUES (?,?,?,?,?,?,?,?)',
      [name, phone, email || null, date, time, +party, preference || null, requests || null]
    );
    res.render('reservations', { pageTitle: 'Reserve a Table', s, fn, errors: [], success: true });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// TRACK ORDER
router.get('/track-order', async (req, res) => {
  try {
    await fn.runOrderAutomation();
    const orderNum = (req.query.order || '').trim();
    let order = null, orderItems = [];

    if (orderNum && /^ORD-[A-F0-9]{8}$/i.test(orderNum)) {
      const [rows] = await db.query('SELECT * FROM orders WHERE order_number=?', [orderNum]);
      if (rows[0]) {
        order = rows[0];
        const [items] = await db.query('SELECT * FROM order_items WHERE order_id=?', [order.id]);
        orderItems = items;
      }
    }
    res.render('track-order', { pageTitle: 'Track Order', order, orderItems, orderNum, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;
