<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$tagline = Setting::get('app.tagline', 'SIWES Training Management System');
$old = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']); // refill once, so the details do not stay after a successful application
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register for SIWES - <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/fontawesome/all.min.css') ?>">
</head>
<body class="font-sans antialiased bg-slate-50 min-h-screen">
    <div class="min-h-screen flex items-center justify-center px-6 py-12">
        <!-- Registration Form - Full Width -->
        <div class="w-full max-w-3xl">
            <div class="mb-8 text-center">
                <a href="<?= e(BASE_URL . '/') ?>" class="inline-flex items-center gap-2 text-slate-500 hover:text-navy text-sm font-medium mb-6">
                    <i class="fa-solid fa-arrow-left"></i> Back to Home
                </a>
                <div class="w-24 h-24 rounded-2xl bg-brand/10 flex items-center justify-center mx-auto mb-6 shadow-xl">
                    <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="<?= e($appName) ?>" class="h-18 w-18 rounded-xl object-contain p-1">
                </div>
                <h1 class="text-4xl font-extrabold tracking-tight mb-4 text-navy">
                    Register for Industrial Training
                </h1>
                <p class="text-lg text-slate-600 max-w-xl mx-auto mb-8">
                    Fill in your details to apply for the SIWES program. You'll receive a verification email after submission.
                </p>
            </div>

            <div class="bg-white rounded-2xl shadow-card ring-1 ring-slate-100 p-6 lg:p-8">
                    <form method="POST" action="<?= e(url('register')) ?>" class="space-y-5" enctype="multipart/form-data" autocomplete="off" novalidate>
                        <?= csrf_field() ?>

                        <?php $flashes = take_flashes(); if ($flashes): ?>
                        <div id="flash-container" class="mb-4">
                            <?php foreach ($flashes as $f): ?>
                            <div class="p-3 rounded-xl text-sm flex items-center gap-2
                                <?= $f['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : '' ?>
                                <?= $f['type'] === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : '' ?>
                                <?= $f['type'] === 'info' ? 'bg-blue-50 text-blue-700 border border-blue-200' : '' ?>
                                <?= $f['type'] === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : '' ?>">
                                <i class="fa-solid
                                    <?= $f['type'] === 'error' ? 'fa-circle-exclamation text-red-500' : '' ?>
                                    <?= $f['type'] === 'success' ? 'fa-circle-check text-green-500' : '' ?>
                                    <?= $f['type'] === 'info' ? 'fa-circle-info text-blue-500' : '' ?>
                                    <?= $f['type'] === 'warning' ? 'fa-triangle-exclamation text-amber-500' : '' ?>"></i>
                                <span><?= e($f['message']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Honeypot field (hidden from users) -->
                        <input type="text" name="website" tabindex="-1" autocomplete="off" style="display:none;" aria-hidden="true">

                        <!-- Personal Information -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-user text-brand"></i> Personal Information
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="first_name" class="mb-1.5 block text-sm font-semibold text-navy">First Name <span class="text-red-500">*</span></label>
                                    <input type="text" id="first_name" name="first_name" required
                                           value="<?= e($old['first_name'] ?? '') ?>"
                                           placeholder="John"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="middle_name" class="mb-1.5 block text-sm font-semibold text-navy">Middle Name</label>
                                    <input type="text" id="middle_name" name="middle_name"
                                           value="<?= e($old['middle_name'] ?? '') ?>"
                                           placeholder="Michael"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="last_name" class="mb-1.5 block text-sm font-semibold text-navy">Last Name <span class="text-red-500">*</span></label>
                                    <input type="text" id="last_name" name="last_name" required
                                           value="<?= e($old['last_name'] ?? '') ?>"
                                           placeholder="Doe"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="gender" class="mb-1.5 block text-sm font-semibold text-navy">Gender</label>
                                    <select id="gender" name="gender" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                        <option value="">Select Gender</option>
                                        <option value="male" <?= ($old['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                        <option value="female" <?= ($old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                        <option value="other" <?= ($old['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="date_of_birth" class="mb-1.5 block text-sm font-semibold text-navy">Date of Birth</label>
                                    <input type="date" id="date_of_birth" name="date_of_birth"
                                           value="<?= e($old['date_of_birth'] ?? '') ?>"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="phone" class="mb-1.5 block text-sm font-semibold text-navy">Phone Number <span class="text-red-500">*</span></label>
                                    <input type="tel" id="phone" name="phone" required
                                           value="<?= e($old['phone'] ?? '') ?>"
                                           placeholder="08012345678"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-envelope text-brand"></i> Contact Information
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="email" class="mb-1.5 block text-sm font-semibold text-navy">Email Address <span class="text-red-500">*</span></label>
                                    <input type="email" id="email" name="email" required
                                           value="<?= e($old['email'] ?? '') ?>"
                                           placeholder="john.doe@example.com"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="address" class="mb-1.5 block text-sm font-semibold text-navy">Residential Address</label>
                                    <textarea id="address" name="address" rows="2"
                                              class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15"><?= e($old['address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-graduation-cap text-brand"></i> Academic Information
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="institution" class="mb-1.5 block text-sm font-semibold text-navy">Institution <span class="text-red-500">*</span></label>
                                    <input type="text" id="institution" name="institution" required
                                           value="<?= e($old['institution'] ?? '') ?>"
                                           placeholder="Federal University of Technology"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="department" class="mb-1.5 block text-sm font-semibold text-navy">Department</label>
                                    <input type="text" id="department" name="department"
                                           value="<?= e($old['department'] ?? '') ?>"
                                           placeholder="Computer Science"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="course" class="mb-1.5 block text-sm font-semibold text-navy">Course <span class="text-red-500">*</span></label>
                                    <input type="text" id="course" name="course" required
                                           value="<?= e($old['course'] ?? '') ?>"
                                           placeholder="B.Sc. Computer Science"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="level" class="mb-1.5 block text-sm font-semibold text-navy">Level</label>
                                    <input type="text" id="level" name="level"
                                           value="<?= e($old['level'] ?? '') ?>"
                                           placeholder="300 Level"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="matric_no" class="mb-1.5 block text-sm font-semibold text-navy">Matriculation Number <span class="text-red-500">*</span></label>
                                    <input type="text" id="matric_no" name="matric_no" required
                                           value="<?= e($old['matric_no'] ?? '') ?>"
                                           placeholder="FUT/2021/CS/001"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                            </div>
                        </div>

                        <!-- SIWES Details -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-calendar-days text-brand"></i> SIWES Training Details
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="siwes_start_date" class="mb-1.5 block text-sm font-semibold text-navy">Start Date <span class="text-red-500">*</span></label>
                                    <input type="date" id="siwes_start_date" name="siwes_start_date" required
                                           value="<?= e($old['siwes_start_date'] ?? '') ?>"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="siwes_end_date" class="mb-1.5 block text-sm font-semibold text-navy">End Date <span class="text-red-500">*</span></label>
                                    <input type="date" id="siwes_end_date" name="siwes_end_date" required
                                           value="<?= e($old['siwes_end_date'] ?? '') ?>"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="duration_months" class="mb-1.5 block text-sm font-semibold text-navy">Duration (Months)</label>
                                    <input type="number" id="duration_months" name="duration_months" min="1" max="12"
                                           value="<?= e($old['duration_months'] ?? '3') ?>"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="preferred_batch_id" class="mb-1.5 block text-sm font-semibold text-navy">Preferred Batch</label>
                                    <select id="preferred_batch_id" name="preferred_batch_id" class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                        <option value="">Select Batch (Optional)</option>
                                        <?php foreach ($batches as $batch): ?>
                                            <option value="<?= $batch['id'] ?>" <?= ($old['preferred_batch_id'] ?? '') == $batch['id'] ? 'selected' : '' ?>>
                                                <?= e($batch['name']) ?> (<?= e($batch['start_date']) ?> - <?= e($batch['end_date']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500">Final batch assignment is done by admin after approval.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Emergency Contact -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-phone-volume text-brand"></i> Emergency Contact
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="emergency_contact" class="mb-1.5 block text-sm font-semibold text-navy">Contact Name</label>
                                    <input type="text" id="emergency_contact" name="emergency_contact"
                                           value="<?= e($old['emergency_contact'] ?? '') ?>"
                                           placeholder="Jane Doe"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                                <div>
                                    <label for="emergency_phone" class="mb-1.5 block text-sm font-semibold text-navy">Contact Phone</label>
                                    <input type="tel" id="emergency_phone" name="emergency_phone"
                                           value="<?= e($old['emergency_phone'] ?? '') ?>"
                                           placeholder="08012345678"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                                </div>
                            </div>
                        </div>

                        <!-- Photo Upload -->
                        <div class="border-t border-slate-100 pt-6">
                            <h3 class="text-lg font-bold text-navy mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-camera text-brand"></i> Passport Photo
                            </h3>
                            <div class="flex items-center gap-4">
                                <label for="photo" class="cursor-pointer flex flex-col items-center justify-center w-24 h-24 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 transition hover:border-brand hover:bg-brand/5">
                                    <i class="fa-solid fa-cloud-arrow-up text-2xl text-slate-400 mb-1"></i>
                                    <span class="text-xs text-slate-600">Upload Photo</span>
                                </label>
                                <input type="file" id="photo" name="photo" accept="image/*" class="hidden" onchange="previewPhoto(this)">
                                <div class="flex-1">
                                    <p class="text-sm text-slate-600">JPG or PNG, max 2MB. Used for your student ID and certificates.</p>
                                    <img id="photo-preview" src="#" alt="Photo preview" class="mt-3 h-24 w-20 rounded-lg object-cover border border-slate-200 hidden">
                                </div>
                            </div>
                        </div>

                        <!-- Additional Notes -->
                        <div class="border-t border-slate-100 pt-6">
                            <label for="notes" class="mb-1.5 block text-sm font-semibold text-navy">Additional Notes</label>
                            <textarea id="notes" name="notes" rows="3" placeholder="Any additional information you'd like to share..."
                                      class="w-full rounded-xl border border-slate-200 bg-white py-3 px-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15"><?= e($old['notes'] ?? '') ?></textarea>
                        </div>

                        <!-- Submit -->
                        <div class="pt-4 border-t border-slate-100">
                            <button type="submit"
                                    class="group relative flex w-full items-center justify-center gap-2 rounded-xl bg-brand py-4 text-base font-bold text-white shadow-lg transition hover:bg-brand-600 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-brand/30">
                                <i class="fa-solid fa-paper-plane transition group-hover:translate-x-0.5"></i>
                                Submit Application
                            </button>
                            <p class="mt-4 text-center text-xs text-slate-500">
                                By submitting, you agree to our terms and confirm the information provided is accurate.
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewPhoto(input) {
            const preview = document.getElementById('photo-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.classList.add('hidden');
            }
        }

        // Client-side validation for dates
        document.addEventListener('DOMContentLoaded', function() {
            const startDate = document.getElementById('siwes_start_date');
            const endDate = document.getElementById('siwes_end_date');

            if (startDate && endDate) {
                startDate.addEventListener('change', function() {
                    if (endDate.value && endDate.value <= this.value) {
                        endDate.value = '';
                    }
                    endDate.min = this.value;
                });
            }
        });
    </script>
</body>
</html>