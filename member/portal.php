<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('member');
render_header('My Fitness Portal', 'member_portal', $user);
?>
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Member ID</div>
        <div class="kpi-value" id="mpMemberCode" style="font-size:20px;">—</div>
        <div class="kpi-sub" id="mpGoal">Goal: —</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Current Plan</div>
        <div class="kpi-value" id="mpPlanName" style="font-size:20px;">—</div>
        <div class="kpi-sub" id="mpPlanValidity">Validity: —</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pending Balance</div>
        <div class="kpi-value" id="mpPendingBalance">—</div>
        <div class="kpi-sub" id="mpMembershipStatus">Status: —</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Assigned Trainer</div>
        <div class="kpi-value" id="mpTrainerName" style="font-size:20px;">—</div>
        <div class="kpi-sub" id="mpTrainerSpec">—</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">My Assigned Workout Plans</h2></div>
        <div class="card-body" id="mpWorkoutsContainer">Loading...</div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">My Membership History</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Plan</th><th>Start</th><th>Expiry</th><th>Fee</th><th>Paid</th><th>Status</th></tr></thead>
                <tbody id="mpMembershipsBody"><tr><td colspan="6">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">My Payment History</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Receipt</th><th>Plan</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
                <tbody id="mpPaymentsBody"><tr><td colspan="5">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">My Attendance History</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Date</th><th>Check-In</th><th>Check-Out</th></tr></thead>
                <tbody id="mpAttendanceBody"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<?php render_footer(['assets/js/member.js']); ?>
