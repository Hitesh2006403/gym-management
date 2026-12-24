/**
 * Admin Portal jQuery & AJAX Controller
 */

(function (window, $) {
    'use strict';

    const page = window.ADMIN_PAGE || '';

    function populateMembersSelect($select, includePlaceholder) {
        return apiGet('api/members.php', { action: 'list', status: 'Active' }).done(function (res) {
            const members = res.data.members || [];
            let opts = includePlaceholder ? '<option value="">-- Select Member --</option>' : '';
            members.forEach(function (m) {
                opts += `<option value="${m.member_id}">${esc(m.full_name)} (${esc(m.member_code)})</option>`;
            });
            $select.html(opts);
        });
    }

    function populateTrainersSelect($select) {
        return apiGet('api/trainers.php', { action: 'list' }).done(function (res) {
            const trainers = (res.data.trainers || []).filter(t => t.status === 'Active');
            let opts = '<option value="">-- Select Trainer --</option>';
            trainers.forEach(function (t) {
                opts += `<option value="${t.trainer_id}">${esc(t.full_name)} (${esc(t.specialization)})</option>`;
            });
            $select.html(opts);
        });
    }

    /* ---------------- 1. DASHBOARD ---------------- */
    function initDashboard() {
        apiGet('api/dashboard.php').done(function (res) {
            const d = res.data;
            const s = d.stats;
            $('#kpiTotalMembers').text(s.total_members);
            $('#kpiActiveMs').text(s.active_memberships);
            $('#kpiExpiredMs').text(s.expired_memberships);
            $('#kpiTrainers').text(s.total_trainers);
            $('#kpiAttendance').text(s.today_attendance);
            $('#kpiRevenue').text(fmtCurrency(s.monthly_revenue));

            let rm = '';
            (d.recent_members || []).forEach(function (m) {
                rm += `<tr><td><strong>${esc(m.member_code)}</strong></td><td>${esc(m.full_name)}</td><td>${esc(m.joining_date)}</td><td>${statusBadge(m.status)}</td></tr>`;
            });
            $('#recentMembersBody').html(rm || '<tr><td colspan="4">No members yet.</td></tr>');

            let rp = '';
            (d.recent_payments || []).forEach(function (p) {
                rp += `<tr><td><strong>${esc(p.receipt_no)}</strong></td><td>${esc(p.full_name)}</td><td>${fmtCurrency(p.amount)}</td><td>${esc(p.method)}</td></tr>`;
            });
            $('#recentPaymentsBody').html(rp || '<tr><td colspan="4">No payments yet.</td></tr>');

            let tc = '';
            (d.today_checkins || []).forEach(function (a) {
                tc += `<tr><td>${esc(a.full_name)} (${esc(a.member_code)})</td><td>${esc(a.check_in)}</td><td>${a.check_out ? esc(a.check_out) : '<span class="badge badge-info">In Gym</span>'}</td></tr>`;
            });
            $('#todayCheckinsBody').html(tc || '<tr><td colspan="3">No check-ins today.</td></tr>');

            let al = '';
            (d.alerts || []).forEach(function (a) {
                al += `<tr><td>${esc(a.full_name)}</td><td>${esc(a.plan_type)}</td><td>${esc(a.expiry_date)}</td><td>${statusBadge(a.status)}</td></tr>`;
            });
            $('#alertsBody').html(al || '<tr><td colspan="4">No upcoming expiries or alerts.</td></tr>');
        });
    }

    /* ---------------- 2. MEMBERS ---------------- */
    function initMembers() {
        function loadMembers() {
            const q = $.trim($('#memberSearchInput').val());
            const status = $('#memberStatusFilter').val();
            apiGet('api/members.php', { action: 'list', q, status }).done(function (res) {
                const rows = res.data.members || [];
                let html = '';
                rows.forEach(function (m) {
                    html += `<tr>
                        <td><strong>${esc(m.member_code)}</strong></td>
                        <td>${esc(m.full_name)}</td>
                        <td>${esc(m.email)}<br><small style="color:#64748b;">${esc(m.mobile_no)}</small></td>
                        <td>${esc(m.joining_date)}</td>
                        <td>${esc(m.fitness_goal)}</td>
                        <td>${m.latest_plan ? esc(m.latest_plan) + ' ' + statusBadge(m.latest_membership_status) : '<span class="badge badge-neutral">None</span>'}</td>
                        <td>${statusBadge(m.status)}</td>
                        <td class="toolbar">
                            <button type="button" class="btn btn-outline btn-sm view-member-btn" data-id="${m.member_id}">View</button>
                            <button type="button" class="btn btn-outline btn-sm edit-member-btn" data-member='${esc(JSON.stringify(m))}'>Edit</button>
                            <button type="button" class="btn btn-sm ${m.status === 'Active' ? 'btn-danger' : 'btn-success'} toggle-member-btn" data-id="${m.member_id}">
                                ${m.status === 'Active' ? 'Deactivate' : 'Activate'}
                            </button>
                        </td>
                    </tr>`;
                });
                $('#membersTableBody').html(html || '<tr><td colspan="8">No members found.</td></tr>');
            });
        }

        function resetMemberForm() {
            $('#memberForm')[0].reset();
            $('#member_id').val('');
            $('#memberFormTitle').text('Register New Member');
            $('#memberSubmitBtn').text('Register Member');
            $('#cancelMemberEditBtn').addClass('hidden');
            $('#memberPasswordGroup').removeClass('hidden');
            $('#member_password').prop('required', true);
            $('#memberStatusGroup').addClass('hidden');
        }

        $('#memberForm').on('submit', function (e) {
            e.preventDefault();
            const memberId = $('#member_id').val();
            const payload = {
                action: memberId ? 'update' : 'create',
                member_id: memberId,
                full_name: $.trim($('#full_name').val()),
                email: $.trim($('#email').val()),
                mobile_no: $.trim($('#mobile_no').val()),
                joining_date: $('#joining_date').val(),
                fitness_goal: $.trim($('#fitness_goal').val()),
                password: $('#member_password').val(),
                status: $('#member_status').val()
            };

            apiPost('api/members.php', payload)
                .done(function (res) {
                    showToast(res.message, 'success');
                    resetMemberForm();
                    loadMembers();
                })
                .fail(function (xhr) {
                    showToast(extractError(xhr, 'Failed to save member.'), 'error');
                });
        });

        $('#cancelMemberEditBtn').on('click', resetMemberForm);
        $('#memberSearchInput').on('input', loadMembers);
        $('#memberStatusFilter').on('change', loadMembers);

        $(document).on('click', '.edit-member-btn', function () {
            const m = $(this).data('member');
            $('#member_id').val(m.member_id);
            $('#full_name').val(m.full_name);
            $('#email').val(m.email);
            $('#mobile_no').val(m.mobile_no);
            $('#joining_date').val(m.joining_date);
            $('#fitness_goal').val(m.fitness_goal);
            $('#member_status').val(m.status);
            $('#memberFormTitle').text('Edit Member — ' + m.member_code);
            $('#memberSubmitBtn').text('Update Member');
            $('#cancelMemberEditBtn').removeClass('hidden');
            $('#memberPasswordGroup').addClass('hidden');
            $('#member_password').prop('required', false);
            $('#memberStatusGroup').removeClass('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        $(document).on('click', '.toggle-member-btn', function () {
            const id = $(this).data('id');
            apiPost('api/members.php', { action: 'toggle_status', member_id: id })
                .done(function (res) {
                    showToast(res.message, 'success');
                    loadMembers();
                })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });

        $(document).on('click', '.view-member-btn', function () {
            const id = $(this).data('id');
            apiGet('api/members.php', { action: 'detail', member_id: id }).done(function (res) {
                const d = res.data;
                const m = d.member;
                let html = `
                    <div style="margin-bottom:14px;">
                        <strong>${esc(m.full_name)}</strong> (${esc(m.member_code)}) &nbsp; ${statusBadge(m.status)}<br>
                        <small style="color:#64748b;">${esc(m.email)} | ${esc(m.mobile_no)} | Goal: ${esc(m.fitness_goal)}</small>
                    </div>
                    <h4>Assigned Trainer</h4>
                    <p>${d.trainer ? esc(d.trainer.full_name) + ' (' + esc(d.trainer.specialization) + ')' : 'No trainer assigned yet.'}</p>
                    <h4>Memberships</h4>
                    <ul>${(d.memberships || []).map(ms => `<li>${esc(ms.plan_type)}: ${esc(ms.start_date)} to ${esc(ms.expiry_date)} — ${statusBadge(ms.status)} (Paid: ${fmtCurrency(ms.total_paid)} / ${fmtCurrency(ms.fee)})</li>`).join('') || '<li>None</li>'}</ul>
                    <h4>Workout Plans</h4>
                    <ul>${(d.workouts || []).map(w => `<li><strong>${esc(w.plan_title)}</strong> (${esc(w.schedule)}) by ${esc(w.trainer_name)}</li>`).join('') || '<li>None</li>'}</ul>
                `;
                openModal('Member Profile — ' + m.member_code, html);
            });
        });

        loadMembers();
    }

    /* ---------------- 3. MEMBERSHIPS ---------------- */
    function initMemberships() {
        let plansCache = [];

        function updatePreview() {
            const planId = Number($('#ms_plan_id').val());
            const start = $('#ms_start_date').val();
            const plan = plansCache.find(p => Number(p.plan_id) === planId);
            if (!plan || !start) return;
            const dt = new Date(start + 'T00:00:00');
            dt.setMonth(dt.getMonth() + Number(plan.duration_months));
            const exp = dt.toISOString().slice(0, 10);
            $('#msPreviewInfo').html(`Plan: <strong>${esc(plan.plan_name)}</strong> | Fee: <strong>${fmtCurrency(plan.fee)}</strong> | Calculated Expiry: <strong>${exp}</strong>`);
        }

        function loadPlans() {
            apiGet('api/plans.php').done(function (res) {
                plansCache = res.data.plans || [];
                let opts = '';
                let rows = '';
                plansCache.forEach(function (p) {
                    opts += `<option value="${p.plan_id}">${esc(p.plan_name)} (${p.duration_months} mo — ${fmtCurrency(p.fee)})</option>`;
                    rows += `<tr>
                        <td><strong>${esc(p.plan_name)}</strong></td>
                        <td>${p.duration_months} month(s)</td>
                        <td>${fmtCurrency(p.fee)}</td>
                        <td><button type="button" class="btn btn-outline btn-sm edit-plan-btn" data-plan='${esc(JSON.stringify(p))}'>Edit</button></td>
                    </tr>`;
                });
                $('#ms_plan_id').html(opts);
                $('#plansTableBody').html(rows);
                updatePreview();
            });
        }

        function loadMemberships() {
            const q = $.trim($('#msSearchInput').val());
            const status = $('#msStatusFilter').val();
            apiGet('api/memberships.php', { action: 'list', q, status }).done(function (res) {
                const rows = res.data.memberships || [];
                let html = '';
                rows.forEach(function (ms) {
                    html += `<tr>
                        <td><strong>${esc(ms.full_name)}</strong><br><small style="color:#64748b;">${esc(ms.member_code)}</small></td>
                        <td>${esc(ms.plan_type)}</td>
                        <td>${esc(ms.start_date)}</td>
                        <td>${esc(ms.expiry_date)}</td>
                        <td>${fmtCurrency(ms.fee)} / <span style="color:#16a34a;">${fmtCurrency(ms.total_paid)}</span> / <strong style="color:#dc2626;">${fmtCurrency(ms.pending_balance)}</strong></td>
                        <td>${statusBadge(ms.status)}</td>
                        <td class="toolbar">
                            ${ms.status === 'Pending' ? `<button type="button" class="btn btn-success btn-sm activate-ms-btn" data-id="${ms.membership_id}">Activate</button>` : ''}
                            <button type="button" class="btn btn-outline btn-sm renew-ms-btn" data-member="${ms.member_id}" data-plan="${ms.plan_id}">Renew</button>
                        </td>
                    </tr>`;
                });
                $('#membershipsTableBody').html(html || '<tr><td colspan="7">No memberships found.</td></tr>');
            });
        }

        populateMembersSelect($('#ms_member_id'), true);
        loadPlans();
        loadMemberships();

        $('#ms_plan_id, #ms_start_date').on('change', updatePreview);
        $('#msSearchInput').on('input', loadMemberships);
        $('#msStatusFilter').on('change', loadMemberships);

        $('#assignMembershipForm').on('submit', function (e) {
            e.preventDefault();
            apiPost('api/memberships.php', {
                action: 'assign',
                member_id: $('#ms_member_id').val(),
                plan_id: $('#ms_plan_id').val(),
                start_date: $('#ms_start_date').val(),
                status: $('#ms_status').val()
            }).done(function (res) {
                showToast(res.message, 'success');
                loadMemberships();
            }).fail(function (xhr) {
                showToast(extractError(xhr), 'error');
            });
        });

        $(document).on('click', '.activate-ms-btn', function () {
            apiPost('api/memberships.php', { action: 'activate', membership_id: $(this).data('id') })
                .done(function (res) { showToast(res.message, 'success'); loadMemberships(); })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });

        $(document).on('click', '.renew-ms-btn', function () {
            $('#ms_member_id').val($(this).data('member'));
            $('#ms_plan_id').val($(this).data('plan')).trigger('change');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            showToast('Member & plan pre-filled for renewal.', 'info');
        });

        $(document).on('click', '.edit-plan-btn', function () {
            const p = $(this).data('plan');
            const html = `
                <form id="editPlanModalForm" class="stack-form">
                    <input type="hidden" name="plan_id" value="${p.plan_id}">
                    <div class="form-group"><label>Plan Name</label><input type="text" name="plan_name" value="${esc(p.plan_name)}" required></div>
                    <div class="form-group"><label>Duration (Months)</label><input type="number" min="1" name="duration_months" value="${p.duration_months}" required></div>
                    <div class="form-group"><label>Fee (₹)</label><input type="number" step="0.01" min="1" name="fee" value="${p.fee}" required></div>
                    <div class="form-group"><label>Description</label><input type="text" name="description" value="${esc(p.description)}"></div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>`;
            openModal('Edit Membership Plan', html);

            $('#editPlanModalForm').on('submit', function (e) {
                e.preventDefault();
                const data = $(this).serialize() + '&action=update';
                apiPost('api/plans.php', data).done(function (res) {
                    showToast(res.message, 'success');
                    closeModal();
                    loadPlans();
                }).fail(function (xhr) { showToast(extractError(xhr), 'error'); });
            });
        });
    }

    /* ---------------- 4. PAYMENTS ---------------- */
    function initPayments() {
        let memberMsCache = [];

        function loadPayments() {
            const q = $.trim($('#paySearchInput').val());
            apiGet('api/payments.php', { action: 'list', q }).done(function (res) {
                const rows = res.data.payments || [];
                let html = '';
                rows.forEach(function (p) {
                    html += `<tr>
                        <td><strong>${esc(p.receipt_no)}</strong></td>
                        <td>${esc(p.full_name)}<br><small style="color:#64748b;">${esc(p.member_code)}</small></td>
                        <td>${esc(p.plan_type)}</td>
                        <td><strong style="color:#16a34a;">${fmtCurrency(p.amount)}</strong></td>
                        <td>${esc(p.method)}</td>
                        <td>${esc(p.payment_date)}</td>
                        <td><button type="button" class="btn btn-outline btn-sm view-receipt-btn" data-id="${p.payment_id}">Receipt</button></td>
                    </tr>`;
                });
                $('#paymentsTableBody').html(html || '<tr><td colspan="7">No payments found.</td></tr>');
            });
        }

        populateMembersSelect($('#pay_member_id'), true);
        loadPayments();

        $('#pay_member_id').on('change', function () {
            const memberId = $(this).val();
            $('#payBalanceBanner').addClass('hidden').text('');
            if (!memberId) {
                $('#pay_membership_id').html('<option value="">Select member first...</option>');
                return;
            }
            apiGet('api/payments.php', { action: 'member_memberships', member_id: memberId }).done(function (res) {
                memberMsCache = res.data.memberships || [];
                let opts = '<option value="">-- Select Membership --</option>';
                memberMsCache.forEach(function (ms) {
                    opts += `<option value="${ms.membership_id}">${esc(ms.plan_type)} (${ms.start_date} to ${ms.expiry_date}) — Balance: ${fmtCurrency(ms.pending_balance)}</option>`;
                });
                $('#pay_membership_id').html(opts);
            });
        });

        $('#pay_membership_id').on('change', function () {
            const msId = Number($(this).val());
            const ms = memberMsCache.find(x => Number(x.membership_id) === msId);
            if (!ms) {
                $('#payBalanceBanner').addClass('hidden');
                return;
            }
            $('#payBalanceBanner').removeClass('hidden').html(
                `Fee: <strong>${fmtCurrency(ms.fee)}</strong> | Paid: <strong>${fmtCurrency(ms.total_paid)}</strong> | Pending Balance: <strong>${fmtCurrency(ms.pending_balance)}</strong>`
            );
            if (Number(ms.pending_balance) > 0) {
                $('#pay_amount').val(ms.pending_balance);
            }
        });

        $('#paymentForm').on('submit', function (e) {
            e.preventDefault();
            apiPost('api/payments.php', {
                action: 'create',
                member_id: $('#pay_member_id').val(),
                membership_id: $('#pay_membership_id').val(),
                amount: $('#pay_amount').val(),
                method: $('#pay_method').val(),
                payment_date: $('#pay_date').val(),
                notes: $('#pay_notes').val()
            }).done(function (res) {
                showToast(res.message, 'success');
                $('#pay_member_id').trigger('change');
                loadPayments();
                if (res.data && res.data.payment_id) {
                    apiGet('api/payments.php', { action: 'receipt', payment_id: res.data.payment_id }).done(function (rRes) {
                        renderReceiptModal(rRes.data.receipt);
                    });
                }
            }).fail(function (xhr) {
                showToast(extractError(xhr), 'error');
            });
        });

        $(document).on('click', '.view-receipt-btn', function () {
            apiGet('api/payments.php', { action: 'receipt', payment_id: $(this).data('id') }).done(function (res) {
                renderReceiptModal(res.data.receipt);
            });
        });

        $('#paySearchInput').on('input', loadPayments);
    }

    /* ---------------- 5. ATTENDANCE ---------------- */
    function initAttendance() {
        function loadAttendance() {
            const date = $('#attFilterDate').val();
            const memberId = $('#attFilterMember').val();
            apiGet('api/attendance.php', { action: 'list', date, member_id: memberId }).done(function (res) {
                let dailyHtml = '';
                (res.data.daily || []).forEach(function (a) {
                    dailyHtml += `<tr>
                        <td><strong>${esc(a.full_name)}</strong> (${esc(a.member_code)})</td>
                        <td>${esc(a.check_in)}</td>
                        <td>${a.check_out ? esc(a.check_out) : '<span class="badge badge-info">In Gym</span>'}</td>
                        <td>${!a.check_out ? `<button type="button" class="btn btn-outline btn-sm checkout-btn" data-id="${a.attendance_id}">Check Out</button>` : 'Done'}</td>
                    </tr>`;
                });
                $('#dailyAttendanceBody').html(dailyHtml || '<tr><td colspan="4">No attendance records for this date.</td></tr>');

                let histHtml = '';
                (res.data.history || []).forEach(function (a) {
                    histHtml += `<tr>
                        <td>${esc(a.attendance_date)}</td>
                        <td>${esc(a.full_name)} (${esc(a.member_code)})</td>
                        <td>${esc(a.check_in)}</td>
                        <td>${a.check_out ? esc(a.check_out) : '—'}</td>
                    </tr>`;
                });
                $('#attendanceHistoryBody').html(histHtml || '<tr><td colspan="4">No attendance history.</td></tr>');
            });
        }

        populateMembersSelect($('#att_member_id'), true);
        populateMembersSelect($('#attFilterMember'), true).done(function () {
            $('#attFilterMember option:first').text('All Members');
        });
        loadAttendance();

        $('#attFilterDate, #attFilterMember').on('change', loadAttendance);

        $('#checkInForm').on('submit', function (e) {
            e.preventDefault();
            apiPost('api/attendance.php', {
                action: 'check_in',
                member_id: $('#att_member_id').val(),
                attendance_date: $('#att_date').val(),
                check_in: $('#att_time').val()
            }).done(function (res) {
                showToast(res.message, 'success');
                loadAttendance();
            }).fail(function (xhr) {
                showToast(extractError(xhr), 'error');
            });
        });

        $(document).on('click', '.checkout-btn', function () {
            const now = new Date();
            const hhmm = now.toTimeString().slice(0, 8);
            apiPost('api/attendance.php', { action: 'check_out', attendance_id: $(this).data('id'), check_out: hhmm })
                .done(function (res) { showToast(res.message, 'success'); loadAttendance(); })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });
    }

    /* ---------------- 6. TRAINERS ---------------- */
    function initTrainers() {
        function loadTrainers() {
            apiGet('api/trainers.php').done(function (res) {
                let trHtml = '';
                (res.data.trainers || []).forEach(function (t) {
                    trHtml += `<tr>
                        <td><strong>${esc(t.full_name)}</strong></td>
                        <td>${esc(t.specialization)}</td>
                        <td>${esc(t.email)}<br><small style="color:#64748b;">${esc(t.mobile_no)}</small></td>
                        <td>${esc(t.availability)}</td>
                        <td><span class="badge badge-info">${t.assigned_members_count}</span></td>
                        <td>${statusBadge(t.status)}</td>
                    </tr>`;
                });
                $('#trainersTableBody').html(trHtml || '<tr><td colspan="6">No trainers yet.</td></tr>');

                let asHtml = '';
                (res.data.assignments || []).forEach(function (a) {
                    asHtml += `<tr>
                        <td>${esc(a.member_name)} (${esc(a.member_code)})</td>
                        <td><strong>${esc(a.trainer_name)}</strong></td>
                        <td>${esc(a.specialization)}</td>
                        <td>${esc(a.assigned_on)}</td>
                        <td>${statusBadge(a.status)}</td>
                    </tr>`;
                });
                $('#assignmentsTableBody').html(asHtml || '<tr><td colspan="5">No active assignments.</td></tr>');
            });
            populateTrainersSelect($('#at_trainer_id'));
        }

        populateMembersSelect($('#at_member_id'), true);
        loadTrainers();

        $('#trainerForm').on('submit', function (e) {
            e.preventDefault();
            apiPost('api/trainers.php', $(this).serialize() + '&action=create')
                .done(function (res) {
                    showToast(res.message, 'success');
                    $('#trainerForm')[0].reset();
                    loadTrainers();
                })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });

        $('#assignTrainerForm').on('submit', function (e) {
            e.preventDefault();
            apiPost('api/trainers.php', $(this).serialize() + '&action=assign')
                .done(function (res) {
                    showToast(res.message, 'success');
                    loadTrainers();
                })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });
    }

    /* ---------------- 7. WORKOUTS ---------------- */
    function initWorkouts() {
        function loadWorkouts() {
            apiGet('api/workouts.php').done(function (res) {
                let html = '';
                (res.data.workouts || []).forEach(function (w) {
                    let exList = [];
                    try { exList = JSON.parse(w.exercise_details || '[]'); } catch (e) {}
                    const exSummary = exList.map(ex => `${esc(ex.name)} (${esc(ex.sets)}x${esc(ex.reps)})`).join(', ');
                    html += `<tr>
                        <td>${esc(w.member_name)} (${esc(w.member_code)})</td>
                        <td>${esc(w.trainer_name)}</td>
                        <td><strong>${esc(w.plan_title)}</strong></td>
                        <td>${esc(w.schedule)}</td>
                        <td>${exSummary}</td>
                        <td>${esc(w.start_date)}</td>
                        <td><button type="button" class="btn btn-danger btn-sm delete-wk-btn" data-id="${w.workout_id}">Delete</button></td>
                    </tr>`;
                });
                $('#workoutsTableBody').html(html || '<tr><td colspan="7">No workout plans created yet.</td></tr>');
            });
        }

        populateMembersSelect($('#wk_member_id'), true);
        populateTrainersSelect($('#wk_trainer_id'));
        loadWorkouts();

        $('#addExerciseRowBtn').on('click', function () {
            $('#exerciseRows').append(`
                <div class="form-grid exercise-row">
                    <input type="text" class="ex-name" placeholder="Exercise name" required>
                    <input type="text" class="ex-sets" placeholder="Sets" required>
                    <input type="text" class="ex-reps" placeholder="Reps" required>
                    <button type="button" class="btn btn-danger btn-sm remove-ex-btn">Remove</button>
                </div>
            `);
        });

        $(document).on('click', '.remove-ex-btn', function () {
            if ($('#exerciseRows .exercise-row').length > 1) {
                $(this).closest('.exercise-row').remove();
            } else {
                showToast('At least one exercise row is required.', 'info');
            }
        });

        $('#workoutForm').on('submit', function (e) {
            e.preventDefault();
            const exercises = [];
            $('#exerciseRows .exercise-row').each(function () {
                const name = $.trim($(this).find('.ex-name').val());
                const sets = $.trim($(this).find('.ex-sets').val());
                const reps = $.trim($(this).find('.ex-reps').val());
                if (name && sets && reps) {
                    exercises.push({ name, sets, reps });
                }
            });

            apiPost('api/workouts.php', {
                action: 'create',
                member_id: $('#wk_member_id').val(),
                trainer_id: $('#wk_trainer_id').val(),
                plan_title: $.trim($('#wk_title').val()),
                schedule: $.trim($('#wk_schedule').val()),
                start_date: $('#wk_start_date').val(),
                exercise_details: JSON.stringify(exercises)
            }).done(function (res) {
                showToast(res.message, 'success');
                $('#workoutForm')[0].reset();
                loadWorkouts();
            }).fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });

        $(document).on('click', '.delete-wk-btn', function () {
            apiPost('api/workouts.php', { action: 'delete', workout_id: $(this).data('id') })
                .done(function (res) { showToast(res.message, 'success'); loadWorkouts(); })
                .fail(function (xhr) { showToast(extractError(xhr), 'error'); });
        });
    }

    /* ---------------- 8. REPORTS ---------------- */
    function initReports() {
        function loadReports() {
            const q = $.trim($('#repSearchInput').val());
            const status = $('#repStatusFilter').val();
            apiGet('api/reports.php', { q, status }).done(function (res) {
                const d = res.data;
                let mcHtml = '';
                (d.monthly_collections || []).forEach(function (c) {
                    mcHtml += `<tr><td><strong>${esc(c.month_label)}</strong></td><td>${c.transactions_count}</td><td><strong>${fmtCurrency(c.total_collected)}</strong></td></tr>`;
                });
                $('#monthlyCollectionsBody').html(mcHtml || '<tr><td colspan="3">No data.</td></tr>');

                let msHtml = '';
                (d.method_summary || []).forEach(function (m) {
                    msHtml += `<tr><td>${esc(m.method)}</td><td>${m.tx_count}</td><td><strong>${fmtCurrency(m.total_amount)}</strong></td></tr>`;
                });
                $('#methodSummaryBody').html(msHtml || '<tr><td colspan="3">No data.</td></tr>');

                let repHtml = '';
                (d.memberships || []).forEach(function (r) {
                    repHtml += `<tr>
                        <td><strong>${esc(r.member_code)}</strong></td>
                        <td>${esc(r.full_name)}</td>
                        <td>${esc(r.plan_type)}</td>
                        <td>${esc(r.start_date)}</td>
                        <td>${esc(r.expiry_date)}</td>
                        <td>${fmtCurrency(r.fee)}</td>
                        <td>${fmtCurrency(r.total_paid)}</td>
                        <td><strong>${fmtCurrency(r.pending_balance)}</strong></td>
                        <td>${statusBadge(r.status)}</td>
                    </tr>`;
                });
                $('#reportMembershipsBody').html(repHtml || '<tr><td colspan="9">No matching records.</td></tr>');
            });
        }

        $('#repSearchInput').on('input', loadReports);
        $('#repStatusFilter').on('change', loadReports);
        loadReports();
    }

    $(function () {
        if (page === 'dashboard') initDashboard();
        else if (page === 'members') initMembers();
        else if (page === 'memberships') initMemberships();
        else if (page === 'payments') initPayments();
        else if (page === 'attendance') initAttendance();
        else if (page === 'trainers') initTrainers();
        else if (page === 'workouts') initWorkouts();
        else if (page === 'reports') initReports();
    });
})(window, jQuery);
