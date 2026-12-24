<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Attendance Management', 'attendance', $user);
?>
<div class="card">
    <div class="card-header"><h2 class="card-title">Mark Daily Check-In</h2></div>
    <div class="card-body">
        <form id="checkInForm" class="form-grid">
            <div class="form-group">
                <label for="att_member_id">Member *</label>
                <select id="att_member_id" name="member_id" required></select>
            </div>
            <div class="form-group">
                <label for="att_date">Date *</label>
                <input type="date" id="att_date" name="attendance_date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label for="att_time">Check-In Time *</label>
                <input type="time" id="att_time" name="check_in" required value="<?= e(date('H:i')) ?>">
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">Check In Member</button>
            </div>
        </form>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daily Attendance</h2>
            <input type="date" id="attFilterDate" value="<?= e(date('Y-m-d')) ?>" style="width:160px;">
        </div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Member</th><th>Check-In</th><th>Check-Out</th><th>Action</th></tr></thead>
                <tbody id="dailyAttendanceBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Attendance History</h2>
            <select id="attFilterMember" style="width:200px;">
                <option value="">All Members</option>
            </select>
        </div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Date</th><th>Member</th><th>In</th><th>Out</th></tr></thead>
                <tbody id="attendanceHistoryBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>window.ADMIN_PAGE = 'attendance';</script>
<?php render_footer(['assets/js/admin.js']); ?>
