// ============================================
// MAIRIE — APP.JS
// ============================================

// ── Sidebar toggle (mobile) ────────────────
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// Fermer sidebar en cliquant en dehors (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle  = document.querySelector('.sidebar-toggle');
    if (sidebar && toggle && window.innerWidth <= 900) {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    }
});

// ── Modals ─────────────────────────────────
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.remove('open');
        document.body.style.overflow = '';
    }
}

// Fermer modal en cliquant sur l'overlay
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
});

// Fermer avec Echap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(m => {
            m.classList.remove('open');
            document.body.style.overflow = '';
        });
    }
});

// ── Toasts ─────────────────────────────────
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
    const colors = { success: 'var(--success)', error: 'var(--danger)', info: 'var(--info)' };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <i class="fas ${icons[type]}" style="color:${colors[type]};font-size:1.1rem"></i>
        <span>${message}</span>
    `;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all .3s';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// ── Présences : toggle heures ──────────────
function toggleHours(sel, agId) {
    // Optionnel : désactiver heures si absent/congé
    const row = sel.closest('tr');
    if (!row) return;
    const inputs = row.querySelectorAll('input[type="time"]');
    const isPresent = ['Présent','Retard'].includes(sel.value);
    inputs.forEach(inp => {
        inp.style.opacity = isPresent ? '1' : '0.4';
    });
}

// ── Formatage nombres ──────────────────────
function formatNumber(n) {
    return new Intl.NumberFormat('fr-FR').format(n);
}

// ── Auto-dismiss alertes ──────────────────
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity .5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // Animation entrée des stat-cards
    document.querySelectorAll('.stat-card').forEach((card, i) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(16px)';
        setTimeout(() => {
            card.style.transition = 'all .4s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 60 * i);
    });

    // Nav active depuis URL
    const path = window.location.pathname.split('/').pop();
    document.querySelectorAll('.nav-item').forEach(item => {
        if (item.getAttribute('href') && item.getAttribute('href').includes(path)) {
            item.classList.add('active');
        }
    });
});

// ── Confirmation suppression universelle ──
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
        if (!confirm(this.dataset.confirm)) e.preventDefault();
    });
});

// ── Recherche tableau live ─────────────────
function liveSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;

    input.addEventListener('keyup', function() {
        const q = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
