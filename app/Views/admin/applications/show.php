<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$statuses = \App\Models\StudentApplication::STATUSES;
$batches = \App\Models\Batch::activeOptions();
$managers = \App\Database::fetchAll('SELECT id, full_name, max_students, (SELECT COUNT(*) FROM students WHERE primary_manager_id = managers.id AND deleted_at IS NULL) as current_load FROM managers WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name');
$instructors = \App\Database::fetchAll('SELECT id, full_name FROM instructors WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name');
?>
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-navy">Application Details</h1>
            <p class="text-slate-500 mt-1">Reference: <code class="text-brand bg-brand/10 px-2 py-1 rounded"><?= e($app['reference_code']) ?></code></p>
        </div>
        <div class="flex gap-2">
            <?php if ($app['status'] === 'pending' || $app['status'] === 'under_review'): ?>
                <button type="button"
                        onclick="openApproveModal(<?= $app['id'] ?>)"
                        class="btn btn-primary">
                    <i class="fa-solid fa-check mr-2"></i> Approve
                </button>
                <button type="button"
                        onclick="openRejectModal(<?= $app['id'] ?>)"
                        class="btn btn-danger">
                    <i class="fa-solid fa-xmark mr-2"></i> Reject
                </button>
            <?php endif; ?>
            <a href="<?= e(url('admin/applications')) ?>" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to List
            </a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Status & Basic Info -->
            <div class="card p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <h2 class="text-lg font-bold text-navy">Application Information</h2>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= \App\Models\StudentApplication::statusBadgeClass($app['status']) ?>">
                        <?= e($statuses[$app['status']] ?? $app['status']) ?>
                    </span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Reference Code</label>
                        <p class="font-mono text-sm text-navy"><?= e($app['reference_code']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</label>
                        <p class="text-sm text-navy"><?= e($statuses[$app['status']] ?? $app['status']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Submitted</label>
                        <p class="text-sm text-slate-600"><?= date('M d, Y H:i', strtotime($app['created_at'])) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Email Verified</label>
                        <p class="text-sm text-slate-600"><?= $app['email_verified_at'] ? date('M d, Y H:i', strtotime($app['email_verified_at'])) : '<span class="text-amber-600">Not verified</span>' ?></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Preferred Batch</label>
                        <p class="text-sm text-slate-600"><?= e($app['preferred_batch_name'] ?? 'Not specified') ?></p>
                    </div>
                </div>
            </div>

            <!-- Personal Details -->
            <div class="card p-6 app-detail-info">
                <h2 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-user text-brand"></i> Personal Details
                </h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Full Name</label>
                        <p class="font-medium text-navy"><?= e($app['first_name'] . ' ' . ($app['middle_name'] ? $app['middle_name'] . ' ' : '') . $app['last_name']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Gender</label>
                        <p class="text-sm text-slate-600 capitalize"><?= e($app['gender'] ?? '—') ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Date of Birth</label>
                        <p class="text-sm text-slate-600"><?= $app['date_of_birth'] ? date('M d, Y', strtotime($app['date_of_birth'])) : '—' ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Phone</label>
                        <p class="text-sm text-slate-600"><a href="tel:<?= e($app['phone']) ?>" class="text-brand hover:underline"><?= e($app['phone']) ?></a></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Email</label>
                        <p class="text-sm text-slate-600"><a href="mailto:<?= e($app['email']) ?>" class="text-brand hover:underline"><?= e($app['email']) ?></a></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Address</label>
                        <p class="text-sm text-slate-600"><?= e($app['address'] ?? '—') ?></p>
                    </div>
                </div>
            </div>

            <!-- Academic Details -->
            <div class="card p-6">
                <h2 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-graduation-cap text-brand"></i> Academic Details
                </h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Institution</label>
                        <p class="font-medium text-navy"><?= e($app['institution']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Department</label>
                        <p class="text-sm text-slate-600"><?= e($app['department'] ?? '—') ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Course</label>
                        <p class="font-medium text-navy"><?= e($app['course']) ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Level</label>
                        <p class="text-sm text-slate-600"><?= e($app['level'] ?? '—') ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Matriculation No.</label>
                        <p class="font-mono text-sm text-navy"><?= e($app['matric_no'] ?? '—') ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">SIWES Dates</label>
                        <p class="text-sm text-slate-600">
                            <?= $app['siwes_start_date'] ? date('M d, Y', strtotime($app['siwes_start_date'])) : '—' ?>
                            to
                            <?= $app['siwes_end_date'] ? date('M d, Y', strtotime($app['siwes_end_date'])) : '—' ?>
                            (<?= (int) $app['duration_months'] ?> months)
                        </p>
                    </div>
                </div>
            </div>

            <!-- Emergency Contact & Notes -->
            <div class="card p-6">
                <h2 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-phone-volume text-brand"></i> Emergency Contact
                </h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Contact Name</label>
                        <p class="text-sm text-slate-600"><?= e($app['emergency_contact'] ?? '—') ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Contact Phone</label>
                        <p class="text-sm text-slate-600"><a href="tel:<?= e($app['emergency_phone']) ?>" class="text-brand hover:underline"><?= e($app['emergency_phone'] ?? '—') ?></a></p>
                    </div>
                </div>

                <?php if ($app['notes']): ?>
                    <div class="mt-6 pt-6 border-t border-slate-100">
                        <h3 class="text-sm font-semibold text-navy mb-2">Additional Notes</h3>
                        <p class="text-sm text-slate-600 whitespace-pre-wrap"><?= e($app['notes']) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Photo -->
            <?php if ($app['photo']): ?>
                <div class="card p-6">
                    <h2 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-camera text-brand"></i> Passport Photo
                    </h2>
                    <img src="<?= e(\App\Services\UploadService::url($app['photo'])) ?>" alt="Applicant photo" class="w-32 h-32 rounded-xl object-cover border border-slate-200">
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="card p-6">
                <h3 class="text-lg font-bold text-navy mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <?php if ($app['status'] === 'pending' || $app['status'] === 'under_review'): ?>
                        <button type="button"
                                onclick="openApproveModal(<?= $app['id'] ?>)"
                                class="btn btn-primary w-full justify-center">
                            <i class="fa-solid fa-check mr-2"></i> Approve Application
                        </button>
                        <button type="button"
                                onclick="openRejectModal(<?= $app['id'] ?>)"
                                class="btn btn-danger w-full justify-center">
                            <i class="fa-solid fa-xmark mr-2"></i> Reject Application
                        </button>
                    <?php elseif ($app['status'] === 'approved'): ?>
                        <div class="p-4 bg-green-50 rounded-xl border border-green-100">
                            <div class="flex items-center gap-2 text-green-800 mb-2">
                                <i class="fa-solid fa-check-circle"></i>
                                <span class="font-semibold">Approved</span>
                            </div>
                            <p class="text-sm text-green-700">Student account created. Credentials sent via email.</p>
                        </div>
                    <?php elseif ($app['status'] === 'rejected'): ?>
                        <div class="p-4 bg-red-50 rounded-xl border border-red-100">
                            <div class="flex items-center gap-2 text-red-800 mb-2">
                                <i class="fa-solid fa-xmark-circle"></i>
                                <span class="font-semibold">Rejected</span>
                            </div>
                            <p class="text-sm text-red-700">Rejected on <?= $app['reviewed_at'] ? date('M d, Y', strtotime($app['reviewed_at'])) : 'unknown date' ?></p>
                            <?php if ($app['admin_notes']): ?>
                                <p class="text-sm text-red-700 mt-2"><strong>Reason:</strong> <?= e($app['admin_notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Admin Audit -->
            <?php if ($app['reviewed_by'] || $app['admin_notes']): ?>
                <div class="card p-6">
                    <h3 class="text-lg font-bold text-navy mb-4">Admin Review</h3>
                    <div class="space-y-3 text-sm">
                        <?php if ($app['reviewed_by']): ?>
                            <?php
                            $reviewer = \App\Database::fetch('SELECT name FROM users WHERE id = ?', [$app['reviewed_by']]);
                            ?>
                            <div>
                                <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Reviewed By</label>
                                <p class="text-slate-600"><?= e($reviewer['name'] ?? 'Unknown') ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($app['reviewed_at']): ?>
                            <div>
                                <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Reviewed At</label>
                                <p class="text-slate-600"><?= date('M d, Y H:i', strtotime($app['reviewed_at'])) ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($app['admin_notes']): ?>
                            <div>
                                <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Admin Notes</label>
                                <p class="text-slate-600 whitespace-pre-wrap"><?= e($app['admin_notes']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Timestamps -->
            <div class="card p-6">
                <h3 class="text-lg font-bold text-navy mb-4">Timestamps</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Submitted</dt>
                        <dd class="text-slate-600 font-medium"><?= date('M d, Y H:i', strtotime($app['created_at'])) ?></dd>
                    </div>
                    <?php if ($app['email_verified_at']): ?>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Email Verified</dt>
                            <dd class="text-slate-600 font-medium"><?= date('M d, Y H:i', strtotime($app['email_verified_at'])) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if ($app['reviewed_at']): ?>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Reviewed</dt>
                            <dd class="text-slate-600 font-medium"><?= date('M d, Y H:i', strtotime($app['reviewed_at'])) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if ($app['updated_at'] && $app['updated_at'] !== $app['created_at']): ?>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Last Updated</dt>
                            <dd class="text-slate-600 font-medium"><?= date('M d, Y H:i', strtotime($app['updated_at'])) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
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
                            <?php foreach ($managers as $mgr): ?>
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
                            <?php foreach ($instructors as $ins): ?>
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
    const APPROVE_URL = '<?= e(url('admin/applications/')) ?>';
    const APP_ID = <?= $app['id'] ?>;

    // Approve Modal
    async function openApproveModal(appId) {
        const modal = document.getElementById('approveModal');
        const info = document.getElementById('approveAppInfo');
        document.getElementById('approveAppId').value = appId;
        modal.classList.remove('hidden');
        info.innerHTML = '<div class="flex items-center justify-center py-4"><i class="fa-solid fa-spinner fa-spin text-brand"></i></div>';

        try {
            const res = await fetch(APPROVE_URL + appId, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const html = await res.text();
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
            const res = await fetch(APPROVE_URL + appId + '/approve', {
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
        fetch(APPROVE_URL + appId, {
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
            const res = await fetch(APPROVE_URL + appId + '/reject', {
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