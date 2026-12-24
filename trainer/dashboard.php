<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('trainer');
render_header('Trainer Portal', 'trainer_dashboard', $user);
?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">My Assigned Members</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Member ID</th><th>Name</th><th>Fitness Goal</th><th>Mobile</th><th>Assigned On</th></tr></thead>
                <tbody id="trAssignedMembersBody"><tr><td colspan="5">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Create Workout Plan for Assigned Member</h2></div>
        <div class="card-body">
            <form id="trainerWorkoutForm" class="stack-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tw_member_id">Assigned Member *</label>
                        <select id="tw_member_id" name="member_id" required></select>
                    </div>
                    <div class="form-group">
                        <label for="tw_title">Plan Title *</label>
                        <input type="text" id="tw_title" name="plan_title" required placeholder="e.g. Core & Strength">
                    </div>
                    <div class="form-group">
                        <label for="tw_schedule">Schedule *</label>
                        <input type="text" id="tw_schedule" name="schedule" required placeholder="Mon / Wed / Fri - 6:30 AM">
                    </div>
                    <div class="form-group">
                        <label for="tw_start_date">Start Date *</label>
                        <input type="date" id="tw_start_date" name="start_date" required value="<?= e(date('Y-m-d')) ?>">
                    </div>
                </div>
                <div id="twExerciseRows" class="stack-form">
                    <div class="form-grid exercise-row">
                        <input type="text" class="ex-name" placeholder="Exercise name" required>
                        <input type="text" class="ex-sets" placeholder="Sets" required>
                        <input type="text" class="ex-reps" placeholder="Reps" required>
                        <button type="button" class="btn btn-outline btn-sm" id="twAddExBtn">+ Row</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Workout Plan</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Workout Plans Created by Me</h2></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Member</th><th>Plan Title</th><th>Schedule</th><th>Exercises</th><th>Start Date</th></tr></thead>
            <tbody id="trWorkoutsBody"><tr><td colspan="5">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<?php render_footer(['assets/js/trainer.js']); ?>
