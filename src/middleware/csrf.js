const crypto = require('crypto');

function csrfToken(session) {
  if (!session.csrf_token) {
    session.csrf_token = crypto.randomBytes(32).toString('hex');
  }
  return session.csrf_token;
}

function csrfField(session) {
  return `<input type="hidden" name="csrf_token" value="${csrfToken(session)}">`;
}

function verifyCsrf(req, res, next) {
  if (req.method !== 'POST') return next();
  const provided = req.body.csrf_token || req.headers['x-csrf-token'] || '';
  const expected = req.session.csrf_token || '';
  if (!provided || !expected || provided.length !== expected.length) {
    return res.status(403).send('Invalid request token. Please go back and try again.');
  }
  try {
    if (!crypto.timingSafeEqual(Buffer.from(provided), Buffer.from(expected))) {
      return res.status(403).send('Invalid request token. Please go back and try again.');
    }
  } catch {
    return res.status(403).send('Invalid request token. Please go back and try again.');
  }
  next();
}

// Middleware that adds csrf helpers to res.locals
function csrfMiddleware(req, res, next) {
  res.locals.csrfToken = () => csrfToken(req.session);
  res.locals.csrfField = () => csrfField(req.session);
  next();
}

module.exports = { csrfToken, csrfField, verifyCsrf, csrfMiddleware };
