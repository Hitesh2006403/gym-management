<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Member Management', 'members', $user);
?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title" id="memberFormTitle">Register New Member</h2>
        <button type="button" class="btn btn-outline btn-sm hidden" id="cancelMemberEditBtn">Cancel Edit</button>
    </div>
    <div class="card-body">
        <form id="memberForm" class="form-grid">
            <input type="hidden" id="member_id" name="member_id" value="">
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required placeholder="e.g. Kabir Mehta">
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required placeholder="kabir@example.com">
            </div>
            <div class="form-group">
                <label for="mobile_no">Mobile Number *</label>
                <input type="text" id="mobile_no" name="mobile_no" required placeholder="9876543210">
            </div>
            <div class="form-group">
                <label for="joining_date">Joining Date *</label>
                <input type="date" id="joining_date" name="joining_date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label for="fitness_goal">Fitness Goal</label>
                <input type="text" id="fitness_goal" name="fitness_goal" placeholder="Weight Loss, Strength, etc.">
            </div>
            <div class="form-group" id="memberPasswordGroup">
                <label for="member_password">Portal Password *</label>
                <input type="password" id="member_password" name="password" value="member123" minlength="6" required>
            </div>
            <div class="form-group hidden" id="memberStatusGroup">
                <label for="member_status">Status</label>
                <select id="member_status" name="status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
                <button type="submit" class="btn btn-primary" id="memberSubmitBtn">Register Member</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Members</h2>
        <div class="toolbar">
            <input type="text" id="memberSearchInput" placeholder="Search name, ID, email, phone..." style="width:240px;">
            <select id="memberStatusFilter" style="width:140px;">
                <option value="">All Status</option>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Member ID</th>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Joined</th>
                    <th>Goal</th>
                    <th>Latest Plan</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="membersTableBody"><tr><td colspan="8">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'members';</script>
<?php render_footer(['assets/js/admin.js']); ?>
