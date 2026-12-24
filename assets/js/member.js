/**
 * Member Portal jQuery & AJAX Controller
 */

(function (window, $) {
    'use strict';

    $(function () {
        apiGet('api/member_portal.php').done(function (res) {
            const d = res.data;
            const p = d.profile || {};
            const msList = d.memberships || [];
            const latestMs = msList[0] || null;

            $('#mpMemberCode').text(p.member_code || '—');
            $('#mpGoal').text('Goal: ' + (p.fitness_goal || '—'));

            if (latestMs) {
                $('#mpPlanName').text(latestMs.plan_type);
                $('#mpPlanValidity').text(`${latestMs.start_date} to ${latestMs.expiry_date}`);
                $('#mpPendingBalance').text(fmtCurrency(latestMs.pending_balance));
                $('#mpMembershipStatus').html('Status: ' + statusBadge(latestMs.status));
            } else {
                $('#mpPlanName').text('No Plan');
                $('#mpPlanValidity').text('Contact reception');
                $('#mpPendingBalance').text(fmtCurrency(0));
            }

            if (d.trainer) {
                $('#mpTrainerName').text(d.trainer.full_name);
                $('#mpTrainerSpec').text(d.trainer.specialization + ' • ' + d.trainer.mobile_no);
            } else {
                $('#mpTrainerName').text('Not Assigned');
                $('#mpTrainerSpec').text('Ask admin to assign a trainer');
            }

            // Workouts
            let wkHtml = '';
            (d.workouts || []).forEach(function (w) {
                let exList = [];
                try { exList = JSON.parse(w.exercise_details || '[]'); } catch (e) {}
                wkHtml += `
                    <div style="border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <strong>${esc(w.plan_title)}</strong>
                            <span class="badge badge-info">${esc(w.schedule)}</span>
                        </div>
                        <div style="font-size:12px;color:#64748b;margin-bottom:8px;">Trainer: ${esc(w.trainer_name)} | Start: ${esc(w.start_date)}</div>
                        <ul style="margin:0;padding-left:18px;">
                            ${exList.map(ex => `<li><strong>${esc(ex.name)}</strong> — ${esc(ex.sets)} sets × ${esc(ex.reps)} reps</li>`).join('')}
                        </ul>
                    </div>`;
            });
            $('#mpWorkoutsContainer').html(wkHtml || '<p style="color:#64748b;">No workout plan assigned yet.</p>');

            // Memberships table
            let msHtml = '';
            msList.forEach(function (ms) {
                msHtml += `<tr>
                    <td><strong>${esc(ms.plan_type)}</strong></td>
                    <td>${esc(ms.start_date)}</td>
                    <td>${esc(ms.expiry_date)}</td>
                    <td>${fmtCurrency(ms.fee)}</td>
                    <td>${fmtCurrency(ms.total_paid)}</td>
                    <td>${statusBadge(ms.status)}</td>
                </tr>`;
            });
            $('#mpMembershipsBody').html(msHtml || '<tr><td colspan="6">No memberships found.</td></tr>');

            // Payments table
            let payHtml = '';
            (d.payments || []).forEach(function (pay) {
                payHtml += `<tr>
                    <td><strong>${esc(pay.receipt_no)}</strong></td>
                    <td>${esc(pay.plan_type)}</td>
                    <td style="color:#16a34a;"><strong>${fmtCurrency(pay.amount)}</strong></td>
                    <td>${esc(pay.method)}</td>
                    <td>${esc(pay.payment_date)}</td>
                </tr>`;
            });
            $('#mpPaymentsBody').html(payHtml || '<tr><td colspan="5">No payments recorded.</td></tr>');

            // Attendance table
            let attHtml = '';
            (d.attendance || []).forEach(function (a) {
                attHtml += `<tr>
                    <td>${esc(a.attendance_date)}</td>
                    <td>${esc(a.check_in)}</td>
                    <td>${a.check_out ? esc(a.check_out) : '<span class="badge badge-info">In Gym</span>'}</td>
                </tr>`;
            });
            $('#mpAttendanceBody').html(attHtml || '<tr><td colspan="3">No attendance records yet.</td></tr>');
        }).fail(function (xhr) {
            showToast(extractError(xhr, 'Failed to load member portal.'), 'error');
        });
    });
})(window, jQuery);
