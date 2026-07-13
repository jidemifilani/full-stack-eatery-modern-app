'use strict';
const nodemailer = require('nodemailer');
const fn = require('./functions');

function createTransport() {
  const host = process.env.SMTP_HOST || '';
  const port = parseInt(process.env.SMTP_PORT || '587');
  const user = process.env.SMTP_USER || '';
  const pass = process.env.SMTP_PASS || '';

  if (!host || !user) return null;

  return nodemailer.createTransport({
    host, port,
    secure: port === 465,
    auth: { user, pass },
  });
}

const BASE = () => process.env.BASE_URL || 'http://localhost:3000';

function baseTemplate(title, content, eateryName) {
  return `<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
  body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:0}
  .wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)}
  .header{background:linear-gradient(135deg,#e63946,#c1121f);padding:28px 32px;color:#fff}
  .header h1{margin:0;font-size:22px}
  .body{padding:28px 32px}
  .footer{background:#f9f9f9;padding:16px 32px;font-size:12px;color:#888;text-align:center;border-top:1px solid #eee}
  .btn{display:inline-block;background:#e63946;color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:bold;margin-top:16px}
  .status{display:inline-block;padding:6px 14px;border-radius:20px;font-weight:bold;font-size:13px}
  .table{width:100%;border-collapse:collapse;margin:12px 0}
  .table th{background:#f5f5f5;text-align:left;padding:8px 12px;font-size:13px}
  .table td{padding:8px 12px;border-bottom:1px solid #f0f0f0;font-size:13px}
  .total{font-size:16px;font-weight:bold;color:#e63946}
</style></head>
<body><div class="wrap">
  <div class="header"><h1>${eateryName}</h1><p style="margin:4px 0 0;opacity:.85">${title}</p></div>
  <div class="body">${content}</div>
  <div class="footer">You received this email because you placed an order at ${eateryName}. &copy; ${new Date().getFullYear()} ${eateryName}</div>
</div></body></html>`;
}

async function sendOrderConfirmation(order, items) {
  const transport = createTransport();
  if (!transport || !order.customer_email) return;

  const eateryName = (await fn.getAllSettings()).eatery_name || 'Akure Delight Eatery';
  const itemRows = items.map(i =>
    `<tr><td>${i.item_name}</td><td style="text-align:center">${i.quantity}</td><td style="text-align:right">${fn.price(i.subtotal)}</td></tr>`
  ).join('');

  const content = `
    <p>Hi <strong>${order.customer_name}</strong>,</p>
    <p>Thank you for your order! We have received it and will begin processing shortly.</p>
    <h3 style="margin:20px 0 8px">Order Details</h3>
    <p><strong>Order #:</strong> ${order.order_number}<br>
       <strong>Type:</strong> ${order.order_type.replace('_',' ')}<br>
       ${order.scheduled_at ? `<strong>Scheduled for:</strong> ${new Date(order.scheduled_at).toLocaleString('en-GB')}<br>` : ''}
    </p>
    <table class="table">
      <thead><tr><th>Item</th><th style="text-align:center">Qty</th><th style="text-align:right">Amount</th></tr></thead>
      <tbody>${itemRows}</tbody>
      <tfoot>
        <tr><td colspan="2">Subtotal</td><td style="text-align:right">${fn.price(order.subtotal)}</td></tr>
        ${parseFloat(order.delivery_fee)>0 ? `<tr><td colspan="2">Delivery Fee</td><td style="text-align:right">${fn.price(order.delivery_fee)}</td></tr>` : ''}
        ${parseFloat(order.discount)>0 ? `<tr><td colspan="2">Discount</td><td style="text-align:right">-${fn.price(order.discount)}</td></tr>` : ''}
        <tr><td colspan="2" class="total">Total</td><td style="text-align:right" class="total">${fn.price(order.total)}</td></tr>
      </tfoot>
    </table>
    <a href="${BASE()}/track-order?order=${order.order_number}" class="btn">Track Your Order</a>
  `;

  try {
    await transport.sendMail({
      from: `"${eateryName}" <${process.env.SMTP_USER}>`,
      to: order.customer_email,
      subject: `Order Confirmed — ${order.order_number}`,
      html: baseTemplate('Order Confirmation', content, eateryName),
    });
  } catch (e) { console.error('[Email] sendOrderConfirmation:', e.message); }
}

async function sendStatusUpdate(order, newStatus) {
  const transport = createTransport();
  if (!transport || !order.customer_email) return;

  const eateryName = (await fn.getAllSettings()).eatery_name || 'Akure Delight Eatery';

  const messages = {
    confirmed:  { subject: 'Your order is confirmed!', body: "Great news! We've confirmed your order and it's being prepared.", color: '#0d6efd' },
    preparing:  { subject: 'Your order is being prepared', body: 'Our chefs are working on your order right now. Sit tight!', color: '#fd7e14' },
    ready:      { subject: 'Your order is ready!', body: order.order_type === 'delivery' ? 'Your order is ready and on its way to you!' : 'Your order is ready for pickup!', color: '#198754' },
    delivered:  { subject: 'Order delivered — Enjoy!', body: 'Your order has been delivered. We hope you enjoy your meal!', color: '#198754' },
    cancelled:  { subject: 'Order cancelled', body: 'Your order has been cancelled. If you have questions, please contact us.', color: '#dc3545' },
  };

  const info = messages[newStatus];
  if (!info) return;

  const content = `
    <p>Hi <strong>${order.customer_name}</strong>,</p>
    <p>${info.body}</p>
    <p><strong>Order #:</strong> ${order.order_number}</p>
    <p><span class="status" style="background:${info.color}20;color:${info.color}">${newStatus.toUpperCase()}</span></p>
    <a href="${BASE()}/track-order?order=${order.order_number}" class="btn">Track Order</a>
  `;

  try {
    await transport.sendMail({
      from: `"${eateryName}" <${process.env.SMTP_USER}>`,
      to: order.customer_email,
      subject: `${info.subject} — ${order.order_number}`,
      html: baseTemplate('Order Update', content, eateryName),
    });
  } catch (e) { console.error('[Email] sendStatusUpdate:', e.message); }
}

module.exports = { sendOrderConfirmation, sendStatusUpdate };
