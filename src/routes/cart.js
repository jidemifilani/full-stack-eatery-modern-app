const express = require('express');
const router  = express.Router();
const axios   = require('axios');
const db      = require('../config/db');
const fn      = require('../helpers/functions');
const emailHelper = require('../helpers/email');
const { csrfMiddleware, verifyCsrf } = require('../middleware/csrf');
const { requireLogin } = require('../middleware/auth');

router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

// CART
router.get('/cart', async (req, res) => {
  try {
    const s        = await fn.getAllSettings();
    const cart     = req.session.cart || {};
    const subtotal = fn.cartTotal(req.session);
    const discount = req.session.promo_discount || 0;
    const deliveryFee = parseFloat(s.delivery_fee || 500);
    const total    = subtotal + deliveryFee - discount;
    res.render('cart', {
      pageTitle: 'Shopping Cart', cart, subtotal, discount, total, deliveryFee,
      promoCode: req.session.promo_code || '', fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// CHECKOUT GET
router.get('/checkout', async (req, res) => {
  if (!req.session.cart || !Object.keys(req.session.cart).length) {
    return res.redirect(BASE_URL() + '/cart');
  }
  try {
    const s          = await fn.getAllSettings();
    const subtotal   = fn.cartTotal(req.session);
    const deliveryFee= parseFloat(s.delivery_fee || 500);
    const discount   = req.session.promo_discount || 0;
    const total      = subtotal + deliveryFee - discount;
    const paystackKey= s.paystack_public_key || '';
    const now = new Date();
    const minSchedule = new Date(now.getTime() + 60 * 60 * 1000);
    const minScheduleStr = minSchedule.toISOString().slice(0, 16);
    const bankDetails = {
      bank_name:           s.bank_name           || '',
      bank_account_name:   s.bank_account_name   || '',
      bank_account_number: s.bank_account_number || '',
      bank_instructions:   s.bank_instructions   || '',
    };
    res.render('checkout', {
      pageTitle: 'Checkout', cart: req.session.cart || {},
      subtotal, deliveryFee, discount, total, paystackKey,
      minScheduleStr, bankDetails,
      errors: [], body: {}, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// CHECKOUT POST
router.post('/checkout', verifyCsrf, async (req, res) => {
  if (!req.session.cart || !Object.keys(req.session.cart).length) {
    return res.redirect(BASE_URL() + '/cart');
  }
  let s;
  try { s = await fn.getAllSettings(); }
  catch (e) { console.error('[Checkout] getAllSettings failed:', e.message); return res.status(500).send('Server error'); }
  const subtotal    = fn.cartTotal(req.session);
  const deliveryFee = parseFloat(s.delivery_fee || 500);
  const discount    = req.session.promo_discount || 0;
  const paystackKey = s.paystack_public_key || '';
  const errors      = [];

  const validOrderTypes = ['delivery', 'takeaway', 'dine_in'];
  const validPayMethods = ['cash', 'paystack', 'transfer', 'card'];
  const name        = (req.body.name || '').trim();
  const phone       = (req.body.phone || '').trim();
  const email       = (req.body.email || '').trim();
  const orderType   = validOrderTypes.includes(req.body.order_type) ? req.body.order_type : 'delivery';
  const address     = (req.body.address || '').trim();
  const tableNum    = (req.body.table_number || '').trim();
  const payMethod   = validPayMethods.includes(req.body.payment_method) ? req.body.payment_method : 'paystack';
  const notes       = (req.body.notes || '').trim();
  const scheduledAt = (req.body.scheduled_at || '').trim() || null;
  const paystackRef = (req.body.paystack_ref || '').trim();

  if (!name)  errors.push('Full name is required.');
  if (!phone) errors.push('Phone number is required.');
  if (orderType === 'delivery' && !address) errors.push('Delivery address is required.');

  const deliveryFeeActual = orderType === 'delivery' ? deliveryFee : 0;
  const total = subtotal + deliveryFeeActual - discount;

  if (!errors.length) {
    let payStatus = 'failed';

    if (payMethod === 'paystack') {
      const secretKey = s.paystack_secret_key || '';
      if (!secretKey) {
        errors.push('Online payment not configured. Please choose cash or transfer.');
      } else if (!paystackRef) {
        errors.push('Payment reference missing. Please complete payment first.');
      } else {
        try {
          const { data } = await axios.get(
            `https://api.paystack.co/transaction/verify/${encodeURIComponent(paystackRef)}`,
            { headers: { Authorization: `Bearer ${secretKey}` }, timeout: 15000 }
          );
          const amountKobo = Math.round(total * 100);
          if (data.status && data.data?.status === 'success' && data.data?.amount === amountKobo) {
            payStatus = 'paid';
          } else {
            errors.push(`Payment could not be verified. Reference: ${paystackRef}`);
          }
        } catch {
          errors.push('Payment verification failed. Please try again or contact support.');
        }
      }
    } else {
      payStatus = 'pending';
    }

    if (!errors.length) {
      try {
        const orderNumber = fn.generateOrderNumber();
        const [result] = await db.query(
          `INSERT INTO orders (order_number,user_id,customer_name,customer_phone,customer_email,
           delivery_address,order_type,table_number,subtotal,delivery_fee,discount,total,
           payment_method,payment_status,notes,scheduled_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
          [orderNumber, req.session.user_id || null, name, phone, email || null,
           address || null, orderType, tableNum || (orderType === 'dine_in' ? 'TBD' : null),
           subtotal, deliveryFeeActual, discount, total, payMethod, payStatus, notes || null,
           scheduledAt || null]
        );
        const orderId = result.insertId;
        const cart = req.session.cart || {};

        for (const item of Object.values(cart)) {
          const menuItemId = item.numericId || parseInt(item.id) || null;
          await db.query(
            'INSERT INTO order_items (order_id,menu_item_id,item_name,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?)',
            [orderId, menuItemId, item.name, item.qty, item.price, item.price * item.qty]
          );
        }
        fn.clearCart(req.session);
        delete req.session.promo_discount;
        delete req.session.promo_code;
        if (!req.session.guest_orders) req.session.guest_orders = [];
        req.session.guest_orders.push(orderNumber);
        if (req.session.user_id && total > 0) {
          const pts = Math.floor(total / 100);
          if (pts > 0) {
            await db.query('UPDATE users SET loyalty_points = COALESCE(loyalty_points,0) + ? WHERE id=?', [pts, req.session.user_id]);
            await db.query(
              'INSERT INTO loyalty_transactions (user_id, points, type, description, order_id) VALUES (?,?,?,?,?)',
              [req.session.user_id, pts, 'earn', `Earned for order ${orderNumber}`, orderId]
            );
          }
        }
        const [oRows] = await db.query('SELECT * FROM orders WHERE id=?', [orderId]);
        const [oItems] = await db.query('SELECT * FROM order_items WHERE order_id=?', [orderId]);
        if (oRows[0]) emailHelper.sendOrderConfirmation(oRows[0], oItems).catch(() => {});
        return res.redirect(BASE_URL() + '/order-success?order=' + orderNumber);
      } catch (e) {
        console.error('[Checkout]', e.message, e.code || '');
        errors.push('Order could not be saved. Please try again.');
      }
    }
  }

  const bankDetails = {
    bank_name:           s.bank_name           || '',
    bank_account_name:   s.bank_account_name   || '',
    bank_account_number: s.bank_account_number || '',
    bank_instructions:   s.bank_instructions   || '',
  };
  res.render('checkout', {
    pageTitle: 'Checkout', cart: req.session.cart || {},
    subtotal, deliveryFee, discount, total, paystackKey,
    minScheduleStr: new Date(Date.now()+3600000).toISOString().slice(0,16),
    bankDetails, errors, body: req.body, fn,
  });
});

// ORDER SUCCESS
router.get('/order-success', async (req, res) => {
  const orderNum = (req.query.order || '').trim();
  if (!orderNum || !/^ORD-[A-F0-9]{8}$/i.test(orderNum)) {
    return res.redirect(BASE_URL() + '/');
  }
  try {
    const [rows] = await db.query('SELECT * FROM orders WHERE order_number=?', [orderNum]);
    const order = rows[0];
    if (!order) return res.redirect(BASE_URL() + '/');

    // Ownership check
    if (req.session.user_id) {
      if (order.user_id && order.user_id !== req.session.user_id) {
        return res.redirect(BASE_URL() + '/');
      }
    } else {
      const guestOrders = req.session.guest_orders || [];
      if (!guestOrders.includes(orderNum)) return res.redirect(BASE_URL() + '/');
    }

    const [items] = await db.query('SELECT * FROM order_items WHERE order_id=?', [order.id]);
    res.render('order-success', { pageTitle: 'Order Confirmed', order, items, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// MY ORDERS
router.get('/my-orders', requireLogin, async (req, res) => {
  try {
    const [orders] = await db.query(
      `SELECT o.*, COUNT(oi.id) as item_count
       FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id
       WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC`,
      [req.session.user_id]
    );
    res.render('my-orders', { pageTitle: 'My Orders', orders, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;
