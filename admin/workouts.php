<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Workout Plan Management', 'workouts', $user);
?>
<div class="card">
    <div class="card-header"><h2 class="card-title">Create Workout Routine</h2></div>
    <div class="card-body">
        <form id="workoutForm" class="stack-form">
            <div class="form-grid">
                <div class="form-group">
                    <label for="wk_member_id">Member *</label>
                    <select id="wk_member_id" name="member_id" required></select>
                </div>
                <div class="form-group">
                    <label for="wk_trainer_id">Trainer *</label>
                    <select id="wk_trainer_id" name="trainer_id" required></select>
                </div>
                <div class="form-group">
                    <label for="wk_title">Plan Title *</label>
                    <input type="text" id="wk_title" name="plan_title" required placeholder="e.g. Upper Body Strength">
                </div>
                <div class="form-group">
                    <label for="wk_schedule">Schedule *</label>
                    <input type="text" id="wk_schedule" name="schedule" required placeholder="e.g. Mon / Wed / Fri - 7:00 AM">
                </div>
                <div class="form-group">
                    <label for="wk_start_date">Start Date *</label>
                    <input type="date" id="wk_start_date" name="start_date" required value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>

            <div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <label style="font-size:12px;font-weight:600;">Exercises *</label>
                    <button type="button" class="btn btn-outline btn-sm" id="addExerciseRowBtn">+ Add Exercise</button>
                </div>
                <div id="exerciseRows" class="stack-form">
                    <div class="form-grid exercise-row">
                        <input type="text" class="ex-name" placeholder="Exercise name (e.g. Bench Press)" required>
                        <input type="text" class="ex-sets" placeholder="Sets (e.g. 4)" required>
                        <input type="text" class="ex-reps" placeholder="Reps (e.g. 8-10)" required>
                        <button type="button" class="btn btn-danger btn-sm remove-ex-btn">Remove</button>
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Save Workout Plan</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Assigned Workout Plans</h2></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Member</th><th>Trainer</th><th>Plan Title</th><th>Schedule</th><th>Exercises</th><th>Start Date</th><th>Action</th></tr></thead>
            <tbody id="workoutsTableBody"><tr><td colspan="7">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'workouts';</script>
<?php render_footer(['assets/js/admin.js']); ?>
