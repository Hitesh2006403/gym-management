/**
 * Trainer Portal jQuery & AJAX Controller
 */

(function (window, $) {
    'use strict';

    $(function () {
        function loadTrainerData() {
            apiGet('api/trainer_portal.php').done(function (res) {
                const d = res.data;
                const members = d.assigned_members || [];
                let mHtml = '';
                let opts = '<option value="">-- Select Assigned Member --</option>';
                members.forEach(function (m) {
                    mHtml += `<tr>
                        <td><strong>${esc(m.member_code)}</strong></td>
                        <td>${esc(m.full_name)}</td>
                        <td>${esc(m.fitness_goal)}</td>
                        <td>${esc(m.mobile_no)}</td>
                        <td>${esc(m.assigned_on)}</td>
                    </tr>`;
                    opts += `<option value="${m.member_id}">${esc(m.full_name)} (${esc(m.member_code)})</option>`;
                });
                $('#trAssignedMembersBody').html(mHtml || '<tr><td colspan="5">No members assigned yet.</td></tr>');
                $('#tw_member_id').html(opts);

                let wHtml = '';
                (d.workouts || []).forEach(function (w) {
                    let exList = [];
                    try { exList = JSON.parse(w.exercise_details || '[]'); } catch (e) {}
                    const exSummary = exList.map(ex => `${esc(ex.name)} (${esc(ex.sets)}x${esc(ex.reps)})`).join(', ');
                    wHtml += `<tr>
                        <td>${esc(w.member_name)} (${esc(w.member_code)})</td>
                        <td><strong>${esc(w.plan_title)}</strong></td>
                        <td>${esc(w.schedule)}</td>
                        <td>${exSummary}</td>
                        <td>${esc(w.start_date)}</td>
                    </tr>`;
                });
                $('#trWorkoutsBody').html(wHtml || '<tr><td colspan="5">No workout plans created yet.</td></tr>');
            });
        }

        loadTrainerData();

        $('#twAddExBtn').on('click', function () {
            $('#twExerciseRows').append(`
                <div class="form-grid exercise-row">
                    <input type="text" class="ex-name" placeholder="Exercise name" required>
                    <input type="text" class="ex-sets" placeholder="Sets" required>
                    <input type="text" class="ex-reps" placeholder="Reps" required>
                    <button type="button" class="btn btn-danger btn-sm tw-remove-ex">Remove</button>
                </div>
            `);
        });

        $(document).on('click', '.tw-remove-ex', function () {
            $(this).closest('.exercise-row').remove();
        });

        $('#trainerWorkoutForm').on('submit', function (e) {
            e.preventDefault();
            const exercises = [];
            $('#twExerciseRows .exercise-row').each(function () {
                const name = $.trim($(this).find('.ex-name').val());
                const sets = $.trim($(this).find('.ex-sets').val());
                const reps = $.trim($(this).find('.ex-reps').val());
                if (name && sets && reps) exercises.push({ name, sets, reps });
            });

            apiPost('api/trainer_portal.php', {
                action: 'create_workout',
                member_id: $('#tw_member_id').val(),
                plan_title: $.trim($('#tw_title').val()),
                schedule: $.trim($('#tw_schedule').val()),
                start_date: $('#tw_start_date').val(),
                exercise_details: JSON.stringify(exercises)
            }).done(function (res) {
                showToast(res.message, 'success');
                $('#trainerWorkoutForm')[0].reset();
                loadTrainerData();
            }).fail(function (xhr) {
                showToast(extractError(xhr), 'error');
            });
        });
    });
})(window, jQuery);
