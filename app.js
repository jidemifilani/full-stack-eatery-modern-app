require('dotenv').config();
const express      = require('express');
const session      = require('express-session');
const flash        = require('connect-flash');
const helmet       = require('helmet');
const path         = require('path');
const fn           = require('./src/helpers/functions');

const app = express();

// ── View engine ───────────────────────────────────────────────────
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// ── Static files ──────────────────────────────────────────────────
app.use('/assets',  express.static(path.join(__dirname, 'assets')));
app.use('/uploads', express.static(path.join(__dirname, 'uploads')));

// ── Body parsers ──────────────────────────────────────────────────
app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// ── Security headers (helmet) ─────────────────────────────────────
app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      defaultSrc:  ["'self'"],
      scriptSrc:   ["'self'", "'unsafe-inline'", "https://cdn.jsdelivr.net", "https://js.paystack.co"],
      styleSrc:    ["'self'", "'unsafe-inline'", "https://cdn.jsdelivr.net", "https://fonts.googleapis.com"],
      fontSrc:     ["'self'", "https://cdn.jsdelivr.net", "https://fonts.gstatic.com"],
      imgSrc:      ["'self'", "data:", "https://tile.openstreetmap.org", "https://*.tile.openstreetmap.org"],
      connectSrc:  ["'self'", "https://api.paystack.co"],
      frameSrc:    ["https://js.paystack.co"],
    },
  },
  frameguard:          { action: 'sameorigin' },
  referrerPolicy:      { policy: 'strict-origin-when-cross-origin' },
  permittedCrossDomainPolicies: false,
  permissionsPolicy:   { policy: { geolocation: [], camera: [], microphone: [] } },
}));

// ── Sessions ──────────────────────────────────────────────────────
app.set('trust proxy', 1);
app.use(session({
  secret:            process.env.SESSION_SECRET || 'fallback_secret',
  resave:            false,
  saveUninitialized: false,
  cookie: {
    httpOnly: true,
    sameSite: 'lax',
    secure:   process.env.NODE_ENV === 'production',
    maxAge:   24 * 60 * 60 * 1000,  // 24h
  },
}));

// ── Flash messages ────────────────────────────────────────────────
app.use(flash());

// ── Global template locals ────────────────────────────────────────
app.use(async (req, res, next) => {
  res.locals.BASE_URL  = process.env.BASE_URL || 'http://localhost:3000';
  res.locals.CURRENCY  = process.env.CURRENCY || '₦';
  res.locals.session   = req.session;
  res.locals.flash     = req.flash();
  res.locals.csrfToken = () => {
    if (!req.session.csrf_token) {
      req.session.csrf_token = require('crypto').randomBytes(32).toString('hex');
    }
    return req.session.csrf_token;
  };
  res.locals.fn        = fn;
  try {
    const [s, logo, navCategories] = await Promise.all([
      fn.getAllSettings(),
      fn.logoImage(),
      fn.getCategories(),
    ]);
    res.locals.s             = s;
    res.locals.logo          = logo;
    res.locals.navCategories = navCategories;
    res.locals.cartCount     = fn.cartCount(req.session);
  } catch {
    res.locals.s             = {};
    res.locals.logo          = null;
    res.locals.navCategories = [];
    res.locals.cartCount     = 0;
  }
  next();
});

// ── Routes ────────────────────────────────────────────────────────
app.use('/',         require('./src/routes/public'));
app.use('/',         require('./src/routes/auth'));
app.use('/',         require('./src/routes/cart'));
app.use('/',         require('./src/routes/favourites'));
app.use('/api',      require('./src/routes/api'));
app.use('/admin',              require('./src/routes/admin/auth'));
app.use('/admin',              require('./src/routes/admin/index'));
app.use('/admin/orders',       require('./src/routes/admin/orders'));
app.use('/admin/menu',         require('./src/routes/admin/menu'));
app.use('/admin/categories',   require('./src/routes/admin/categories'));
app.use('/admin/settings',     require('./src/routes/admin/settings'));
app.use('/admin/reviews',      require('./src/routes/admin/reviews'));
app.use('/admin/reservations', require('./src/routes/admin/reservations'));
app.use('/admin/qr-codes',     require('./src/routes/admin/qr-codes'));
app.use('/admin/inventory',    require('./src/routes/admin/inventory'));
app.use('/admin/reports',      require('./src/routes/admin/reports'));
app.use('/admin/addons',       require('./src/routes/admin/addons'));
app.use('/admin/staff',        require('./src/routes/admin/staff'));
app.use('/chef',               require('./src/routes/chef/auth'));
app.use('/chef',               require('./src/routes/chef/index'));
app.use('/',                   require('./src/routes/driver-location'));
app.use('/',                   require('./src/routes/loyalty'));

// ── Service Worker (PWA) ──────────────────────────────────────────
app.get('/sw.js', (req, res) => {
  res.set('Content-Type', 'application/javascript');
  res.sendFile(path.join(__dirname, 'assets', 'js', 'sw.js'));
});
app.get('/manifest.json', (req, res) => {
  res.sendFile(path.join(__dirname, 'assets', 'manifest.json'));
});

// ── 404 ───────────────────────────────────────────────────────────
app.use((req, res) => {
  res.status(404).render('404', { pageTitle: 'Page Not Found' });
});

// ── Error handler ─────────────────────────────────────────────────
app.use((err, req, res, _next) => {
  console.error(err);
  res.status(500).send('An error occurred. Please try again.');
});

// ── Start ─────────────────────────────────────────────────────────
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Akure Eatery running → http://localhost:${PORT}`);
});
