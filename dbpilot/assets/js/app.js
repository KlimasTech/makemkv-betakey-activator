'use strict';

// ── Modal helpers ──────────────────────────────────────
function openModal(id) {
  document.getElementById(id)?.classList.add('open');
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-backdrop')) {
    e.target.classList.remove('open');
  }
});

// ── Tabs ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
      const group = tab.closest('.tabs');
      const target = tab.dataset.target;
      group.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      const parent = tab.closest('.card, .tab-wrap') || document.body;
      parent.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
      document.getElementById(target)?.classList.add('active');
    });
  });

  // Upload zone drag-over
  document.querySelectorAll('.upload-zone').forEach(zone => {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('drag-over');
      const input = zone.querySelector('input[type=file]') || document.getElementById(zone.dataset.input);
      if (input && e.dataTransfer.files.length) {
        const dt = new DataTransfer();
        dt.items.add(e.dataTransfer.files[0]);
        input.files = dt.files;
        zone.querySelector('.upload-filename').textContent = e.dataTransfer.files[0].name;
      }
    });
    const input = zone.querySelector('input[type=file]');
    if (input) {
      input.addEventListener('change', () => {
        zone.querySelector('.upload-filename').textContent = input.files[0]?.name || '';
      });
    }
    zone.addEventListener('click', e => {
      if (e.target.tagName !== 'INPUT') zone.querySelector('input[type=file]')?.click();
    });
  });

  // Auto-dismiss alerts
  document.querySelectorAll('.alert[data-auto-close]').forEach(el => {
    setTimeout(() => el.remove(), parseInt(el.dataset.autoClose) || 4000);
  });

  // Confirm delete
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // Host test connection
  document.querySelectorAll('.btn-test-host').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.id;
      const badge = document.getElementById(`status-${id}`);
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span>';
      try {
        const r = await fetch(`api/hosts.php?action=test&id=${id}`);
        const d = await r.json();
        if (badge) {
          if (d.ok) {
            badge.className = 'badge badge-success';
            badge.textContent = d.version ?? 'Online';
          } else {
            badge.className = 'badge badge-danger';
            badge.textContent = 'Offline';
            badge.title = d.error;
          }
        }
      } catch (err) {
        if (badge) { badge.className = 'badge badge-danger'; badge.textContent = 'Error'; }
      }
      btn.disabled = false;
      btn.innerHTML = 'Test';
    });
  });

  // Live backup progress polling
  const jobProgress = document.getElementById('job-progress');
  if (jobProgress) {
    const jobId = jobProgress.dataset.job;
    const poll = setInterval(async () => {
      const r = await fetch(`api/backup.php?action=status&job=${jobId}`);
      const d = await r.json();
      jobProgress.querySelector('.progress-bar').style.width = d.pct + '%';
      if (d.done) { clearInterval(poll); location.reload(); }
    }, 1500);
  }

  // Copy-to-clipboard
  document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', () => {
      navigator.clipboard.writeText(btn.dataset.copy).then(() => {
        const orig = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(() => btn.textContent = orig, 1500);
      });
    });
  });
});

// ── Flash message ──────────────────────────────────────
function showFlash(msg, type = 'info') {
  const div = document.createElement('div');
  div.className = `alert alert-${type}`;
  div.setAttribute('data-auto-close', '4000');
  div.textContent = msg;
  document.querySelector('.content')?.prepend(div);
  setTimeout(() => div.remove(), 4000);
}

// ── Format bytes ──────────────────────────────────────
function formatBytes(b) {
  if (b < 1024) return b + ' B';
  if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
  if (b < 1073741824) return (b/1048576).toFixed(1) + ' MB';
  return (b/1073741824).toFixed(2) + ' GB';
}
