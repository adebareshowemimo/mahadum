(() => {
  const button = document.getElementById('future-pay');
  if (!button) return;
  const status = document.getElementById('future-status');
  const token = localStorage.getItem('mahadum.token');
  if (!token) { document.getElementById('future-auth').hidden = false; return; }
  button.hidden = false;
  const headers = { Authorization: `Bearer ${token}`, Accept: 'application/json', 'Content-Type': 'application/json' };
  const params = new URLSearchParams(location.search);
  const purchaseId = params.get('purchase');
  async function readResult(id) {
    const response = await fetch(`/api/v1/future-language-purchases/${encodeURIComponent(id)}/confirm`, { method: 'POST', headers });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || result.error?.message || 'Payment status could not be checked.');
    const purchase = result.data;
    status.textContent = purchase.status === 'paid'
      ? `Payment confirmed. Your month started ${new Date(purchase.access_starts_at).toLocaleDateString()} and ends ${new Date(purchase.access_ends_at).toLocaleDateString()}. Your vote has been counted.`
      : 'Payment is not confirmed yet. Your vote has not been counted. If you paid, refresh this page shortly.';
    if (purchase.status === 'paid') button.hidden = true;
  }
  if (purchaseId && /^\d+$/.test(purchaseId)) readResult(purchaseId).catch(error => { status.textContent = error.message; });
  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Opening secure checkout…';
    try {
      const response = await fetch(`/api/v1/future-languages/${encodeURIComponent(button.dataset.slug)}/checkout`, { method: 'POST', headers, body: '{}' });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || result.error?.message || 'Checkout could not open. No payment was taken.');
      if (result.data.status === 'paid') { await readResult(result.data.id); return; }
      if (!result.data.checkout_url) throw new Error('Checkout is unavailable. No payment was taken.');
      location.assign(result.data.checkout_url);
    } catch (error) {
      status.textContent = error.message || 'Checkout could not open. Please try again.';
      button.disabled = false;
    }
  });
})();
