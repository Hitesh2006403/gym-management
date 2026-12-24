<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Reports & Search', 'reports', $user);
?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Monthly Collection Summary</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Month</th><th>Transactions</th><th>Total Collected</th></tr></thead>
                <tbody id="monthlyCollectionsBody"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Collections by Payment Method</h2></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Method</th><th>Count</th><th>Total Amount</th></tr></thead>
                <tbody id="methodSummaryBody"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Membership Status &amp; Balance Report</h2>
        <div class="toolbar">
            <input type="text" id="repSearchInput" placeholder="Search member..." style="width:220px;">
            <select id="repStatusFilter" style="width:150px;">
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
                    <th>Member ID</th>
                    <th>Name</th>
                    <th>Plan</th>
                    <th>Start</th>
                    <th>Expiry</th>
                    <th>Fee</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="reportMembershipsBody"><tr><td colspan="9">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'reports';</script>
<?php render_footer(['assets/js/admin.js']); ?>
