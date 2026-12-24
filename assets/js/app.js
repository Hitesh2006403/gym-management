/**
 * Shared jQuery AJAX helpers, CSRF injection, toast notifications, modal & formatting.
 */

(function (window, $) {
    'use strict';

    const appBase = ($('meta[name="app-base"]').attr('content') || '').replace(/\/+$/, '');
    const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

    window.appUrl = function (path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return appBase + '/' + clean;
    };

    window.esc = function (str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    window.fmtCurrency = function (val) {
        const num = Number(val || 0);
        return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    window.statusBadge = function (status) {
        const s = String(status || '');
        if (s === 'Active' || s === 'Completed') return '<span class="badge badge-success">' + esc(s) + '</span>';
        if (s === 'Expired' || s === 'Inactive') return '<span class="badge badge-danger">' + esc(s) + '</span>';
        if (s === 'Pending') return '<span class="badge badge-warning">' + esc(s) + '</span>';
        return '<span class="badge badge-neutral">' + esc(s) + '</span>';
    };

    window.showToast = function (message, type) {
        const kind = type || 'info';
        const $toast = $('<div class="toast ' + kind + '"></div>').text(message);
        $('#toastContainer').append($toast);
        setTimeout(function () {
            $toast.fadeOut(250, function () { $(this).remove(); });
        }, 3500);
    };

    window.openModal = function (title, htmlContent) {
        $('#appModalTitle').text(title);
        $('#appModalBody').html(htmlContent);
        $('#appModal').addClass('open').attr('aria-hidden', 'false');
    };

    window.closeModal = function () {
        $('#appModal').removeClass('open').attr('aria-hidden', 'true');
        $('#appModalBody').empty();
    };

    window.apiGet = function (endpoint, params) {
        return $.ajax({
            url: appUrl(endpoint),
            method: 'GET',
            data: params || {},
            dataType: 'json'
        });
    };

    window.apiPost = function (endpoint, data) {
        return $.ajax({
            url: appUrl(endpoint),
            method: 'POST',
            data: data || {},
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        });
    };

    window.extractError = function (xhr, fallback) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        return fallback || 'An unexpected error occurred.';
    };

    window.renderReceiptModal = function (r) {
        const html = `
            <div class="receipt-box">
                <div class="receipt-header">
                    <div>
                        <h3 style="margin:0;">IronPulse Gym</h3>
                        <small style="color:#64748b;">Official Payment Receipt</small>
                    </div>
                    <div style="text-align:right;">
                        <strong>${esc(r.receipt_no)}</strong><br>
                        <small>${esc(r.payment_date)}</small>
                    </div>
                </div>
                <div class="receipt-row"><span>Member Name</span><strong>${esc(r.full_name)} (${esc(r.member_code)})</strong></div>
                <div class="receipt-row"><span>Plan</span><strong>${esc(r.plan_type)} (${esc(r.start_date)} to ${esc(r.expiry_date)})</strong></div>
                <div class="receipt-row"><span>Payment Method</span><strong>${esc(r.method)}</strong></div>
                <div class="receipt-row"><span>Amount Paid Now</span><strong style="color:#16a34a;">${fmtCurrency(r.amount)}</strong></div>
                <div class="receipt-row"><span>Total Plan Fee</span><span>${fmtCurrency(r.fee)}</span></div>
                <div class="receipt-row"><span>Total Paid to Date</span><span>${fmtCurrency(r.total_paid)}</span></div>
                <div class="receipt-row"><span>Remaining Balance</span><strong>${fmtCurrency(r.pending_balance)}</strong></div>
                ${r.notes ? `<div class="receipt-row"><span>Notes</span><span>${esc(r.notes)}</span></div>` : ''}
            </div>
            <div style="margin-top:16px;text-align:right;" class="no-print">
                <button type="button" class="btn btn-primary" onclick="window.print()">Print Receipt</button>
            </div>
        `;
        openModal('Payment Receipt — ' + r.receipt_no, html);
    };

    $(function () {
        $('#sidebarToggle').on('click', function () {
            $('#sidebar').toggleClass('open');
        });
        $('#appModalClose').on('click', closeModal);
        $('#appModal').on('click', function (e) {
            if (e.target === this) closeModal();
        });
    });
})(window, jQuery);
