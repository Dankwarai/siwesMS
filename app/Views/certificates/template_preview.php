<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-navy">Certificate preview</h1>
            <p class="text-sm text-slate-500">Check the current template against a student’s training record.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(url('certificates')) ?>">Issued certificates</a>
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5">
            <section class="card space-y-4 p-5">
                <label for="studentSelect" class="label">Student</label>
                <input class="input" type="search" id="studentSearch" aria-label="Search students" placeholder="Search by name or ID">
                <select class="input" id="studentSelect">
                    <?php foreach ($students as $st) { ?>
                    <option value="<?= (int)$st['id'] ?>" data-number="<?= e($st['certificate_number'] ?? '') ?>" data-status="<?= e($st['training_status']) ?>">
                        <?= e($st['student_id'] . ' · ' . $st['first_name'] . ' ' . $st['last_name']) ?>
                    </option>
                    <?php } ?>
                </select>
                <p class="text-sm text-slate-600" id="recordStatus"></p>
                <button class="btn btn-secondary w-full" id="refreshPreview" type="button">Refresh preview</button>
                <?php if (can('certificates.issue')) { ?>
                <div id="issueAction" hidden><a class="btn btn-primary w-full" href="<?= e(url('certificates/issue')) ?>">Review for issuance</a></div>
                <?php } ?>
                <form id="downloadOne" action="<?= e(url('certificates/template/generate')) ?>" method="post" hidden>
                    <?= csrf_field() ?>
                    <input type="hidden" name="student_id">
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-primary" name="format" value="pdf">Issued PDF</button>
                        <button class="btn btn-secondary" name="format" value="png">Issued PNG</button>
                    </div>
                </form>
            </section>
            <form method="post" id="bulkDownload" class="card space-y-3 p-5" action="<?= e(url('certificates/template/bulk-generate')) ?>">
                <?= csrf_field() ?>
                <label for="bulkStudentSelect" class="font-bold text-navy">Download a ZIP</label>
                <p class="text-xs text-slate-500">Select up to 100 issued records.</p>
                <select name="student_ids[]" id="bulkStudentSelect" class="input" multiple required size="4">
                    <?php foreach ($students as $st) { if (!$st['certificate_number']) continue; ?>
                    <option value="<?= (int)$st['id'] ?>"><?= e($st['first_name'] . ' ' . $st['last_name'] . ' · ' . $st['student_id']) ?></option>
                    <?php } ?>
                </select>
                <div class="flex flex-wrap gap-2">
                    <button class="btn btn-secondary" name="format" value="pdf">PDF files</button>
                    <button class="btn btn-secondary" name="format" value="png">PNG files</button>
                </div>
            </form>
        </div>
        <section class="card self-start p-4 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                <h2 class="font-bold text-navy">Current design</h2>
                <?php if (can('certificates.template.manage')) { ?>
                <a class="text-sm font-semibold text-brand" href="<?= e(url('certificates/template')) ?>">Edit template</a>
                <?php } ?>
            </div>
            <div id="certificateCanvas" class="relative rounded-xl overflow-hidden bg-slate-50" style="aspect-ratio:982/700">
                <?php require __DIR__ . '/placeholder.php'; ?>
                <img id="previewImage" class="w-full h-full object-contain" alt="Certificate preview" hidden>
            </div>
            <p class="mt-3 text-sm text-slate-500" role="status" id="previewStatus"></p>
        </section>
    </div>
</div>
<script>
(() => {
    const select = document.getElementById('studentSelect');
    const options = Array.from(select.options);
    const status = document.getElementById('previewStatus');
    const canvas = document.getElementById('certificateCanvas');
    const placeholder = canvas.querySelector('.certificate-placeholder');
    const image = document.getElementById('previewImage');
    const issue = document.getElementById('issueAction');
    const download = document.getElementById('downloadOne');
    const refresh = document.getElementById('refreshPreview');
    let pending;

    async function preview() {
        pending?.abort();
        const request = pending = new AbortController();
        const option = select.selectedOptions[0];
        const number = option?.dataset.number;
        image.hidden = true;
        image.removeAttribute('src');
        download.hidden = !number;
        download.elements.student_id.value = select.value;
        if (issue) {
            issue.hidden = !option || !!number || option.dataset.status !== 'completed';
            issue.querySelector('a').search = '?student_id=' + select.value;
        }
        document.getElementById('recordStatus').textContent = number ? 'Issued · ' + number :
            option ? 'Training status · ' + option.dataset.status : 'No matching records';
        placeholder.hidden = !option;
        refresh.disabled = !option;
        canvas.setAttribute('aria-busy', String(!!option));
        if (!option) {
            status.textContent = 'Select a student to preview the certificate.';
            return;
        }
        status.textContent = 'Preparing preview…';
        const timeout = setTimeout(() => request.abort(), 20000);
        try {
            const response = await fetch(<?= json_encode(url('certificates/template/preview-render')) ?>, {
                method: 'POST', signal: request.signal,
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': download.elements.csrf_token.value },
                body: JSON.stringify({student_id: select.value})
            });
            const result = await response.json();
            if (!response.ok || !result.image) throw new Error();
            if (pending !== request) return;
            image.src = result.image;
            await image.decode();
            if (pending !== request) return;
            image.hidden = false;
            status.textContent = 'Watermarked preview only. Downloads use the issued certificate.';
        } catch {
            if (pending === request) status.textContent = 'Preview unavailable. Refresh the preview or reload this page.';
        } finally {
            clearTimeout(timeout);
            if (pending === request) {
                placeholder.hidden = true;
                canvas.setAttribute('aria-busy', 'false');
            }
        }
    }

    let debounce;
    document.getElementById('studentSearch').addEventListener('input', event => {
        clearTimeout(debounce);
        const query = event.target.value.trim().toLowerCase();
        debounce = setTimeout(() => {
            select.replaceChildren(...options.filter(o => o.textContent.toLowerCase().includes(query)));
            preview();
        }, 200);
    });
    select.addEventListener('change', preview);
    refresh.addEventListener('click', preview);
    const bulk = document.getElementById('bulkStudentSelect');
    bulk.addEventListener('change', () => bulk.setCustomValidity(
        bulk.selectedOptions.length > 100 ? 'Select at most 100 certificates.' : ''));
    if (!bulk.options.length) {
        document.querySelectorAll('#bulkDownload button').forEach(button => button.disabled = true);
    }
    preview();
})();
</script>
