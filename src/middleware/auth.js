const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

function requireLogin(req, res, next) {
  if (req.session.user_id) return next();
  res.redirect(BASE_URL() + '/login?redirect=' + encodeURIComponent(req.originalUrl));
}

function requireAdmin(req, res, next) {
  if (req.session.admin_id) return next();
  res.redirect(BASE_URL() + '/admin/login');
}

function requireChef(req, res, next) {
  if (req.session.chef_id) return next();
  res.redirect((process.env.BASE_URL || 'http://localhost:3000') + '/chef/login');
}

function isLoggedIn(session) { return !!session.user_id; }
function isAdminLoggedIn(session) { return !!session.admin_id; }

module.exports = { requireLogin, requireAdmin, requireChef, isLoggedIn, isAdminLoggedIn };
