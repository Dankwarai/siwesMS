<?php
use App\Models\Setting;
use App\Models\StudentApplication;
$appName = Setting::get('app.name', 'S&I IT Partners');
$statuses = StudentApplication::STATUSES;
?>
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-navy">Student Applications</h1>
            <p class="text-slate-500 mt-1">Review and manage self-registration applications</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card p-4">
        <form method="GET" action="<?= e(url('admin/applications')) ?>" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-navy">Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" name="search" value="<?= e($filters['search'] ?? '') ?>"
                           placeholder="Name, email, matric, reference..."
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-navy">Status</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-navy">Preferred Batch</label>
                <select name="batch_id" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                    <option value="">All Batches</option>
                    <?php foreach ($batches as $batch): ?>
                        <option value="<?= $batch['id'] ?>" <?= ($filters['batch_id'] ?? '') == $batch['id'] ? 'selected' : '' ?>>
                            <?= e($batch['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid gap-2 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-navy">Date From</label>
                    <input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-navy">Date To</label>
                    <input type="date" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                </div>
            </div>

            <div class="sm:col-span-5 flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter mr-2"></i> Filter
                </button>
                <a href="<?= e(url('admin/applications')) ?>" class="btn btn-secondary">
                    <i class="fa-solid fa-xmark mr-2"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Applications Table -->
    <div class="card overflow-hidden">
        <?php if (empty($pagination['rows'])): ?>
            <div class="p-12 text-center">
                <i class="fa-solid fa-inbox text-4xl text-slate-300 mb-4"></i>
                <h3 class="text-lg font-semibold text-navy mb-1">No applications found</h3>
                <p class="text-slate-500">Try adjusting your filters or check back later.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Reference</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Email</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Matric No.</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Institution</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Course</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Preferred Batch</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($pagination['rows'] as $app): ?>
                            <tr class="hover:bg-slate-50 transition" data-app-id="<?= $app['id'] ?>">
                                <td class="px-4 py-3">
                                    <code class="text-sm font-mono text-brand bg-brand/10 px-2 py-1 rounded"><?= e($app['reference_code']) ?></code>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-navy"><?= e($app['first_name'] . ' ' . $app['last_name']) ?></div>
                                    <?php if ($app['middle_name']): ?>
                                        <div class="text-xs text-slate-500"><?= e($app['middle_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="mailto:<?= e($app['email']) ?>" class="text-sm text-brand hover:underline"><?= e($app['email']) ?></a>
                                </td>
                                <td class="px-4 py-3 text-sm font-mono"><?= e($app['matric_no'] ?? '—') ?></td>
                                <td class="px-4 py-3 text-sm text-slate-600 max-w-xs truncate"><?= e($app['institution']) ?></td>
                                <td class="px-4 py-3 text-sm text-slate-600 max-w-xs truncate"><?= e($app['course']) ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <?= e($app['preferred_batch_name'] ?? '—') ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= StudentApplication::statusBadgeClass($app['status']) ?>">
                                        <?= e($statuses[$app['status']] ?? $app['status']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-500"><?= date('M d, Y H:i', strtotime($app['created_at'])) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                                onclick="openViewModal(<?= $app['id'] ?>)"
                                                class="btn btn-sm btn-secondary"
                                                title="View Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <?php if ($app['status'] === 'pending' || $app['status'] === 'under_review'): ?>
                                            <button type="button"
                                                    onclick="openApproveModal(<?= $app['id'] ?>)"
                                                    class="btn btn-sm btn-primary"
                                                    title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <button type="button"
                                                    onclick="openRejectModal(<?= $app['id'] ?>)"
                                                    class="btn btn-sm btn-danger"
                                                    title="Reject">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['pages'] > 1): ?>
                <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                    <p class="text-sm text-slate-500">
                        Showing <?= $pagination['from'] ?> to <?= $pagination['to'] ?> of <?= $pagination['total'] ?> applications
                    </p>
                    <nav class="flex items-center gap-2" aria-label="Pagination">
                        <?php if ($pagination['page'] > 1): ?>
                            <a href="<?= e(url('admin/applications?page=' . ($pagination['page'] - 1) . '&' . http_build_query(array_filter($filters)))) ?>"
                               class="btn btn-sm btn-secondary">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $pagination['page'] - 2);
                        $end = min($pagination['pages'], $pagination['page'] + 2);
                        for ($i = $start; $i <= $end; $i++): ?>
                            <a href="<?= e(url('admin/applications?page=' . $i . '&' . http_build_query(array_filter($filters)))) ?>"
                               class="btn btn-sm <?= $i === $pagination['page'] ? 'btn-primary' : 'btn-secondary' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($pagination['page'] < $pagination['pages']): ?>
                            <a href="<?= e(url('admin/applications?page=' . ($pagination['page'] + 1) . '&' . http_build_query(array_filter($filters)))) ?>"
                               class="btn btn-sm btn-secondary">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="viewModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeViewModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-4 border-b border-slate-100 sticky top-0 bg-white/95 backdrop-blur z-10 rounded-t-2xl">
                <h2 id="viewModalTitle" class="text-lg font-bold text-navy">Application Details</h2>
                <button type="button" onclick="closeViewModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div id="viewModalContent" class="p-6"></div>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div id="approveModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="approveModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeApproveModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-2xl w-full">
            <form id="approveForm" class="p-6">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-4">
                    <h2 id="approveModalTitle" class="text-lg font-bold text-navy">Approve Application</h2>
                    <button type="button" onclick="closeApproveModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="app_id" id="approveAppId">

                <div id="approveAppInfo" class="mb-4 p-4 bg-slate-50 rounded-xl"></div>

                <div class="grid gap-4 mb-4">
                    <div>
                        <label for="approve_batch_id" class="mb-1.5 block text-sm font-semibold text-navy">Batch <span class="text-red-500">*</span></label>
                        <select name="batch_id" id="approve_batch_id" required class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                            <option value="">Select Batch</option>
                            <?php foreach ($batches as $batch): ?>
                                <option value="<?= $batch['id'] ?>"><?= e($batch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="approve_manager_id" class="mb-1.5 block text-sm font-semibold text-navy">Primary Manager <span class="text-red-500">*</span></label>
                        <select name="manager_id" id="approve_manager_id" required class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                            <option value="">Select Manager</option>
                            <?php
                            $managers = \App\Database::fetchAll('SELECT id, full_name, max_students, (SELECT COUNT(*) FROM students WHERE primary_manager_id = managers.id AND deleted_at IS NULL) as current_load FROM managers WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name');
                            foreach ($managers as $mgr): ?>
                                <option value="<?= $mgr['id'] ?>" data-load="<?= $mgr['current_load'] ?>" data-max="<?= $mgr['max_students'] ?>">
                                    <?= e($mgr['full_name']) ?> (<?= $mgr['current_load'] ?>/<?= $mgr['max_students'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="approve_instructor_id" class="mb-1.5 block text-sm font-semibold text-navy">Instructor (Optional)</label>
                        <select name="instructor_id" id="approve_instructor_id" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                            <option value="">Select Instructor (Optional)</option>
                            <?php
                            $instructors = \App\Database::fetchAll('SELECT id, full_name FROM instructors WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name');
                            foreach ($instructors as $ins): ?>
                                <option value="<?= $ins['id'] ?>"><?= e($ins['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="approve_admin_notes" class="mb-1.5 block text-sm font-semibold text-navy">Admin Notes (Optional)</label>
                    <textarea name="admin_notes" id="approve_admin_notes" rows="3" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15" placeholder="Internal notes about this approval..."></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeApproveModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="approveSubmitBtn">
                        <i class="fa-solid fa-check mr-2"></i> Approve Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="rejectModalTitle" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-navy/50 backdrop-blur-sm" onclick="closeRejectModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-2xl w-full">
            <form id="rejectForm" class="p-6">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-4">
                    <h2 id="rejectModalTitle" class="text-lg font-bold text-navy">Reject Application</h2>
                    <button type="button" onclick="closeRejectModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="app_id" id="rejectAppId">

                <div id="rejectAppInfo" class="mb-4 p-4 bg-slate-50 rounded-xl"></div>

                <div class="mb-4">
                    <label for="reject_reason" class="mb-1.5 block text-sm font-semibold text-navy">Rejection Reason <span class="text-red-500">*</span></label>
                    <textarea name="reason" id="reject_reason" rows="4" required class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15" placeholder="Explain why this application was rejected..."></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeRejectModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="rejectSubmitBtn">
                        <i class="fa-solid fa-xmark mr-2"></i> Reject Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // View Modal
    async function openViewModal(appId) {
        const modal = document.getElementById('viewModal');
        const content = document.getElementById('viewModalContent');
        modal.classList.remove('hidden');
        content.innerHTML = '<div class="flex items-center justify-center py-12"><i class="fa-solid fa-spinner fa-spin text-brand text-2xl"></i></div>';

        try {
            const res = await fetch('<?= e(url('admin/applications/')) ?>' + appId, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const html = await res.text();
            content.innerHTML = html;
        } catch (e) {
            content.innerHTML = '<p class="text-red-500 text-center py-12">Failed to load details.</p>';
        }
    }
    function closeViewModal() { document.getElementById('viewModal').classList.add('hidden'); }

    // Approve Modal
    async function openApproveModal(appId) {
        const modal = document.getElementById('approveModal');
        const info = document.getElementById('approveAppInfo');
        document.getElementById('approveAppId').value = appId;
        modal.classList.remove('hidden');
        info.innerHTML = '<div class="flex items-center justify-center py-4"><i class="fa-solid fa-spinner fa-spin text-brand"></i></div>';

        try {
            const res = await fetch('<?= e(url('admin/applications/')) ?>' + appId, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const html = await res.text();
            // Extract just the app info from the detail view
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const appDetails = doc.querySelector('.app-detail-info');
            info.innerHTML = appDetails ? appDetails.outerHTML : '<p class="text-slate-500">Loading...</p>';
        } catch (e) {
            info.innerHTML = '<p class="text-red-500">Failed to load.</p>';
        }
    }
    function closeApproveModal() {
        document.getElementById('approveModal').classList.add('hidden');
        document.getElementById('approveForm').reset();
    }

    document.getElementById('approveForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('approveSubmitBtn');
        const appId = document.getElementById('approveAppId').value;
        const formData = new FormData(this);

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Approving...';

        try {
            const res = await fetch('<?= e(url('admin/applications/')) ?>' + appId + '/approve', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await res.json();
            if (result.success) {
                closeApproveModal();
                showToast('Application approved successfully!', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(result.error || 'Approval failed', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check mr-2"></i> Approve Application';
        }
    });

    // Reject Modal
    function openRejectModal(appId) {
        document.getElementById('rejectModal').classList.remove('hidden');
        document.getElementById('rejectAppId').value = appId;

        // Fetch app info
        fetch('<?= e(url('admin/applications/')) ?>' + appId, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(res => res.text()).then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const appDetails = doc.querySelector('.app-detail-info');
            document.getElementById('rejectAppInfo').innerHTML = appDetails ? appDetails.outerHTML : '';
        });
    }
    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
        document.getElementById('rejectForm').reset();
    }

    document.getElementById('rejectForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('rejectSubmitBtn');
        const appId = document.getElementById('rejectAppId').value;
        const formData = new FormData(this);

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Rejecting...';

        try {
            const res = await fetch('<?= e(url('admin/applications/')) ?>' + appId + '/reject', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await res.json();
            if (result.success) {
                closeRejectModal();
                showToast('Application rejected', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(result.error || 'Rejection failed', 'error');
            }
        } catch (e) {
            showToast('An error occurred', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-xmark mr-2"></i> Reject Application';
        }
    });

    // Close modals on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeViewModal();
            closeApproveModal();
            closeRejectModal();
        }
    });

    // Toast helper
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-6 right-6 z-50 px-6 py-4 rounded-xl shadow-xl text-white font-medium animate-slide-in ${
            type === 'success' ? 'bg-green-600' : 'bg-red-600'
        }`;
        toast.innerHTML = `<i class="fa-solid fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-2"></i>${message}`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
</script>

<style>
    @keyframes slide-in {
        from { transform: translateX(100px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .animate-slide-in { animation: slide-in 0.3s ease-out; }
</style>