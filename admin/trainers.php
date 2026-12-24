<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Trainer Management', 'trainers', $user);
?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add New Trainer</h2></div>
        <div class="card-body">
            <form id="trainerForm" class="stack-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tr_name">Full Name *</label>
                        <input type="text" id="tr_name" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="tr_email">Email *</label>
                        <input type="email" id="tr_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="tr_mobile">Mobile No *</label>
                        <input type="text" id="tr_mobile" name="mobile_no" required>
                    </div>
                    <div class="form-group">
                        <label for="tr_spec">Specialization *</label>
                        <input type="text" id="tr_spec" name="specialization" required placeholder="e.g. Strength & Conditioning">
                    </div>
                </div>
                <div class="form-group">
                    <label for="tr_avail">Availability</label>
                    <input type="text" id="tr_avail" name="availability" value="Mon-Sat, 6:00 AM - 2:00 PM">
                </div>
                <button type="submit" class="btn btn-primary">Add Trainer</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Assign Trainer to Member</h2></div>
        <div class="card-body">
            <form id="assignTrainerForm" class="stack-form">
                <div class="form-group">
                    <label for="at_member_id">Member *</label>
                    <select id="at_member_id" name="member_id" required></select>
                </div>
                <div class="form-group">
                    <label for="at_trainer_id">Trainer *</label>
                    <select id="at_trainer_id" name="trainer_id" required></select>
                </div>
                <div class="form-group">
                    <label for="at_date">Assigned Date *</label>
                    <input type="date" id="at_date" name="assigned_on" required value="<?= e(date('Y-m-d')) ?>">
                </div>
                <button type="submit" class="btn btn-success">Assign Trainer</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Trainers Directory</h2></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Name</th><th>Specialization</th><th>Contact</th><th>Availability</th><th>Assigned Members</th><th>Status</th></tr></thead>
            <tbody id="trainersTableBody"><tr><td colspan="6">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Active Trainer Assignments</h2></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Member</th><th>Trainer</th><th>Specialization</th><th>Assigned On</th><th>Status</th></tr></thead>
            <tbody id="assignmentsTableBody"><tr><td colspan="5">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'trainers';</script>
<?php render_footer(['assets/js/admin.js']); ?>
