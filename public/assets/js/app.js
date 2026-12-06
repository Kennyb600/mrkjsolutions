/**
 * Lightweight client-side enhancements for MRKJ Solutions Help Desk.
 * 1. Bootstrap form validation (complements server-side validation).
 * 2. Live Fetch API polling on Dashboard & Support Queue so new tickets appear automatically.
 */
document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    const liveContainer = document.getElementById('live-tickets-container');
    if (!liveContainer) {
        return;
    }

    const feedUrl = liveContainer.getAttribute('data-live-feed');
    const ticketBase = liveContainer.getAttribute('data-ticket-base') || '';
    const cardCols = liveContainer.getAttribute('data-card-cols') || 'col-md-6';

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    const statusBadgeClass = (status) => {
        const map = {
            'Open': 'text-bg-primary',
            'In Progress': 'text-bg-warning',
            'Waiting on Client': 'text-bg-info',
            'Resolved': 'text-bg-success',
            'Closed': 'text-bg-secondary',
        };
        return map[status] || 'text-bg-light';
    };

    const priorityBadgeClass = (priority) => {
        const map = {
            'Low': 'badge-priority-low',
            'Medium': 'badge-priority-medium',
            'High': 'badge-priority-high',
            'Critical': 'badge-priority-critical',
        };
        return map[priority] || 'text-bg-secondary';
    };

    const truncateText = (text, maxLen) => {
        const str = text == null ? '' : String(text);
        return str.length > maxLen ? str.slice(0, maxLen - 3) + '...' : str;
    };

    const renderCards = (tickets) => {
        if (!Array.isArray(tickets) || tickets.length === 0) {
            return `
                <div class="card-clean empty-state">
                    <p class="h6 text-dark mb-1">No matching support tickets found</p>
                    <p class="small mb-0">New tickets will appear here automatically as soon as they are submitted.</p>
                </div>
            `;
        }

        const cardsHtml = tickets.map((t) => {
            const url = `${ticketBase}${encodeURIComponent(t.id)}`;
            const assigned = t.assigned_name ? escapeHtml(t.assigned_name) : 'Unassigned';
            const replies = Number(t.comment_count || 0);
            const snippet = escapeHtml(truncateText(t.description, 115));

            return `
                <div class="${escapeHtml(cardCols)}">
                    <div class="card-clean stat-card p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge text-bg-dark">${escapeHtml(t.reference)}</span>
                                <div class="d-flex gap-1">
                                    <span class="badge ${priorityBadgeClass(t.priority)}">${escapeHtml(t.priority)}</span>
                                    <span class="badge ${statusBadgeClass(t.status)}">${escapeHtml(t.status)}</span>
                                </div>
                            </div>
                            <h3 class="h6 fw-bold mb-2">
                                <a href="${url}" class="text-decoration-none text-dark">${escapeHtml(t.subject)}</a>
                            </h3>
                            <p class="small text-muted mb-3">${snippet}</p>
                        </div>
                        <div class="pt-3 border-top small">
                            <div class="d-flex justify-content-between text-muted mb-1">
                                <span class="fw-semibold text-dark">${escapeHtml(t.company_name)}</span>
                                <span>${escapeHtml(t.category)}</span>
                            </div>
                            <div class="d-flex justify-content-between text-muted mb-2">
                                <span>Owner: ${assigned}</span>
                                <span>${replies} replies</span>
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="${url}" class="btn btn-sm btn-outline-primary">Open Thread</a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        return `<div class="row g-3">${cardsHtml}</div>`;
    };

    let lastSignature = '';

    const pollTickets = async () => {
        if (document.visibilityState !== 'visible' || !feedUrl) {
            return;
        }

        try {
            const response = await fetch(feedUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            if (data.stats) {
                Object.keys(data.stats).forEach((key) => {
                    const el = document.querySelector(`[data-stat="${key}"]`);
                    if (el) {
                        el.textContent = String(data.stats[key]);
                    }
                });
            }

            const signature = JSON.stringify(data.tickets || []);
            if (lastSignature === '') {
                lastSignature = signature;
                return;
            }

            if (signature !== lastSignature) {
                lastSignature = signature;
                liveContainer.innerHTML = renderCards(data.tickets || []);
            }
        } catch (err) {
            // Silently ignore transient network hiccups during background polling
        }
    };

    // Initial baseline + poll every 5 seconds
    pollTickets();
    window.setInterval(pollTickets, 5000);
});
