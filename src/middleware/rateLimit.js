function checkRateLimit(session, key, maxAttempts = 5, windowSecs = 300) {
  if (!session.rl) session.rl = {};
  const now = Math.floor(Date.now() / 1000);
  let entry = session.rl[key] || { count: 0, reset: now + windowSecs };
  if (now > entry.reset) entry = { count: 0, reset: now + windowSecs };
  if (entry.count >= maxAttempts) return false;
  entry.count++;
  session.rl[key] = entry;
  return true;
}

function resetRateLimit(session, key) {
  if (session.rl) delete session.rl[key];
}

function rateLimitRemaining(session, key) {
  const now = Math.floor(Date.now() / 1000);
  const entry = session.rl?.[key];
  if (!entry || now > entry.reset) return 0;
  return Math.max(0, entry.reset - now);
}

module.exports = { checkRateLimit, resetRateLimit, rateLimitRemaining };
