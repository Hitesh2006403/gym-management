<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Admin Dashboard', 'dashboard', $user);
?>
<div class="kpi-grid" id="dashboardKpis">
    <div class="kpi-card"><div class="kpi-label">Total Members</div><div class="kpi-value" id="kpiTotalMembers">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Active Memberships</div><div class="kpi-value" id="kpiActiveMs">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Expired Memberships</div><div class="kpi-value" id="kpiExpiredMs">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Active Trainers</div><div class="kpi-value" id="kpiTrainers">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Today's Attendance</div><div class="kpi-value" id="kpiAttendance">—</div></div>
    <div class="kpi-card"><div class="kpi-label">Monthly Revenue</div><div class="kpi-value" id="kpiRevenue">—</div></div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
    </div>
    <div class="card-body toolbar">
        <a href="members.php" class="btn btn-primary">+ Register Member</a>
        <a href="memberships.php" class="btn btn-outline">Assign / Renew Plan</a>
        <a href="payments.php" class="btn btn-outline">Record Payment</a>
        <a href="attendance.php" class="btn btn-outline">Mark Attendance</a>
        <a href="trainers.php" class="btn btn-outline">Assign Trainer</a>
        <a href="workouts.php" class="btn btn-outline">Create Workout Plan</a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Recent Registrations</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>Joined</th><th>Status</th></tr></thead>
                <tbody id="recentMembersBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Recent Payments</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Receipt</th><th>Member</th><th>Amount</th><th>Method</th></tr></thead>
                <tbody id="recentPaymentsBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Today's Check-Ins</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Member</th><th>Check-In</th><th>Check-Out</th></tr></thead>
                <tbody id="todayCheckinsBody"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Expiry &amp; Renewal Alerts</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Member</th><th>Plan</th><th>Expiry</th><th>Status</th></tr></thead>
                <tbody id="alertsBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>window.ADMIN_PAGE = 'dashboard';</script>
<?php render_footer(['assets/js/admin.js']); ?>
