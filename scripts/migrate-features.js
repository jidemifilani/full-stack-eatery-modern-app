'use strict';
require('dotenv').config();
const mysql = require('mysql2/promise');

async function run() {
  const db = await mysql.createConnection({
    host: process.env.DB_HOST || 'localhost',
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASS || 'root',
    database: process.env.DB_NAME || 'akure_eatery',
    multipleStatements: true,
  });

  const steps = [
    // ── Feature 1: Menu Add-ons ─────────────────────────────────
    [`CREATE TABLE IF NOT EXISTS menu_addons (
       id            INT PRIMARY KEY AUTO_INCREMENT,
       menu_item_id  INT NOT NULL,
       group_name    VARCHAR(100) NOT NULL DEFAULT 'Add-ons',
       name          VARCHAR(150) NOT NULL,
       price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
       is_required   TINYINT(1)   NOT NULL DEFAULT 0,
       is_active     TINYINT(1)   NOT NULL DEFAULT 1,
       display_order INT          NOT NULL DEFAULT 0,
       FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
     )`, 'menu_addons table'],

    [`CREATE TABLE IF NOT EXISTS order_item_addons (
       id          INT PRIMARY KEY AUTO_INCREMENT,
       order_item_id INT NOT NULL,
       addon_id    INT NULL,
       addon_name  VARCHAR(150) NOT NULL,
       addon_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
       FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE
     )`, 'order_item_addons table'],

    // ── Feature 2: Loyalty Points ───────────────────────────────
    [`ALTER TABLE users ADD COLUMN loyalty_points INT NOT NULL DEFAULT 0`,
     'users.loyalty_points column'],

    [`CREATE TABLE IF NOT EXISTS loyalty_transactions (
       id          INT PRIMARY KEY AUTO_INCREMENT,
       user_id     INT NOT NULL,
       points      INT NOT NULL,
       type        ENUM('earn','redeem','adjust') NOT NULL,
       description VARCHAR(255),
       order_id    INT NULL,
       created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
     )`, 'loyalty_transactions table'],

    // ── Feature 3: Scheduled Ordering ──────────────────────────
    [`ALTER TABLE orders ADD COLUMN scheduled_at DATETIME NULL`,
     'orders.scheduled_at column'],

    // ── Feature 5: Live Delivery Tracking ──────────────────────
    [`CREATE TABLE IF NOT EXISTS driver_locations (
       id           INT PRIMARY KEY AUTO_INCREMENT,
       order_id     INT NOT NULL,
       driver_name  VARCHAR(150),
       driver_phone VARCHAR(20),
       lat          DECIMAL(10,8) NULL,
       lng          DECIMAL(11,8) NULL,
       updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
       UNIQUE KEY uq_order (order_id),
       FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
     )`, 'driver_locations table'],

    // ── Feature 7: Inventory / Stock ───────────────────────────
    [`ALTER TABLE menu_items ADD COLUMN stock_qty INT NULL DEFAULT NULL`,
     'menu_items.stock_qty column'],

    // ── Feature 8: Favourites ───────────────────────────────────
    [`CREATE TABLE IF NOT EXISTS user_favourites (
       id           INT PRIMARY KEY AUTO_INCREMENT,
       user_id      INT NOT NULL,
       menu_item_id INT NOT NULL,
       created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       UNIQUE KEY uq_fav (user_id, menu_item_id),
       FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
       FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
     )`, 'user_favourites table'],

    // ── Feature 10: PWA Push Subscriptions ─────────────────────
    [`CREATE TABLE IF NOT EXISTS push_subscriptions (
       id         INT PRIMARY KEY AUTO_INCREMENT,
       user_id    INT NULL,
       endpoint   TEXT NOT NULL,
       p256dh     VARCHAR(512) NOT NULL,
       auth_key   VARCHAR(255) NOT NULL,
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
     )`, 'push_subscriptions table'],
  ];

  console.log('Running feature migrations…\n');
  for (const [sql, label] of steps) {
    try {
      await db.execute(sql);
      console.log(`  ✓  ${label}`);
    } catch (e) {
      console.error(`  ✗  ${label}: ${e.message}`);
    }
  }

  await db.end();
  console.log('\nMigration complete.');
}

run().catch(e => { console.error(e); process.exit(1); });
