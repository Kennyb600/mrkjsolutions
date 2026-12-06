/**
 * Lightweight client-side enhancements for MRKJ Solutions Help Desk.
 * 1. Bootstrap form validation (complements server-side validation).
 * 2. Live Fetch API auto-sync across Dashboard, Ticket Queue, Ticket Thread, and Activity Log.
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

    const markSynced = () => {
        const badge = document.getElementById('live-sync-badge');
        if (badge) {
            const now = new Date();
            badge.textContent = `Live · ${now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`;
        }
    };

    // 1. Live Dashboard & Ticket Queue Polling
    const liveContainer = document.getElementById('live-tickets-container');
    if (liveContainer) {
        const feedUrl = liveContainer.getAttribute('data-live-feed');
        const ticketBase = liveContainer.getAttribute('data-ticket-base') || '';
        const cardCols = liveContainer.getAttribute('data-card-cols') || 'col-md-6';
        let lastSignature = '';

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

        const pollTickets = async () => {
            if (document.visibilityState !== 'visible' || !feedUrl) {
                return;
            }
            try {
                const response = await fetch(feedUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store',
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

                markSynced();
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
                // Ignore transient network errors
            }
        };

        pollTickets();
        window.setInterval(pollTickets, 3000);
    }

    // 2. Live Ticket Detail & Conversation Thread Polling
    const detailRoot = document.getElementById('live-ticket-detail');
    if (detailRoot) {
        const detailUrl = detailRoot.getAttribute('data-live-detail');
        let lastDetailSig = '';

        const renderComments = (comments) => {
            if (!Array.isArray(comments) || comments.length === 0) {
                return '<p class="small text-muted mb-0">No replies yet. Start the conversation below to share updates or ask questions.</p>';
            }

            const items = comments.map((c) => {
                const isStaff = (c.author_role === 'admin' || c.author_role === 'technician');
                const roleBadge = c.author_role === 'admin'
                    ? 'Help Desk Admin'
                    : (c.author_role === 'technician' ? 'Technician' : c.author_company);

                return `
                    <div class="p-3 rounded border ${isStaff ? 'bg-light border-primary-subtle' : 'bg-white'}">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <div class="small fw-semibold">
                                ${escapeHtml(c.author_name)}
                                <span class="badge ${isStaff ? 'text-bg-primary' : 'text-bg-secondary'} ms-1">${escapeHtml(roleBadge)}</span>
                            </div>
                            <span class="small text-muted">${escapeHtml(c.created_at)}</span>
                        </div>
                        <p class="small mb-0" style="white-space: pre-line;">${escapeHtml(c.message)}</p>
                    </div>
                `;
            }).join('');

            return `<div class="d-flex flex-column gap-3">${items}</div>`;
        };

        const pollDetail = async () => {
            if (document.visibilityState !== 'visible' || !detailUrl) {
                return;
            }
            try {
                const response = await fetch(detailUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) {
                    return;
                }
                const data = await response.json();
                markSynced();

                const sig = JSON.stringify(data);
                if (lastDetailSig === '') {
                    lastDetailSig = sig;
                    return;
                }
                if (sig === lastDetailSig) {
                    return;
                }
                lastDetailSig = sig;

                const t = data.ticket;
                if (t) {
                    const statusBadge = document.getElementById('detail-status-badge');
                    if (statusBadge) {
                        statusBadge.className = `badge ${statusBadgeClass(t.status)}`;
                        statusBadge.textContent = t.status;
                    }
                    const priorityBadge = document.getElementById('detail-priority-badge');
                    if (priorityBadge) {
                        priorityBadge.className = `badge ${priorityBadgeClass(t.priority)}`;
                        priorityBadge.textContent = `${t.priority} Priority`;
                    }
                    const mapText = {
                        'detail-progress-status': t.status,
                        'detail-progress-assigned': t.assigned_name || 'Pending Assignment',
                        'detail-meta-category': t.category,
                        'detail-meta-assigned': t.assigned_name || 'Unassigned',
                        'detail-meta-updated': t.updated_at,
                    };
                    Object.keys(mapText).forEach((id) => {
                        const el = document.getElementById(id);
                        if (el) {
                            el.textContent = mapText[id];
                        }
                    });
                    const resCard = document.getElementById('detail-resolution-card');
                    const resText = document.getElementById('detail-resolution-text');
                    if (resCard && resText) {
                        if (t.resolution_note && t.resolution_note.trim() !== '') {
                            resText.textContent = t.resolution_note;
                            resCard.classList.remove('d-none');
                        } else {
                            resCard.classList.add('d-none');
                        }
                    }
                }

                const countEl = document.getElementById('detail-comment-count');
                const listEl = document.getElementById('detail-comments-list');
                if (countEl && listEl && Array.isArray(data.comments)) {
                    countEl.textContent = String(data.comments.length);
                    listEl.innerHTML = renderComments(data.comments);
                }
            } catch (err) {
                // Ignore transient network errors
            }
        };

        pollDetail();
        window.setInterval(pollDetail, 3000);
    }

    // 3. Live Admin Activity Log Polling
    const logRoot = document.getElementById('live-activity-log');
    if (logRoot) {
        const logUrl = logRoot.getAttribute('data-live-log');
        const tbody = document.getElementById('live-activity-tbody');
        let lastLogSig = '';

        const pollLogs = async () => {
            if (document.visibilityState !== 'visible' || !logUrl || !tbody) {
                return;
            }
            try {
                const response = await fetch(logUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) {
                    return;
                }
                const data = await response.json();
                markSynced();

                const sig = JSON.stringify(data.logs || []);
                if (lastLogSig === '') {
                    lastLogSig = sig;
                    return;
                }
                if (sig === lastLogSig) {
                    return;
                }
                lastLogSig = sig;

                tbody.innerHTML = (data.logs || []).map((entry) => {
                    const userHtml = entry.user_name
                        ? `<div class="fw-medium text-dark">${escapeHtml(entry.user_name)}</div><div class="small text-muted">${escapeHtml(entry.user_email)}</div>`
                        : '<span class="text-muted small">Guest / System</span>';

                    return `
                        <tr>
                            <td class="ps-4 small text-muted text-nowrap">${escapeHtml(entry.created_at)}</td>
                            <td>${userHtml}</td>
                            <td><span class="badge text-bg-dark">${escapeHtml(entry.action)}</span></td>
                            <td class="small">${escapeHtml(entry.details)}</td>
                            <td class="pe-4 small text-muted text-nowrap">${escapeHtml(entry.ip_address || '-')}</td>
                        </tr>
                    `;
                }).join('');
            } catch (err) {
                // Ignore transient network errors
            }
        };

        pollLogs();
        window.setInterval(pollLogs, 4000);
    }
});
