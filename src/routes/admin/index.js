const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');

router.use(requireAdmin);

router.get('/', async (req, res) => {
  try {
    await fn.runOrderAutomation();
    const [[totals]] = await db.query(`
      SELECT
        (SELECT COUNT(*) FROM orders) AS totalOrders,
        (SELECT COUNT(*) FROM orders WHERE status='pending') AS pendingOrders,
        (SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()) AS todayOrders,
        (SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid') AS totalRevenue,
        (SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid') AS todayRevenue,
        (SELECT COUNT(*) FROM menu_items) AS totalMenuItems,
        (SELECT COUNT(*) FROM users) AS totalUsers,
        (SELECT COUNT(*) FROM reservations WHERE status='pending') AS pendingRevs,
        (SELECT COUNT(*) FROM reviews WHERE is_approved=0) AS pendingReviews
    `);

    const [recentOrders] = await db.query(`
      SELECT o.*, COUNT(oi.id) as item_count
      FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id
      GROUP BY o.id ORDER BY o.created_at DESC LIMIT 8
    `);

    const [salesByCategory] = await db.query(`
      SELECT c.name, SUM(oi.quantity) as qty_sold
      FROM order_items oi
      JOIN menu_items m ON oi.menu_item_id=m.id
      JOIN categories c ON m.category_id=c.id
      GROUP BY c.id ORDER BY qty_sold DESC
    `);

    res.render('admin/index', {
      adminTitle: 'Dashboard',
      ...totals, recentOrders, salesByCategory, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;
