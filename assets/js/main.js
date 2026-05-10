/* Royal Dental Clinic — main.js */
'use strict';

/* ── Sidebar toggle (mobile) ───────────────────────────── */
const sidebar       = document.getElementById('sidebar');
const sidebarToggle = document.getElementById('sidebarToggle');

if (sidebarToggle && sidebar) {
  sidebarToggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
  });
  // close sidebar when clicking outside on mobile
  document.addEventListener('click', (e) => {
    if (window.innerWidth <= 768 &&
        sidebar.classList.contains('open') &&
        !sidebar.contains(e.target) &&
        e.target !== sidebarToggle) {
      sidebar.classList.remove('open');
    }
  });
}

/* ── Alert dismiss ─────────────────────────────────────── */
document.querySelectorAll('.alert-close').forEach(btn => {
  btn.addEventListener('click', () => {
    btn.closest('.alert').remove();
  });
});

/* ── Patient list — live search (client-side) ──────────── */
const patientSearch = document.getElementById('patientSearch');
const patientTable  = document.getElementById('patientTable');

if (patientSearch && patientTable) {
  patientSearch.addEventListener('input', function () {
    const q   = this.value.toLowerCase().trim();
    const rows = patientTable.querySelectorAll('tbody tr');
    let visible = 0;
    rows.forEach(row => {
      const text = row.textContent.toLowerCase();
      const match = !q || text.includes(q);
      row.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    const empty = document.getElementById('tableEmpty');
    if (empty) empty.style.display = visible === 0 ? '' : 'none';
  });
}

/* ── Patient select → fetch balance (payments page) ───── */
const patientSelect = document.getElementById('patientSelect');
const balanceBox    = document.getElementById('balanceBox');

if (patientSelect) {
  patientSelect.addEventListener('change', function () {
    const pid = this.value;
    if (!pid || !balanceBox) return;

    balanceBox.innerHTML = '<p style="padding:12px;color:#888">Loading balance…</p>';
    balanceBox.style.display = 'block';

    fetch(BASE_URL + 'api/get_patient_balance.php?patient_id=' + encodeURIComponent(pid))
      .then(r => r.json())
      .then(data => {
        const outstanding = parseFloat(data.outstanding);
        const balClass = outstanding > 0 ? 'outstanding' : 'clear-balance';
        const valColor = outstanding > 0 ? 'color:var(--danger)' : 'color:var(--success)';
        balanceBox.innerHTML = `
          <div class="balance-row">
            <span class="label">Total Treatment Cost</span>
            <span class="value">Rs. ${parseFloat(data.total_cost).toFixed(2)}</span>
          </div>
          <div class="balance-row">
            <span class="label">Total Paid</span>
            <span class="value text-success">Rs. ${parseFloat(data.total_paid).toFixed(2)}</span>
          </div>
          <div class="balance-row ${balClass}">
            <span class="label fw-bold">Outstanding Balance</span>
            <span class="value fw-bold" style="${valColor}">Rs. ${outstanding.toFixed(2)}</span>
          </div>`;
      })
      .catch(() => {
        balanceBox.innerHTML = '<p style="padding:12px;color:red">Could not load balance.</p>';
      });
  });
}

/* ── Appointment reminder button ───────────────────────── */
document.querySelectorAll('.reminder-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    const name = this.dataset.patient || 'Patient';
    this.textContent = '✓ Reminder Sent';
    this.classList.add('sent');
    this.disabled = true;

    const row = this.closest('tr');
    if (row) {
      const flash = document.createElement('div');
      flash.className = 'alert alert-success';
      flash.style.cssText = 'margin:6px 0;padding:8px 14px;font-size:13px;';
      flash.innerHTML = `<i class="fas fa-check-circle"></i> Reminder sent to <strong>${name}</strong> successfully.`;
      row.parentNode.insertBefore(flash, row.nextSibling.nextSibling || null);
      setTimeout(() => flash.remove(), 5000);
    }
  });
});

/* ── Auto-dismiss alerts after 6s ─────────────────────── */
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity .5s';
    alert.style.opacity = '0';
    setTimeout(() => alert.remove(), 500);
  }, 6000);
});

/* ── Confirm on dangerous actions ──────────────────────── */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

/* ── BASE_URL global (injected via PHP into pages) ─────── */
// window.BASE_URL is set by each PHP page via:
//   <script>const BASE_URL = '<?= BASE_URL ?>';</script>
