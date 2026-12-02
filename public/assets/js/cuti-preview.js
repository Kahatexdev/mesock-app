(function (global) {
    'use strict';

    var DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    function parseYmd(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) {
            return null;
        }

        var parts = value.split('-').map(Number);
        var date = new Date(parts[0], parts[1] - 1, parts[2]);

        if (
            date.getFullYear() !== parts[0] ||
            date.getMonth() !== parts[1] - 1 ||
            date.getDate() !== parts[2]
        ) {
            return null;
        }

        return date;
    }

    function formatYmd(date) {
        var y = date.getFullYear();
        var m = String(date.getMonth() + 1).padStart(2, '0');
        var d = String(date.getDate()).padStart(2, '0');

        return y + '-' + m + '-' + d;
    }

    function calculate(startStr, endStr, weeklyOffDay, holidaySet, periodEndStr, deductsQuota) {
        var start = parseYmd(startStr);
        var end = parseYmd(endStr);

        if (!start || !end) {
            return { valid: false, error: 'Pilih tanggal mulai dan selesai.' };
        }

        if (end < start) {
            return { valid: false, error: 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.' };
        }

        if (periodEndStr && deductsQuota && endStr > periodEndStr) {
            return { valid: false, error: 'Pengajuan melewati batas masa berlaku kuota (' + periodEndStr + ').' };
        }

        var calendarDays = 0;
        var effectiveDays = 0;
        var weeklyOffSkipped = 0;
        var holidaySkipped = 0;
        var cursor = new Date(start.getTime());

        while (cursor <= end) {
            calendarDays++;
            var ymd = formatYmd(cursor);
            var isWeeklyOff = weeklyOffDay !== null && weeklyOffDay !== undefined && cursor.getDay() === Number(weeklyOffDay);
            var isHoliday = Boolean(holidaySet[ymd]);

            if (isWeeklyOff) {
                weeklyOffSkipped++;
            } else if (isHoliday) {
                holidaySkipped++;
            } else {
                effectiveDays++;
            }

            cursor.setDate(cursor.getDate() + 1);
        }

        return {
            valid: true,
            year: start.getFullYear(),
            calendarDays: calendarDays,
            effectiveDays: effectiveDays,
            weeklyOffSkipped: weeklyOffSkipped,
            holidaySkipped: holidaySkipped,
            skippedTotal: weeklyOffSkipped + holidaySkipped,
        };
    }

    function init(options) {
        var form = options.form;
        if (!form) {
            return;
        }

        var startInput = options.startInput;
        var endInput = options.endInput;
        var typeSelect = options.typeSelect;
        var employeeSelect = options.employeeSelect || null;
        var holidays = {};

        (options.holidays || []).forEach(function (dateStr) {
            holidays[dateStr] = true;
        });

        function currentEmployee() {
            if (employeeSelect) {
                var opt = employeeSelect.options[employeeSelect.selectedIndex];
                if (!opt || !opt.value) {
                    return null;
                }

                var offRaw = opt.getAttribute('data-weekly-off');
                var remainingRaw = opt.getAttribute('data-remaining');
                var totalRaw = opt.getAttribute('data-total');

                return {
                    id: Number(opt.value),
                    weeklyOffDay: offRaw === '' || offRaw === null ? null : Number(offRaw),
                    remaining: remainingRaw === '' || remainingRaw === null ? null : Number(remainingRaw),
                    total: totalRaw === '' || totalRaw === null ? null : Number(totalRaw),
                };
            }

            return {
                id: options.employeeId || 0,
                weeklyOffDay: options.weeklyOffDay === null || options.weeklyOffDay === undefined ? null : Number(options.weeklyOffDay),
                remaining: options.remaining === null || options.remaining === undefined ? null : Number(options.remaining),
                total: options.total === null || options.total === undefined ? null : Number(options.total),
            };
        }

        function currentType() {
            if (!typeSelect) {
                return { deductsQuota: true, requiresAttachment: false, maxDays: null };
            }

            var opt = typeSelect.options[typeSelect.selectedIndex];
            if (!opt || !opt.value) {
                return { deductsQuota: false, requiresAttachment: false, maxDays: null };
            }

            var maxRaw = opt.getAttribute('data-max-days');

            return {
                deductsQuota: opt.getAttribute('data-deducts-quota') === '1',
                requiresAttachment: opt.getAttribute('data-requires-attachment') === '1',
                maxDays: maxRaw === '' || maxRaw === null ? null : Number(maxRaw),
            };
        }

        function syncEndMin() {
            if (!startInput || !endInput || !startInput.value) {
                return;
            }

            endInput.min = startInput.value;
            if (!endInput.value || endInput.value < startInput.value) {
                endInput.value = startInput.value;
            }
        }

        function render() {
            syncEndMin();

            var employee = currentEmployee();
            var type = currentType();
            var result = calculate(
                startInput ? startInput.value : '',
                endInput ? endInput.value : '',
                employee ? employee.weeklyOffDay : null,
                holidays,
                options.periodEnd || null,
                type.deductsQuota
            );

            var payload = {
                employee: employee,
                type: type,
                result: result,
                offDayLabel: employee && employee.weeklyOffDay !== null ? DAYS_ID[employee.weeklyOffDay] : 'Tidak diatur',
                attachmentRequiredAfterDays: Number(options.attachmentRequiredAfterDays || 1),
            };

            if (typeof options.onUpdate === 'function') {
                options.onUpdate(payload);
            }
        }

        [startInput, endInput, typeSelect, employeeSelect].forEach(function (el) {
            if (el) {
                el.addEventListener('change', render);
            }
        });

        render();
    }

    global.CutiPreview = {
        init: init,
        calculate: calculate,
        daysId: DAYS_ID,
    };
})(window);
