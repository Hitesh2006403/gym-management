<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/layout.php';
$user = require_page_role('admin');
render_header('Payment Management', 'payments', $user);
?>
<div class="card">
    <div class="card-header"><h2 class="card-title">Record Fee Payment</h2></div>
    <div class="card-body">
        <form id="paymentForm" class="form-grid">
            <div class="form-group">
                <label for="pay_member_id">Member *</label>
                <select id="pay_member_id" name="member_id" required></select>
            </div>
            <div class="form-group">
                <label for="pay_membership_id">Membership *</label>
                <select id="pay_membership_id" name="membership_id" required>
                    <option value="">Select member first...</option>
                </select>
            </div>
            <div class="form-group">
                <label for="pay_amount">Amount (₹) *</label>
                <input type="number" step="0.01" min="0.01" id="pay_amount" name="amount" required placeholder="0.00">
            </div>
            <div class="form-group">
                <label for="pay_method">Payment Method *</label>
                <select id="pay_method" name="method" required>
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="Card">Card</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>
            </div>
            <div class="form-group">
                <label for="pay_date">Payment Date *</label>
                <input type="date" id="pay_date" name="payment_date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label for="pay_notes">Notes</label>
                <input type="text" id="pay_notes" name="notes" placeholder="Optional remark">
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <div class="alert alert-info hidden" id="payBalanceBanner"></div>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-success">Record Payment &amp; Generate Receipt</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Payment History</h2>
        <input type="text" id="paySearchInput" placeholder="Search receipt or member..." style="width:240px;">
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Member</th>
                    <th>Plan</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                    <th>Receipt</th>
                </tr>
            </thead>
            <tbody id="paymentsTableBody"><tr><td colspan="7">Loading...</td></tr></tbody>
        </table>
    </div>
</div>

<script>window.ADMIN_PAGE = 'payments';</script>
<?php render_footer(['assets/js/admin.js']); ?>
