<?php /** @var array|null $student @var array $batches @var array $managers @var array $instructors @var array $statuses */ ?>
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $student ? 'Edit Student' : 'Register Student' ?></h1>
            <p class="text-sm text-slate-500"><?= $student ? 'Update the profile of ' . e(($student['first_name'] . ' ' . $student['last_name'])) : 'Create a new SIWES student profile.' ?></p>
        </div>
        <a href="<?= e(url('students')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= $student ? e(url('students/' . $student['id'] . '/update')) : e(url('students')) ?>" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>

        <div class="card">
            <h2 class="mb-4 text-base font-bold text-navy"><i class="fa-solid fa-user mr-2 text-brand"></i>Biographical Information</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="first_name">First Name <span class="text-red-500">*</span></label>
                    <input id="first_name" name="first_name" required value="<?= e(old('first_name', $student['first_name'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="middle_name">Middle Name</label>
                    <input id="middle_name" name="middle_name" value="<?= e(old('middle_name', $student['middle_name'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="last_name">Last Name <span class="text-red-500">*</span></label>
                    <input id="last_name" name="last_name" required value="<?= e(old('last_name', $student['last_name'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="gender">Gender</label>
                    <select id="gender" name="gender" class="input">
                        <option value="">Select</option>
                        <?php foreach (['male', 'female', 'other'] as $g) { ?>
                        <option value="<?= $g ?>" <?= old('gender', $student['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e(ucfirst($g)) ?></option>
                        <?php } ?>
                    </select></div>
                <div><label class="label" for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="<?= e(old('date_of_birth', $student['date_of_birth'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="phone">Phone</label>
                    <input id="phone" name="phone" value="<?= e(old('phone', $student['phone'] ?? '')) ?>" placeholder="+234..." class="input"></div>
                <div class="sm:col-span-2"><label class="label" for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e(old('email', $student['email'] ?? '')) ?>" class="input"></div>
                <div class="sm:col-span-2"><label class="label" for="address">Address</label>
                    <input id="address" name="address" value="<?= e(old('address', $student['address'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="photo">Profile Photo</label>
                    <input type="file" id="photo" name="photo" accept="image/*" class="input"></div>
                <?php if (!$student) { ?>
                <div><label class="label" for="role_slug">Account Role <span class="text-red-500">*</span></label>
                    <select id="role_slug" name="role_slug" required class="input">
                        <?php foreach (array_filter($roles, fn($r) => $r['slug'] === 'student') as $r) { ?>
                        <option value="<?= e($r['slug']) ?>" <?= (old('role_slug', 'student') === $r['slug']) ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $r['name']))) ?></option>
                        <?php } ?>
                    </select>
                    <p class="mt-1 text-xs text-slate-400">Students are granted the Student role on the login account created for this profile.</p></div>
                <?php } ?>
            </div>
        </div>

        <div class="card">
            <h2 class="mb-4 text-base font-bold text-navy"><i class="fa-solid fa-graduation-cap mr-2 text-brand"></i>Institution Details</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="institution">Institution</label>
                    <input id="institution" name="institution" value="<?= e(old('institution', $student['institution'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="department">Department</label>
                    <input id="department" name="department" value="<?= e(old('department', $student['department'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="course">Course</label>
                    <input id="course" name="course" value="<?= e(old('course', $student['course'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="level">Level</label>
                    <input id="level" name="level" value="<?= e(old('level', $student['level'] ?? '')) ?>" placeholder="300 Level" class="input"></div>
                <div class="sm:col-span-2"><label class="label" for="matric_no">Matriculation Number</label>
                    <input id="matric_no" name="matric_no" value="<?= e(old('matric_no', $student['matric_no'] ?? '')) ?>" class="input"></div>
            </div>
        </div>

        <div class="card">
            <h2 class="mb-4 text-base font-bold text-navy"><i class="fa-solid fa-briefcase mr-2 text-brand"></i>Training Information</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="siwes_start_date">SIWES Start Date</label>
                    <input type="date" id="siwes_start_date" name="siwes_start_date" value="<?= e(old('siwes_start_date', $student['siwes_start_date'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="siwes_end_date">SIWES End Date</label>
                    <input type="date" id="siwes_end_date" name="siwes_end_date" value="<?= e(old('siwes_end_date', $student['siwes_end_date'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="duration_months">Duration (months)</label>
                    <select id="duration_months" name="duration_months" class="input">
                        <?php foreach ([3, 4, 5, 6] as $m) { ?>
                        <option value="<?= $m ?>" <?= (int) old('duration_months', $student['duration_months'] ?? 3) === $m ? 'selected' : '' ?>><?= $m ?> months</option>
                        <?php } ?>
                    </select></div>
                <div><label class="label" for="training_status">Training Status</label>
                    <select id="training_status" name="training_status" class="input">
                        <?php foreach ($statuses as $s) { ?>
                        <option value="<?= $s ?>" <?= old('training_status', $student['training_status'] ?? 'pending') === $s ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option>
                        <?php } ?>
                    </select></div>
                <div><label class="label" for="batch_id">Batch <span class="text-red-500">*</span></label>
                    <select id="batch_id" name="batch_id" required class="input">
                        <option value="" <?= !$student && !old('batch_id') ? 'selected' : '' ?>>Select batch</option>
                        <?php foreach ($batches as $b) { ?>
                        <option value="<?= (int) $b['id'] ?>" <?= (int) old('batch_id', $student['batch_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                        <?php } ?>
                    </select></div>
                <div><label class="label" for="primary_manager_id">Primary Manager <span class="text-red-500">*</span></label>
                    <select id="primary_manager_id" name="primary_manager_id" required class="input">
                        <option value="" <?= !$student && !old('primary_manager_id') ? 'selected' : '' ?>>Select manager</option>
                        <?php foreach ($managers as $m) { ?>
                        <option value="<?= (int) $m['id'] ?>" <?= (int) old('primary_manager_id', $student['primary_manager_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?> (<?= e($m['specialization']) ?>)</option>
                        <?php } ?>
                    </select></div>
                <div><label class="label" for="secondary_instructor_id">Secondary Instructor</label>
                    <select id="secondary_instructor_id" name="secondary_instructor_id" class="input">
                        <option value="">None</option>
                        <?php foreach ($instructors as $ins) { ?>
                        <option value="<?= (int) $ins['id'] ?>" <?= (int) old('secondary_instructor_id', $student['secondary_instructor_id'] ?? 0) === (int) $ins['id'] ? 'selected' : '' ?>><?= e($ins['full_name']) ?></option>
                        <?php } ?>
                    </select></div>
            </div>
        </div>

        <div class="card">
            <h2 class="mb-4 text-base font-bold text-navy"><i class="fa-solid fa-phone-volume mr-2 text-brand"></i>Emergency Contact</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="emergency_contact">Contact Name</label>
                    <input id="emergency_contact" name="emergency_contact" value="<?= e(old('emergency_contact', $student['emergency_contact'] ?? '')) ?>" class="input"></div>
                <div><label class="label" for="emergency_phone">Contact Phone</label>
                    <input id="emergency_phone" name="emergency_phone" value="<?= e(old('emergency_phone', $student['emergency_phone'] ?? '')) ?>" class="input"></div>
                <div class="sm:col-span-2"><label class="label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3" class="input"><?= e(old('notes', $student['notes'] ?? '')) ?></textarea></div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="<?= e($student ? url('students/' . $student['id']) : url('students')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> <?= $student ? 'Save Changes' : 'Register Student' ?></button>
        </div>
    </form>
</div>