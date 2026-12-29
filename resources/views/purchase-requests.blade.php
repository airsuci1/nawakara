<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enterprise Purchase Request System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex">
    <!-- Left Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <div class="p-5 border-b border-slate-800">
                <p class="text-[11px] uppercase tracking-wider text-indigo-400 font-semibold">Nawakara &bull; TA-PRS</p>
                <h1 class="text-lg font-bold text-white mt-0.5">Purchase Request</h1>
            </div>

            <nav class="p-3 space-y-1" id="sidebarNav">
                <button data-filter="all" onclick="setFilter('all')" class="nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium bg-indigo-600 text-white">
                    <span>All Requests</span>
                    <span id="count-all" class="text-xs px-2 py-0.5 rounded-full bg-white/20">0</span>
                </button>
                <button data-filter="draft" onclick="setFilter('draft')" class="nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800">
                    <span>Drafts</span>
                    <span id="count-draft" class="text-xs px-2 py-0.5 rounded-full bg-slate-800">0</span>
                </button>
                <button data-filter="submitted" onclick="setFilter('submitted')" class="nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800">
                    <span>Pending Approval</span>
                    <span id="count-submitted" class="text-xs px-2 py-0.5 rounded-full bg-slate-800">0</span>
                </button>
                <button data-filter="completed" onclick="setFilter('completed')" class="nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800">
                    <span>Completed</span>
                    <span id="count-completed" class="text-xs px-2 py-0.5 rounded-full bg-slate-800">0</span>
                </button>
                <div class="pt-3 mt-3 border-t border-slate-800">
                    <button data-filter="audit" onclick="showAuditTrail()" class="nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800">
                        <span>Audit Trail</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-400">LOG</span>
                    </button>
                </div>
            </nav>
        </div>

        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ $currentUser->name }}</p>
                    <span class="inline-block mt-0.5 px-2 py-0.5 text-[10px] font-semibold uppercase rounded bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                        {{ $currentUser->role }}
                    </span>
                </div>
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium rounded-lg transition">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="pageTitle" class="text-xl font-bold text-slate-900">All Purchase Requests</h2>
                <p class="text-xs text-slate-500">Server-side validation, optimistic locking (version), &amp; atomic audit history.</p>
            </div>
            <button onclick="openCreateModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                + New Purchase Request
            </button>
        </header>

        <main class="p-6 flex-1 space-y-6 overflow-y-auto">
            <!-- Data Table -->
            <div id="prTableCard" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Request #</th>
                                <th class="py-3 px-4">Title</th>
                                <th class="py-3 px-4">Requester</th>
                                <th class="py-3 px-4 text-center">Items</th>
                                <th class="py-3 px-4 text-right">Grand Total</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Ver</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="prTableBody" class="divide-y divide-slate-100">
                            <tr><td colspan="8" class="py-8 text-center text-slate-400">Loading purchase requests...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Audit Trail Table -->
            <div id="auditTableCard" class="hidden bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Timestamp</th>
                                <th class="py-3 px-4">Request #</th>
                                <th class="py-3 px-4">Action</th>
                                <th class="py-3 px-4">Actor</th>
                                <th class="py-3 px-4">Role</th>
                                <th class="py-3 px-4">Comment</th>
                            </tr>
                        </thead>
                        <tbody id="auditTableBody" class="divide-y divide-slate-100">
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">Loading audit trail...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- API Response Console -->
            <div class="bg-slate-900 text-slate-100 rounded-xl p-4 font-mono text-xs">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span>API &mdash; Latest Server Response</span>
                    <span id="apiStatusCode" class="px-2 py-0.5 rounded bg-slate-800">READY</span>
                </div>
                <pre id="apiConsole" class="overflow-x-auto whitespace-pre-wrap text-emerald-300">Ready.</pre>
            </div>
        </main>
    </div>

    <!-- Modal: Create / Edit Purchase Request -->
    <div id="formModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="formModalTitle" class="text-lg font-bold text-slate-900">New Purchase Request</h3>
                <button onclick="closeModal('formModal')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4">
                <div>
                    <label for="modalTitle" class="block text-sm font-medium text-slate-700 mb-1">Title / Purpose</label>
                    <input id="modalTitle" type="text" placeholder="e.g. IT Equipment Q1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2 pr-2">Item</th>
                                <th class="py-2 px-2 w-24">Qty</th>
                                <th class="py-2 px-2 w-40">Unit Price (IDR)</th>
                                <th class="py-2 px-2 text-right w-36">Line Total</th>
                                <th class="py-2 pl-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="modalItemsBody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <button type="button" onclick="addModalItem()" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Add Item</button>
                    <div class="text-right">
                        <span class="text-xs text-slate-500 uppercase mr-2">Estimated Total:</span>
                        <span id="modalGrandTotal" class="text-lg font-bold text-slate-900">Rp 0</span>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 rounded-b-2xl flex justify-end gap-2">
                <button type="button" onclick="closeModal('formModal')" class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 rounded-lg transition">Cancel</button>
                <button type="button" onclick="saveFormModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition">Save Draft</button>
            </div>
        </div>
    </div>

    <!-- Modal: Approval / Rejection -->
    <div id="approvalModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="approvalModalTitle" class="text-lg font-bold text-slate-900">Review Purchase Request</h3>
                <button onclick="closeModal('approvalModal')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>
            <div class="p-6 space-y-4">
                <div id="approvalSummary" class="bg-slate-50 rounded-lg p-3 text-sm border border-slate-200"></div>
                <div>
                    <label for="approvalComment" class="block text-sm font-medium text-slate-700 mb-1">Comment / Rejection Reason</label>
                    <textarea id="approvalComment" rows="3" placeholder="Optional for approve, required for reject..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input id="approvalSimulateFailure" type="checkbox" class="rounded border-slate-300 text-indigo-600">
                    Simulate history write failure (test transaction rollback)
                </label>
            </div>
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 rounded-b-2xl flex justify-end gap-2">
                <button type="button" onclick="closeModal('approvalModal')" class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 rounded-lg transition">Cancel</button>
                <button type="button" onclick="submitDecision('reject')" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg transition">Reject</button>
                <button type="button" onclick="submitDecision('approve')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition">Approve</button>
            </div>
        </div>
    </div>

    <!-- Modal: Detail & History -->
    <div id="detailModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="detailModalTitle" class="text-lg font-bold text-slate-900">Purchase Request Detail</h3>
                <button onclick="closeModal('detailModal')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>
            <div id="detailModalBody" class="p-6 overflow-y-auto space-y-5"></div>
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 rounded-b-2xl flex justify-end">
                <button type="button" onclick="closeModal('detailModal')" class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 rounded-lg transition">Close</button>
            </div>
        </div>
    </div>

    <script>
        const state = {
            requests: [],
            filter: 'all',
            editingId: null,
            editingVersion: null,
            modalItems: [],
            approvalPr: null,
        };

        const el = (id) => document.getElementById(id);
        const formatIdr = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

        const statusColors = {
            draft: 'bg-slate-100 text-slate-700',
            submitted: 'bg-amber-100 text-amber-800',
            approved: 'bg-emerald-100 text-emerald-800',
            rejected: 'bg-rose-100 text-rose-800',
        };

        async function api(url, options = {}) {
            const headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                ...(options.headers || {}),
            };
            const res = await fetch(url, { ...options, headers });
            const data = await res.json().catch(() => ({}));
            el('apiStatusCode').textContent = `HTTP ${res.status}`;
            el('apiConsole').textContent = JSON.stringify(data, null, 2);
            el('apiConsole').className = res.ok
                ? 'overflow-x-auto whitespace-pre-wrap text-emerald-300'
                : 'overflow-x-auto whitespace-pre-wrap text-rose-300';
            if (!res.ok) throw { status: res.status, data };
            return data;
        }

        function openModal(id) { el(id).classList.remove('hidden'); }
        function closeModal(id) { el(id).classList.add('hidden'); }

        function setFilter(filter) {
            state.filter = filter;
            el('prTableCard').classList.remove('hidden');
            el('auditTableCard').classList.add('hidden');
            const titles = {
                all: 'All Purchase Requests',
                draft: 'Draft Requests',
                submitted: 'Pending Approval',
                completed: 'Completed Requests',
            };
            el('pageTitle').textContent = titles[filter] || 'Purchase Requests';
            document.querySelectorAll('.nav-btn').forEach(btn => {
                const active = btn.dataset.filter === filter;
                btn.className = active
                    ? 'nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium bg-indigo-600 text-white'
                    : 'nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800';
            });
            renderTable();
        }

        async function showAuditTrail() {
            state.filter = 'audit';
            el('prTableCard').classList.add('hidden');
            el('auditTableCard').classList.remove('hidden');
            el('pageTitle').textContent = 'Audit Trail';
            document.querySelectorAll('.nav-btn').forEach(btn => {
                const active = btn.dataset.filter === 'audit';
                btn.className = active
                    ? 'nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium bg-indigo-600 text-white'
                    : 'nav-btn w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800';
            });
            const res = await api('/api/audit-trails');
            const tbody = el('auditTableBody');
            if (!res.data.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400">No audit logs yet.</td></tr>';
                return;
            }
            tbody.innerHTML = res.data.map(log => `
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3 px-4 text-xs text-slate-500 whitespace-nowrap">${new Date(log.created_at).toLocaleString('id-ID')}</td>
                    <td class="py-3 px-4 font-semibold text-slate-900">${log.purchase_request?.request_number || '-'}</td>
                    <td class="py-3 px-4 font-medium capitalize text-indigo-700">${log.action}</td>
                    <td class="py-3 px-4 text-slate-700">${log.actor?.name || 'System'}</td>
                    <td class="py-3 px-4 text-xs uppercase text-slate-500">${log.actor?.role || '-'}</td>
                    <td class="py-3 px-4 text-slate-600">${log.comment || '-'}</td>
                </tr>
            `).join('');
        }

        async function loadRequests() {
            const res = await api('/api/purchase-requests');
            state.requests = res.data;
            updateCounts();
            renderTable();
        }

        function updateCounts() {
            el('count-all').textContent = state.requests.length;
            el('count-draft').textContent = state.requests.filter(r => r.status === 'draft').length;
            el('count-submitted').textContent = state.requests.filter(r => r.status === 'submitted').length;
            el('count-completed').textContent = state.requests.filter(r => ['approved', 'rejected'].includes(r.status)).length;
        }

        function renderTable() {
            const tbody = el('prTableBody');
            const filtered = state.requests.filter(r => {
                if (state.filter === 'all') return true;
                if (state.filter === 'completed') return ['approved', 'rejected'].includes(r.status);
                return r.status === state.filter;
            });

            if (!filtered.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-slate-400">No purchase requests found.</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map(pr => `
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3 px-4 font-semibold text-slate-900">${pr.request_number}</td>
                    <td class="py-3 px-4 text-slate-700">${pr.title || '-'}</td>
                    <td class="py-3 px-4 text-slate-600">${pr.requester?.name || '-'}</td>
                    <td class="py-3 px-4 text-center text-slate-600">${pr.items_count ?? 0}</td>
                    <td class="py-3 px-4 text-right font-semibold text-slate-900">${formatIdr(pr.grand_total)}</td>
                    <td class="py-3 px-4 text-center">
                        <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full uppercase ${statusColors[pr.status] || ''}">${pr.status}</span>
                    </td>
                    <td class="py-3 px-4 text-center text-xs text-slate-500">v${pr.version || 1}</td>
                    <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                        <button onclick="openDetailModal(${pr.id})" class="px-2.5 py-1 text-xs font-medium rounded border border-slate-300 text-slate-700 hover:bg-slate-100">Detail</button>
                        <button onclick="openEditModal(${pr.id})" class="px-2.5 py-1 text-xs font-medium rounded border border-indigo-300 text-indigo-700 hover:bg-indigo-50">Edit</button>
                        <button onclick="submitPr(${pr.id}, ${pr.version || 1})" class="px-2.5 py-1 text-xs font-medium rounded bg-indigo-600 text-white hover:bg-indigo-700">Submit</button>
                        <button onclick="openApprovalModal(${pr.id})" class="px-2.5 py-1 text-xs font-medium rounded bg-emerald-600 text-white hover:bg-emerald-700">Approve / Reject</button>
                    </td>
                </tr>
            `).join('');
        }

        // Create / Edit Modal
        function openCreateModal() {
            state.editingId = null;
            state.editingVersion = null;
            state.modalItems = [{ name: '', quantity: 1, unit_price: 0 }];
            el('formModalTitle').textContent = 'New Purchase Request';
            el('modalTitle').value = '';
            renderModalItems();
            openModal('formModal');
        }

        async function openEditModal(id) {
            const res = await api(`/api/purchase-requests/${id}`);
            const pr = res.data;
            state.editingId = pr.id;
            state.editingVersion = pr.version || 1;
            state.modalItems = pr.items.map(i => ({ name: i.name, quantity: i.quantity, unit_price: i.unit_price }));
            el('formModalTitle').textContent = `Edit ${pr.request_number} (v${state.editingVersion})`;
            el('modalTitle').value = pr.title || '';
            renderModalItems();
            openModal('formModal');
        }

        function renderModalItems() {
            const tbody = el('modalItemsBody');
            tbody.innerHTML = state.modalItems.map((item, idx) => `
                <tr>
                    <td class="py-2 pr-2">
                        <input type="text" value="${item.name}" oninput="updateModalItem(${idx}, 'name', this.value)" placeholder="Item name" class="w-full rounded border border-slate-300 px-2 py-1 text-sm">
                    </td>
                    <td class="py-2 px-2">
                        <input type="number" min="1" value="${item.quantity}" oninput="updateModalItem(${idx}, 'quantity', Number(this.value))" class="w-full rounded border border-slate-300 px-2 py-1 text-sm">
                    </td>
                    <td class="py-2 px-2">
                        <input type="number" min="0" value="${item.unit_price}" oninput="updateModalItem(${idx}, 'unit_price', Number(this.value))" class="w-full rounded border border-slate-300 px-2 py-1 text-sm">
                    </td>
                    <td id="modalLineTotal-${idx}" class="py-2 px-2 text-right font-medium text-slate-700">${formatIdr(item.quantity * item.unit_price)}</td>
                    <td class="py-2 pl-2 text-right">
                        <button type="button" onclick="removeModalItem(${idx})" class="text-rose-500 hover:text-rose-700 text-xs font-semibold">&times;</button>
                    </td>
                </tr>
            `).join('');
            updateModalGrandTotal();
        }

        function updateModalItem(idx, field, value) {
            state.modalItems[idx][field] = value;
            const item = state.modalItems[idx];
            const cell = el(`modalLineTotal-${idx}`);
            if (cell) cell.textContent = formatIdr(item.quantity * item.unit_price);
            updateModalGrandTotal();
        }

        function updateModalGrandTotal() {
            const total = state.modalItems.reduce((s, i) => s + (i.quantity * i.unit_price), 0);
            el('modalGrandTotal').textContent = formatIdr(total);
        }

        function addModalItem() {
            state.modalItems.push({ name: '', quantity: 1, unit_price: 0 });
            renderModalItems();
        }

        function removeModalItem(idx) {
            state.modalItems.splice(idx, 1);
            renderModalItems();
        }

        async function saveFormModal() {
            try {
                const payload = {
                    title: el('modalTitle').value,
                    items: state.modalItems,
                    ...(state.editingId ? { version: state.editingVersion } : {}),
                };
                if (state.editingId) {
                    await api(`/api/purchase-requests/${state.editingId}`, { method: 'PUT', body: JSON.stringify(payload) });
                } else {
                    await api('/api/purchase-requests', { method: 'POST', body: JSON.stringify(payload) });
                }
                closeModal('formModal');
                await loadRequests();
            } catch (_) {}
        }

        async function submitPr(id, version) {
            try {
                await api(`/api/purchase-requests/${id}/submit`, {
                    method: 'POST',
                    body: JSON.stringify({ version }),
                });
                await loadRequests();
            } catch (_) {}
        }

        // Approval Modal
        async function openApprovalModal(id) {
            const res = await api(`/api/purchase-requests/${id}`);
            const pr = res.data;
            state.approvalPr = pr;
            el('approvalModalTitle').textContent = `Review ${pr.request_number}`;
            el('approvalSummary').innerHTML = `
                <div class="flex justify-between font-semibold text-slate-900">
                    <span>${pr.title || 'Untitled Request'}</span>
                    <span>${formatIdr(pr.grand_total)}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">Requester: ${pr.requester?.name} &bull; Status: ${pr.status.toUpperCase()} &bull; Version: v${pr.version || 1}</div>
            `;
            el('approvalComment').value = '';
            el('approvalSimulateFailure').checked = false;
            openModal('approvalModal');
        }

        async function submitDecision(action) {
            if (!state.approvalPr) return;
            try {
                await api(`/api/purchase-requests/${state.approvalPr.id}/${action}`, {
                    method: 'POST',
                    body: JSON.stringify({
                        version: state.approvalPr.version || 1,
                        comment: el('approvalComment').value,
                        simulate_history_failure: el('approvalSimulateFailure').checked,
                    }),
                });
                closeModal('approvalModal');
                await loadRequests();
            } catch (_) {}
        }

        // Detail Modal
        async function openDetailModal(id) {
            const res = await api(`/api/purchase-requests/${id}`);
            const pr = res.data;
            el('detailModalTitle').textContent = `${pr.request_number} — ${pr.title || 'Detail'}`;
            el('detailModalBody').innerHTML = `
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs">
                    <div><span class="text-slate-400 block">Requester</span><span class="font-semibold text-slate-800">${pr.requester?.name}</span></div>
                    <div><span class="text-slate-400 block">Status</span><span class="font-semibold uppercase">${pr.status}</span></div>
                    <div><span class="text-slate-400 block">Version</span><span class="font-semibold">v${pr.version || 1}</span></div>
                    <div><span class="text-slate-400 block">Grand Total</span><span class="font-bold text-slate-900">${formatIdr(pr.grand_total)}</span></div>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Items</h4>
                    <table class="w-full text-sm border border-slate-200 rounded-lg overflow-hidden">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 px-3 text-left">Item</th><th class="py-2 px-3 text-right">Qty</th><th class="py-2 px-3 text-right">Unit Price</th><th class="py-2 px-3 text-right">Line Total</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            ${pr.items.map(i => `<tr><td class="py-2 px-3">${i.name}</td><td class="py-2 px-3 text-right">${i.quantity}</td><td class="py-2 px-3 text-right">${formatIdr(i.unit_price)}</td><td class="py-2 px-3 text-right font-medium">${formatIdr(i.line_total)}</td></tr>`).join('')}
                        </tbody>
                    </table>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Approval History</h4>
                    <table class="w-full text-sm border border-slate-200 rounded-lg overflow-hidden">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 px-3 text-left">Time</th><th class="py-2 px-3 text-left">Action</th><th class="py-2 px-3 text-left">Actor</th><th class="py-2 px-3 text-left">Comment</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            ${pr.histories.map(h => `<tr><td class="py-2 px-3 text-xs text-slate-500">${new Date(h.created_at).toLocaleString('id-ID')}</td><td class="py-2 px-3 font-medium capitalize">${h.action}</td><td class="py-2 px-3">${h.actor?.name || 'System'}</td><td class="py-2 px-3 text-slate-600">${h.comment || '-'}</td></tr>`).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            openModal('detailModal');
        }

        loadRequests();
    </script>
</body>
</html>
