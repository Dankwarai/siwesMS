<?php /** @var array|null $template @var array $fields */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Certificate Template</h1>
            <p class="text-sm text-slate-500">Drag the field markers to position the name, training dates and certificate number.</p>
        </div>
    </div>

    <?php if ($template) { ?>
    <!-- Current Template -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Active Template</h2>
            <div class="flex gap-2 items-center flex-wrap">
                <!-- Coordinate Inspector Toggle -->
                <button type="button" id="scaleBtn" onclick="togglePositionMode()"
                    class="btn btn-secondary btn-sm flex items-center gap-1"
                    title="Toggle coordinate inspector - hover to see X/Y, click to assign position to a field">
                    <i class="fa-solid fa-crosshairs"></i> Position Mode
                </button>
                <button type="button" onclick="openReplaceModal()" class="btn btn-secondary btn-sm"><i class="fa-solid fa-upload"></i> Replace</button>
                <?php if (!empty($template['id'])) { ?>
                <form method="POST" action="<?= e(url('certificates/template/delete/' . $template['id'])) ?>" class="inline" onsubmit="return confirm('Reset to the original template?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm text-red-600 hover:bg-red-50">Reset</button>
                </form>
                <?php } ?>
            </div>
        </div>
        <div class="card-body">
            <!-- Position mode hint bar -->
            <div id="positionModeHint" class="hidden mb-3 px-4 py-2 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                <span><strong>Position Mode ON</strong> — Hover over the certificate to see coordinates. <strong>Click</strong> to assign that position to a field. Press <kbd class="px-1 py-0.5 bg-white border rounded text-xs">Esc</kbd> or click the button again to exit.</span>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <!-- Canvas wrapper with rulers -->
                    <div id="canvasOuter" class="select-none" style="padding-top: 20px; padding-left: 20px;">
                        <!-- Top ruler -->
                        <canvas id="rulerTop" height="20" style="display:block; margin-left:20px; width:calc(100% - 20px);"></canvas>
                        <div style="display:flex;">
                            <!-- Left ruler -->
                            <canvas id="rulerLeft" width="20" style="flex-shrink:0;"></canvas>
                            <!-- Main image container -->
                            <div id="imgContainer" class="relative border rounded-xl overflow-hidden bg-gray-50" style="flex:1; cursor:default;">
                                <?php require __DIR__ . '/placeholder.php'; ?>
                                <img id="templatePreview" width="<?= (int)$template['image_width'] ?>" height="<?= (int)$template['image_height'] ?>" 
                                     src="<?= e(url('certificates/template/image/' . $template['id'])) ?>"
                                     alt="Certificate Template"
                                     style="max-width:100%; height:auto; display:block; pointer-events:none;"
                                     onload="this.parentElement.classList.add('ready'); window.onImageLoad?.()" onerror="this.parentElement.classList.add('ready');this.alt='Could not load template. Replace the image or reload.'" >

                                <!-- Crosshair lines (hidden until position mode) -->
                                <div id="crosshairV" class="absolute top-0 bottom-0 pointer-events-none hidden"
                                     style="width:1px; background:rgba(220,38,38,0.7); z-index:20;"></div>
                                <div id="crosshairH" class="absolute left-0 right-0 pointer-events-none hidden"
                                     style="height:1px; background:rgba(220,38,38,0.7); z-index:20;"></div>

                                <!-- Coordinate tooltip -->
                                <div id="coordTooltip" class="absolute pointer-events-none hidden z-30"
                                     style="background:rgba(0,0,0,0.82); color:#fff; font-size:11px; font-family:monospace;
                                            padding:4px 8px; border-radius:4px; white-space:nowrap; transform:translate(10px, -100%);">
                                    X: 0, Y: 0
                                </div>

                                <!-- Click-to-assign highlight ring -->
                                <div id="clickRing" class="absolute pointer-events-none hidden z-25"
                                     style="width:12px; height:12px; border:2px solid #ef4444; border-radius:50%;
                                            transform:translate(-50%,-50%); transition:opacity 0.3s;"></div>

                                <!-- Field position markers -->
                                <div id="fieldMarkers" class="absolute inset-0" style="top:0;left:0;width:100%;height:100%;pointer-events:none;">
                                    <?php foreach ($fields as $field) { ?>
                                    <div class="field-marker absolute border-2 border-brand bg-brand/10 flex items-center justify-center text-xs font-bold text-brand pointer-events-auto cursor-move"
                                         data-field="<?= e($field['field_key']) ?>"
                                         style="left:<?= (float)$field['x_position'] / $template['image_width'] * 100 ?>%;
                                                top:<?= (float)$field['y_position'] / $template['image_height'] * 100 ?>%;
                                                width:<?= ($field['max_width'] ? (float)$field['max_width'] / $template['image_width'] * 100 : 20) ?>%;
                                                min-height:24px;
                                                transform:translate(-50%,-50%);"
                                         title="<?= e($field['field_label']) ?>">
                                        <?= e($field['field_label']) ?>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Status bar -->
                    <div class="flex items-center justify-between mt-2">
                        <p class="text-xs text-slate-500" id="statusBar">Drag markers to adjust positions. Double-click to edit properties.</p>
                        <p class="text-xs text-slate-400 font-mono" id="liveCoords" style="display:none;">X: — Y: —</p>
                    </div>
                </div>

                <!-- Right panel -->
                <div>
                    <h3 class="font-semibold text-navy mb-3">Template Info</h3>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Dimensions</dt><dd class="font-mono"><?= (int)$template['image_width'] ?> × <?= (int)$template['image_height'] ?> px</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">File</dt><dd class="font-mono truncate"><?= e(basename($template['file_path'])) ?></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><span class="badge bg-green-100 text-green-700">Active</span></dd></div>
                    </dl>

                    <h3 class="font-semibold text-navy mt-6 mb-3">Field Positions</h3>
                    <div class="space-y-3" id="fieldList">
                        <?php foreach ($fields as $field) { ?>
                        <div class="p-3 bg-slate-50 rounded-lg border transition-all" data-field="<?= e($field['field_key']) ?>">
                            <div class="font-medium text-navy"><?= e($field['field_label']) ?></div>
                            <div class="text-xs text-slate-500 font-mono mt-1 field-coords">
                                X: <?= (float)$field['x_position'] ?> | Y: <?= (float)$field['y_position'] ?>
                                | Size: <?= (float)$field['font_size'] ?>pt
                                | <?= e($field['font_weight']) ?> | <?= e($field['text_align']) ?>
                            </div>
                            <div class="flex gap-2 mt-2">
                                <button type="button" class="btn btn-ghost btn-xs text-brand edit-field"
                                        data-field='<?= htmlspecialchars(json_encode($field, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>'><i class="fa-solid fa-pen"></i> Edit</button>
                                <button type="button" class="btn btn-ghost btn-xs text-slate-500 pick-position hidden"
                                        data-field-key="<?= e($field['field_key']) ?>"
                                        title="Click on the image to set position for this field">
                                    <i class="fa-solid fa-crosshairs"></i> Pick
                                </button>
                            </div>
                        </div>
                        <?php } ?>
                    </div>

                    <button type="button" onclick="savePositions()" class="btn btn-primary mt-4 w-full"><i class="fa-solid fa-save"></i> Save Positions</button>
                </div>
            </div>
        </div>
    </div>
    <?php } else { ?>
    <!-- Upload Template -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Upload Certificate Template</h2>
        </div>
        <div class="card-body">
            <div class="max-w-xl">
                <form method="POST" action="<?= e(url('certificates/template/upload')) ?>" enctype="multipart/form-data" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="label">Certificate Template (PNG) <span class="text-red-500">*</span></label>
                        <input type="file" name="template_file" accept="image/png" required class="input">
                        <p class="text-xs text-slate-500 mt-1">Upload a PNG file (max 5MB). Recommended: 982 × 700 px.</p>
                    </div>
                    <button type="submit" class="btn btn-primary w-full"><i class="fa-solid fa-upload"></i> Upload Template</button>
                </form>
                <div class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">
                    <h4 class="font-semibold mb-2"><i class="fa-solid fa-circle-info mr-1"></i> Important</h4>
                    <ul class="list-disc list-inside space-y-1">
                        <li>The PNG is the <strong>exact background</strong> - it will NOT be modified</li>
                        <li>Only dynamic fields are overlaid: Student Name, Start Date, End Date</li>
                        <li>Use 982 × 700 px for best results (matches coordinate system)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <?php if ($template) { ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Generate Certificate</h2></div>
        <div class="card-body">
            <a href="<?= e(url('certificates/template/preview')) ?>" class="btn btn-primary"><i class="fa-solid fa-eye"></i> Preview & Export</a>
            <p class="text-sm text-slate-500 mt-2">Select a student, preview the certificate with their data, then generate PDF or PNG.</p>
        </div>
    </div>
    <?php } ?>
</div>

<!-- Assign Position Modal (shown after clicking in position mode) -->
<div id="assignModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" onclick="closeAssignModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 z-10">
            <h3 class="text-lg font-semibold text-navy mb-1">Assign Position</h3>
            <p class="text-sm text-slate-500 mb-4">Coordinates: <span id="assignCoordDisplay" class="font-mono font-bold text-navy"></span></p>
            <p class="text-sm text-slate-700 mb-3">Which field should use this position?</p>
            <div class="space-y-2" id="assignFieldList">
                <?php foreach ($fields as $field) { ?>
                <button type="button"
                        class="w-full text-left px-4 py-3 rounded-lg border hover:bg-brand/5 hover:border-brand transition-colors assign-field-btn"
                        data-field-key="<?= e($field['field_key']) ?>">
                    <div class="font-medium text-navy text-sm"><?= e($field['field_label']) ?></div>
                    <div class="text-xs text-slate-500 font-mono field-current-coords" data-field-key="<?= e($field['field_key']) ?>">
                        Currently: X: <?= (float)$field['x_position'] ?>, Y: <?= (float)$field['y_position'] ?>
                    </div>
                </button>
                <?php } ?>
            </div>
            <button type="button" onclick="closeAssignModal()" class="btn btn-secondary w-full mt-4">Cancel</button>
        </div>
    </div>
</div>

<!-- Replace Template Modal -->
<div id="replaceModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" onclick="closeReplaceModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full z-10">
            <form method="POST" action="<?= e(url('certificates/template/replace')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="template_id" id="replaceTemplateId" value="">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-navy mb-4">Replace Template</h3>
                    <p class="text-sm text-slate-500 mb-4">This will replace the current template image but keep field configurations.</p>
                    <div class="mb-4">
                        <label class="label">New Template (PNG) <span class="text-red-500">*</span></label>
                        <input type="file" name="template_file" accept="image/png" required class="input">
                    </div>
                    <div class="flex gap-3 justify-end">
                        <button type="button" onclick="closeReplaceModal()" class="btn btn-secondary">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Replace</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Field Modal -->
<div id="fieldModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" onclick="closeFieldModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full z-10">
            <form id="fieldForm" class="p-6 space-y-4">
                <input type="hidden" name="field_key" id="fieldKey">
                <input type="hidden" name="template_id" id="fieldTemplateId" value="<?= e($template['id'] ?? '') ?>">
                <h3 class="text-lg font-semibold text-navy mb-2">Edit Field</h3>
                <p class="text-sm font-medium text-brand mb-1" id="fieldLabel"></p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">X Position</label>
                        <input type="number" step="0.1" name="x_position" id="fieldX" required class="input">
                    </div>
                    <div>
                        <label class="label">Y Position</label>
                        <input type="number" step="0.1" name="y_position" id="fieldY" required class="input">
                    </div>
                    <div>
                        <label class="label">Font Size (pt)</label>
                        <input type="number" min="1" max="300" step="any" name="font_size" id="fieldFontSize" required class="input">
                    </div>
                    <div>
                        <label class="label">Font Weight</label>
                        <select name="font_weight" id="fieldFontWeight" class="input">
                            <option value="normal">Normal</option>
                            <option value="bold">Bold</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Text Align</label>
                        <select name="text_align" id="fieldTextAlign" class="input">
                            <option value="left">Left</option>
                            <option value="center">Center</option>
                            <option value="right">Right</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Text Color</label>
                        <input type="color" name="text_color" id="fieldTextColor" class="input h-10 cursor-pointer">
                    </div>
                    <div>
                        <label class="label">Max Width (px)</label>
                        <input type="number" step="1" name="max_width" id="fieldMaxWidth" class="input" placeholder="Optional">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_enabled" id="fieldEnabled" value="1" class="checkbox">
                            <span>Enabled</span>
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 justify-end pt-2">
                    <button type="button" onclick="closeFieldModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    // ── Constants ──────────────────────────────────────────────────────────
    const TEMPLATE_W = <?= (int)($template['image_width'] ?? 982) ?>;
    const TEMPLATE_H = <?= (int)($template['image_height'] ?? 700) ?>;
    let TEMPLATE_ID = <?= (int)($template['id'] ?? 0) ?>;
    const UPDATE_URL  = '<?= e(url("certificates/template/update-fields")) ?>';
    const CSRF_TOKEN  = '<?= e(csrf_token()) ?>';

    // ── State ──────────────────────────────────────────────────────────────
    let fieldsData = <?= json_encode(array_values($fields)) ?>;
    let positionMode = false;
    let pendingCoords = null; // {x, y} in cert pixels, set when user clicks in position mode
    let draggedField = null;
    let dragOffset = { x: 0, y: 0 };
    let imageLoaded = false;

    // ── DOM refs ───────────────────────────────────────────────────────────
    const imgEl        = document.getElementById('templatePreview');
    const container    = document.getElementById('imgContainer');
    const crosshairV   = document.getElementById('crosshairV');
    const crosshairH   = document.getElementById('crosshairH');
    const coordTooltip = document.getElementById('coordTooltip');
    const clickRing    = document.getElementById('clickRing');
    const scaleBtn     = document.getElementById('scaleBtn');
    const hintBar      = document.getElementById('positionModeHint');
    const liveCoords   = document.getElementById('liveCoords');
    const statusBar    = document.getElementById('statusBar');
    const rulerTop     = document.getElementById('rulerTop');
    const rulerLeft    = document.getElementById('rulerLeft');
    const assignModal  = document.getElementById('assignModal');

    // ── Image load ─────────────────────────────────────────────────────────
    window.onImageLoad = function () {
        imageLoaded = true;
        drawRulers();
    };
    // If already cached
    if (!imgEl) return;
    if (imgEl.complete) { container.classList.add('ready'); imageLoaded = true; drawRulers(); }

    // Redraw rulers on window resize
    window.addEventListener('resize', drawRulers);

    // ── Rulers ─────────────────────────────────────────────────────────────
    function drawRulers() {
        if (!imageLoaded || !rulerTop || !rulerLeft) return;

        const imgRect = imgEl.getBoundingClientRect();
        const renderedW = imgRect.width;
        const renderedH = imgRect.height;
        if (renderedW === 0 || renderedH === 0) return;

        // Top ruler
        rulerTop.width  = Math.round(renderedW);
        rulerTop.height = 20;
        const ctxT = rulerTop.getContext('2d');
        ctxT.clearRect(0, 0, rulerTop.width, 20);
        ctxT.fillStyle = '#f1f5f9';
        ctxT.fillRect(0, 0, rulerTop.width, 20);
        ctxT.strokeStyle = '#94a3b8';
        ctxT.fillStyle = '#64748b';
        ctxT.font = '9px monospace';
        ctxT.textAlign = 'center';

        const stepsCert = niceStep(TEMPLATE_W, renderedW);
        for (let cx = 0; cx <= TEMPLATE_W; cx += stepsCert) {
            const px = (cx / TEMPLATE_W) * renderedW;
            ctxT.beginPath();
            ctxT.moveTo(px, 20);
            const tickH = (cx % (stepsCert * 5) === 0) ? 8 : 4;
            ctxT.lineTo(px, 20 - tickH);
            ctxT.stroke();
            if (cx % (stepsCert * 5) === 0 && cx > 0) {
                ctxT.fillText(cx, px, 10);
            }
        }
        ctxT.beginPath(); ctxT.moveTo(0, 20); ctxT.lineTo(rulerTop.width, 20); ctxT.stroke();

        // Left ruler
        rulerLeft.width  = 20;
        rulerLeft.height = Math.round(renderedH);
        const ctxL = rulerLeft.getContext('2d');
        ctxL.clearRect(0, 0, 20, rulerLeft.height);
        ctxL.fillStyle = '#f1f5f9';
        ctxL.fillRect(0, 0, 20, rulerLeft.height);
        ctxL.strokeStyle = '#94a3b8';
        ctxL.fillStyle = '#64748b';
        ctxL.font = '9px monospace';
        ctxL.textAlign = 'right';

        const stepsCertY = niceStep(TEMPLATE_H, renderedH);
        for (let cy = 0; cy <= TEMPLATE_H; cy += stepsCertY) {
            const py = (cy / TEMPLATE_H) * renderedH;
            ctxL.beginPath();
            ctxL.moveTo(20, py);
            const tickW = (cy % (stepsCertY * 5) === 0) ? 8 : 4;
            ctxL.lineTo(20 - tickW, py);
            ctxL.stroke();
            if (cy % (stepsCertY * 5) === 0 && cy > 0) {
                ctxL.save();
                ctxL.translate(10, py);
                ctxL.rotate(-Math.PI / 2);
                ctxL.fillText(cy, 0, 0);
                ctxL.restore();
            }
        }
        ctxL.beginPath(); ctxL.moveTo(20, 0); ctxL.lineTo(20, rulerLeft.height); ctxL.stroke();
    }

    function niceStep(range, pixels) {
        // Target ~50px between major ticks
        const rawStep = range / (pixels / 50);
        const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
        const normalized = rawStep / magnitude;
        let nice = normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 5 ? 5 : 10;
        return Math.max(1, nice * magnitude);
    }

    // ── Coordinate helpers ─────────────────────────────────────────────────
    function getImgRect() {
        return imgEl.getBoundingClientRect();
    }

    function toCertCoords(clientX, clientY) {
        const r = getImgRect();
        const relX = clientX - r.left;
        const relY = clientY - r.top;
        const cx = Math.round((relX / r.width)  * TEMPLATE_W);
        const cy = Math.round((relY / r.height) * TEMPLATE_H);
        return {
            x: Math.max(0, Math.min(TEMPLATE_W, cx)),
            y: Math.max(0, Math.min(TEMPLATE_H, cy)),
            relX, relY
        };
    }

    // ── Position Mode ──────────────────────────────────────────────────────
    window.togglePositionMode = function () {
        positionMode = !positionMode;
        if (positionMode) {
            scaleBtn.classList.remove('btn-secondary');
            scaleBtn.classList.add('btn-primary');
            scaleBtn.innerHTML = '<i class="fa-solid fa-crosshairs"></i> Exit Position Mode';
            hintBar.classList.remove('hidden');
            liveCoords.style.display = 'block';
            statusBar.textContent = 'Position Mode: hover to inspect coordinates, click to assign to a field.';
            container.style.cursor = 'crosshair';
            // Show "Pick" buttons on field list
            document.querySelectorAll('.pick-position').forEach(b => b.classList.remove('hidden'));
            // Disable drag on markers while in position mode
            document.querySelectorAll('.field-marker').forEach(m => {
                m.style.pointerEvents = 'none';
            });
        } else {
            exitPositionMode();
        }
    };

    function exitPositionMode() {
        positionMode = false;
        scaleBtn.classList.add('btn-secondary');
        scaleBtn.classList.remove('btn-primary');
        scaleBtn.innerHTML = '<i class="fa-solid fa-crosshairs"></i> Position Mode';
        hintBar.classList.add('hidden');
        liveCoords.style.display = 'none';
        statusBar.textContent = 'Drag markers to adjust positions. Double-click to edit properties.';
        container.style.cursor = 'default';
        crosshairV.classList.add('hidden');
        crosshairH.classList.add('hidden');
        coordTooltip.classList.add('hidden');
        clickRing.classList.add('hidden');
        document.querySelectorAll('.pick-position').forEach(b => b.classList.add('hidden'));
        // Re-enable drag
        document.querySelectorAll('.field-marker').forEach(m => {
            m.style.pointerEvents = 'auto';
        });
    }

    // Esc key exits position mode
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (positionMode) exitPositionMode();
            closeAssignModal();
            closeFieldModal();
            closeReplaceModal();
        }
    });

    // ── Mouse events on image container ───────────────────────────────────
    container.addEventListener('mousemove', (e) => {
        if (!positionMode) return;

        const r = getImgRect();
        const relX = e.clientX - r.left;
        const relY = e.clientY - r.top;

        // Constrain within image bounds
        if (relX < 0 || relY < 0 || relX > r.width || relY > r.height) {
            crosshairV.classList.add('hidden');
            crosshairH.classList.add('hidden');
            coordTooltip.classList.add('hidden');
            return;
        }

        const coords = toCertCoords(e.clientX, e.clientY);

        // Crosshair lines
        crosshairV.classList.remove('hidden');
        crosshairH.classList.remove('hidden');
        crosshairV.style.left = relX + 'px';
        crosshairH.style.top  = relY + 'px';

        // Tooltip — keep inside container
        coordTooltip.classList.remove('hidden');
        coordTooltip.textContent = `X: ${coords.x}  Y: ${coords.y}`;
        let tipX = relX + 14;
        let tipY = relY - 8;
        // Prevent overflow right
        const tipW = coordTooltip.offsetWidth || 90;
        if (tipX + tipW > r.width) tipX = relX - tipW - 8;
        // Prevent overflow top
        if (tipY < 5) tipY = relY + 20;
        coordTooltip.style.left = tipX + 'px';
        coordTooltip.style.top  = tipY + 'px';

        // Live coords in status bar
        liveCoords.textContent = `X: ${coords.x}  Y: ${coords.y}`;
    });

    container.addEventListener('mouseleave', () => {
        if (!positionMode) return;
        crosshairV.classList.add('hidden');
        crosshairH.classList.add('hidden');
        coordTooltip.classList.add('hidden');
    });

    container.addEventListener('click', (e) => {
        if (!positionMode) return;
        // Ignore clicks on field markers
        if (e.target.closest('.field-marker')) return;

        const coords = toCertCoords(e.clientX, e.clientY);
        pendingCoords = { x: coords.x, y: coords.y };

        // Show click ring briefly
        clickRing.classList.remove('hidden');
        clickRing.style.left  = coords.relX + 'px';
        clickRing.style.top   = coords.relY + 'px';
        clickRing.style.opacity = '1';
        setTimeout(() => { clickRing.style.opacity = '0'; setTimeout(() => clickRing.classList.add('hidden'), 300); }, 600);

        // Open assign modal
        document.getElementById('assignCoordDisplay').textContent = `X: ${coords.x},  Y: ${coords.y}`;
        assignModal.classList.remove('hidden');
    });

    // ── "Pick" buttons in field list ───────────────────────────────────────
    document.querySelectorAll('.pick-position').forEach(btn => {
        btn.addEventListener('click', () => {
            // When user clicks Pick on a specific field, set up single-click assign for that field
            const fk = btn.dataset.fieldKey;
            showToast(`Click on the certificate where you want "${fk}" positioned`, 'info');
            // Override: next click will auto-assign to this field without modal
            container.once_assign_field = fk;
        });
    });

    // ── Assign Modal ───────────────────────────────────────────────────────
    document.querySelectorAll('.assign-field-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const fieldKey = btn.dataset.fieldKey;
            if (!pendingCoords) return;

            const field = fieldsData.find(f => f.field_key === fieldKey);
            if (!field) return;

            field.x_position = pendingCoords.x;
            field.y_position = pendingCoords.y;

            updateFieldDisplay(field);
            closeAssignModal();
            showToast(`"${field.field_label}" moved to X:${pendingCoords.x}, Y:${pendingCoords.y}`, 'success');

            // Auto-save
            await saveFieldToServer(field);
        });
    });

    window.closeAssignModal = function () {
        assignModal.classList.add('hidden');
        pendingCoords = null;
    };

    // ── Drag & Drop markers ────────────────────────────────────────────────
    document.querySelectorAll('.field-marker').forEach(marker => {
        marker.addEventListener('mousedown', startDrag);
        marker.addEventListener('dblclick', (e) => {
            const fieldKey = e.currentTarget.dataset.field;
            const field = fieldsData.find(f => f.field_key === fieldKey);
            if (field) openFieldModal(fieldsData.find(f => f.field_key === field.field_key) || field);
        });
    });

    function startDrag(e) {
        if (positionMode || e.button !== 0) return;
        draggedField = e.currentTarget;
        const rect = draggedField.getBoundingClientRect();
        dragOffset.x = e.clientX - rect.left - rect.width  / 2;
        dragOffset.y = e.clientY - rect.top  - rect.height / 2;
        draggedField.style.zIndex = 1000;
        draggedField.style.opacity = '0.8';
        document.addEventListener('mousemove', doDrag);
        document.addEventListener('mouseup', endDrag);
        e.preventDefault();
        e.stopPropagation();
    }

    function doDrag(e) {
        if (!draggedField) return;
        const r = getImgRect();
        let x = e.clientX - r.left - dragOffset.x;
        let y = e.clientY - r.top  - dragOffset.y;
        x = Math.max(0, Math.min(r.width,  x));
        y = Math.max(0, Math.min(r.height, y));
        draggedField.style.left      = x + 'px';
        draggedField.style.top       = y + 'px';
        draggedField.style.transform = 'translate(-50%, -50%)';

        // Show live coords in status bar while dragging
        const cx = Math.round((x / r.width)  * TEMPLATE_W);
        const cy = Math.round((y / r.height) * TEMPLATE_H);
        statusBar.textContent = `Dragging → X: ${cx}  Y: ${cy}`;
    }

    function endDrag() {
        if (!draggedField) return;
        const r = getImgRect();
        const fieldKey = draggedField.dataset.field;
        const left = parseFloat(draggedField.style.left) || 0;
        const top  = parseFloat(draggedField.style.top)  || 0;

        const certX = Math.round((left / r.width)  * TEMPLATE_W);
        const certY = Math.round((top  / r.height) * TEMPLATE_H);

        const field = fieldsData.find(f => f.field_key === fieldKey);
        if (field) {
            field.x_position = certX;
            field.y_position = certY;
            updateFieldDisplay(field);
        }

        draggedField.style.zIndex  = '';
        draggedField.style.opacity = '1';
        draggedField = null;
        statusBar.textContent = 'Drag markers to adjust positions. Double-click to edit properties.';
        document.removeEventListener('mousemove', doDrag);
        document.removeEventListener('mouseup', endDrag);
    }

    // ── Update field display ───────────────────────────────────────────────
    function updateFieldDisplay(field) {
        // Update marker position
        const marker = document.querySelector(`.field-marker[data-field="${field.field_key}"]`);
        if (marker) {
            marker.style.left = (field.x_position / TEMPLATE_W * 100) + '%';
            marker.style.top  = (field.y_position / TEMPLATE_H * 100) + '%';
        }
        // Update sidebar text
        const listItem = document.querySelector(`#fieldList [data-field="${field.field_key}"]`);
        if (listItem) {
            const coordEl = listItem.querySelector('.field-coords');
            if (coordEl) {
                coordEl.textContent = `X: ${Number(field.x_position).toFixed(1)} | Y: ${Number(field.y_position).toFixed(1)} | Size: ${field.font_size}pt | ${field.font_weight} | ${field.text_align}`;
            }
            // Highlight briefly
            listItem.style.background = '#eff6ff';
            setTimeout(() => { listItem.style.background = ''; }, 1000);
        }
        // Update assign modal current coords
        const coordSpan = document.querySelector(`.field-current-coords[data-field-key="${field.field_key}"]`);
        if (coordSpan) {
            coordSpan.textContent = `Currently: X: ${Number(field.x_position).toFixed(1)}, Y: ${Number(field.y_position).toFixed(1)}`;
        }
        // Update edit-field button data
        const editBtn = document.querySelector(`.edit-field[data-field*='"field_key":"${field.field_key}"']`);
        if (!editBtn) {
            // Try with single quotes in data attr (PHP json_encode uses double)
            document.querySelectorAll('.edit-field').forEach(btn => {
                try {
                    const d = JSON.parse(btn.dataset.field);
                    if (d.field_key === field.field_key) {
                        Object.assign(d, field);
                        btn.dataset.field = JSON.stringify(d);
                    }
                } catch(e) {}
            });
        }
    }

    // ── Modal: Replace ─────────────────────────────────────────────────────
    window.openReplaceModal = function () {
        document.getElementById('replaceTemplateId').value = TEMPLATE_ID;
        document.getElementById('replaceModal').classList.remove('hidden');
    };
    window.closeReplaceModal = function () {
        document.getElementById('replaceModal').classList.add('hidden');
    };

    // ── Modal: Edit Field ──────────────────────────────────────────────────
    window.openFieldModal = function (field) {
        document.getElementById('fieldKey').value       = field.field_key;
        document.getElementById('fieldLabel').textContent = field.field_label;
        document.getElementById('fieldX').value         = field.x_position;
        document.getElementById('fieldY').value         = field.y_position;
        document.getElementById('fieldFontSize').value  = field.font_size;
        document.getElementById('fieldFontWeight').value = field.font_weight;
        document.getElementById('fieldTextAlign').value = field.text_align;
        document.getElementById('fieldTextColor').value = field.text_color;
        document.getElementById('fieldMaxWidth').value  = field.max_width || '';
        document.getElementById('fieldEnabled').checked = (field.is_enabled == 1);
        document.getElementById('fieldModal').classList.remove('hidden');
    };
    window.closeFieldModal = function () {
        document.getElementById('fieldModal').classList.add('hidden');
    };

    // Edit field buttons
    document.querySelectorAll('.edit-field').forEach(btn => {
        btn.addEventListener('click', () => {
            try {
                const field = JSON.parse(btn.dataset.field);
                openFieldModal(fieldsData.find(f => f.field_key === field.field_key) || field);
            } catch(e) { showToast('Error reading field data', 'error'); }
        });
    });

    // Field form submit
    document.getElementById('fieldForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const data = Object.fromEntries(fd.entries());
        data.is_enabled = fd.has('is_enabled') ? 1 : 0;
        ['x_position', 'y_position', 'font_size'].forEach(k => { if (data[k] !== '') data[k] = parseFloat(data[k]); });
        if (data.max_width !== '') data.max_width = parseFloat(data.max_width); else data.max_width = null;

        try {
            const res = await fetch(UPDATE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify({ template_id: TEMPLATE_ID, fields: { [data.field_key]: data } })
            });
            const result = await res.json();
            if (result.template_id) TEMPLATE_ID = result.template_id;
            if (result.success) {
                const field = fieldsData.find(f => f.field_key === data.field_key);
                if (field) { Object.assign(field, data); updateFieldDisplay(field); }
                closeFieldModal();
                showToast('Field updated', 'success');
            } else {
                showToast(result.message || 'Failed to update', 'error');
            }
        } catch (err) { showToast('Network error: ' + err.message, 'error'); }
    });

    // ── Save all positions ─────────────────────────────────────────────────
    window.savePositions = async function () {
        const payload = {};
        fieldsData.forEach(f => {
            payload[f.field_key] = {
                x_position: f.x_position, y_position: f.y_position,
                font_size: f.font_size, font_family: f.font_family,
                font_weight: f.font_weight, text_align: f.text_align,
                text_color: f.text_color, max_width: f.max_width,
                is_enabled: f.is_enabled
            };
        });
        try {
            const res = await fetch(UPDATE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify({ template_id: TEMPLATE_ID, fields: payload })
            });
            const result = await res.json();
            if (result.template_id) TEMPLATE_ID = result.template_id;
            showToast(result.success ? 'All positions saved' : (result.message || 'Failed'), result.success ? 'success' : 'error');
        } catch (err) { showToast('Network error: ' + err.message, 'error'); }
    };

    // ── Auto-save single field ─────────────────────────────────────────────
    async function saveFieldToServer(field) {
        try {
            const res = await fetch(UPDATE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify({ template_id: TEMPLATE_ID, fields: { [field.field_key]: {
                    x_position: field.x_position, y_position: field.y_position,
                    font_size: field.font_size, font_family: field.font_family,
                    font_weight: field.font_weight, text_align: field.text_align,
                    text_color: field.text_color, max_width: field.max_width,
                    is_enabled: field.is_enabled
                }}})
            });
            const result = await res.json();
            if (result.template_id) TEMPLATE_ID = result.template_id;
            if (!result.success) showToast('Auto-save failed: ' + (result.message || ''), 'error');
        } catch (err) { showToast('Auto-save error', 'error'); }
    }

    // ── Toast ──────────────────────────────────────────────────────────────
    window.showToast = function (message, type = 'info') {
        const existing = document.getElementById('siwesToast');
        if (existing) existing.remove();
        const toast = document.createElement('div');
        toast.id = 'siwesToast';
        toast.className = `fixed bottom-4 right-4 z-[9999] px-4 py-3 rounded-lg shadow-lg text-white text-sm flex items-center gap-2 transition-opacity`;
        toast.style.background = type === 'success' ? '#16a34a' : type === 'error' ? '#dc2626' : '#2563eb';
        toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-check' : type === 'error' ? 'fa-xmark' : 'fa-circle-info'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 400); }, 3000);
    };

})();
</script>
