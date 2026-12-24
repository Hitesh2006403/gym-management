<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Membership Management', 'memberships', $user);
?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Assign / Renew Membership</h2></div>
        <div class="card-body">
            <form id="assignMembershipForm" class="stack-form">
                <div class="form-group">
                    <label for="ms_member_id">Select Member *</label>
                    <select id="ms_member_id" name="member_id" required></select>
                </div>
                <div class="form-group">
                    <label for="ms_plan_id">Select Plan *</label>
                    <select id="ms_plan_id" name="plan_id" required></select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="ms_start_date">Start Date *</label>
                        <input type="date" id="ms_start_date" name="start_date" required value="<?= e(date('Y-m-d')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="ms_status">Initial Status</label>
                        <select id="ms_status" name="status">
                            <option value="Active">Active</option>
                            <option value="Pending">Pending (Awaiting Payment)</option>
                        </select>
                    </div>
                </div>
                <div class="alert alert-info" id="msPreviewInfo">Select a plan and start date to preview fee &amp; expiry.</div>
                <button type="submit" class="btn btn-primary">Assign Membership</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Membership Plans (Database-Driven)</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Plan</th><th>Duration</th><th>Fee</th><th>Action</th></tr></thead>
                <tbody id="plansTableBody"><tr><td colspan="4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Member Subscriptions</h2>
        <div class="toolbar">
            <input type="text" id="msSearchInput" placeholder="Search member or plan..." style="width:220px;">
            <select id="msStatusFilter" style="width:150px;">
                <option value="">All Status</option>
                <option value="Active">Active</option>
                <option value="Expired">Expired</option>
                <option value="Pending">Pending</option>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Plan</th>
                    <th>Start Date</th>
                    <th>Expiry Date</th>
                    <th>Fee / Paid / Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="membershipsTableBody"><tr><td colspan="7">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'memberships';</script>
<?php render_footer(['assets/js/admin.js']); ?>
