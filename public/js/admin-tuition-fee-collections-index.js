(function () {
    if (window.__adminTuitionFeeCollectionsInitialized) return;
    window.__adminTuitionFeeCollectionsInitialized = true;

    const init = function () {
        const config = window.feeCollectionsPageConfig || {};
        const messages = config.messages || {};

        function hoistModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal || modal.parentElement === document.body) return;
            document.body.appendChild(modal);
        }

        const text = (value) => String(value || '').trim();
        const norm = (value) => text(value).toLowerCase();
        const setSelect = (select, value) => {
            if (!select) return;
            const next = value == null ? '' : String(value);
            select.value = Array.from(select.options).some((option) => String(option.value) === next) ? next : '';
        };

        function formatDateLabel(value) {
            const parts = text(value).split('-');
            return parts.length === 3 ? [parts[2], parts[1], parts[0]].join('/') : value;
        }

        function buildRange(option, semester) {
            if (!option || !option.dataset.startYear || !option.dataset.endYear) return null;
            const startYear = Number(option.dataset.startYear);
            const endYear = Number(option.dataset.endYear);
            const monthMatch = /^month_(\d{1,2})$/.exec(semester || '');

            if (monthMatch) {
                const month = Number(monthMatch[1]);
                const year = month >= 8 ? startYear : endYear;
                const lastDay = new Date(year, month, 0).getDate();
                const paddedMonth = String(month).padStart(2, '0');
                return {
                    min: `${year}-${paddedMonth}-01`,
                    max: `${year}-${paddedMonth}-${String(lastDay).padStart(2, '0')}`,
                    suggested: `${year}-${paddedMonth}-15`,
                    label: String(config.monthLabelTemplate || 'Month :number').replace(':number', String(month)),
                };
            }

            if (semester === '1') {
                return {
                    min: `${startYear}-08-01`,
                    max: `${startYear}-12-31`,
                    suggested: `${startYear}-09-15`,
                    label: messages.semester_1 || 'Semester 1',
                };
            }

            if (semester === '2') {
                return {
                    min: `${endYear}-01-01`,
                    max: `${endYear}-07-31`,
                    suggested: `${endYear}-02-15`,
                    label: messages.semester_2 || 'Semester 2',
                };
            }

            return {
                min: `${startYear}-08-01`,
                max: `${endYear}-07-31`,
                suggested: `${startYear}-08-31`,
                label: messages.full_year || 'Full year',
            };
        }

        function buildTermLabel(value) {
            const monthMatch = /^month_(\d{1,2})$/.exec(value || '');
            if (monthMatch) return String(config.monthLabelTemplate || 'Month :number').replace(':number', monthMatch[1]);
            if (value === '1') return messages.semester_1 || 'Semester 1';
            if (value === '2') return messages.semester_2 || 'Semester 2';
            return messages.full_year || 'Full year';
        }

        function syncDueDate(form) {
            const schoolYear = form.querySelector('.school-year-select');
            const semester = form.querySelector('.semester-select');
            const dueDate = form.querySelector('.due-date-input');
            const hint = form.querySelector('.due-range-hint');
            if (!schoolYear || !dueDate) return;

            const range = buildRange(schoolYear.options[schoolYear.selectedIndex], semester ? semester.value : '');
            if (!range) {
                dueDate.removeAttribute('min');
                dueDate.removeAttribute('max');
                if (hint) hint.textContent = messages.due_hint_missing_year || '';
                return;
            }

            dueDate.min = range.min;
            dueDate.max = range.max;
            if (!dueDate.value || dueDate.dataset.autofill === '1' || dueDate.value < range.min || dueDate.value > range.max) {
                dueDate.value = range.suggested;
                dueDate.dataset.autofill = '1';
            }
            if (hint) hint.textContent = `${range.label}: ${formatDateLabel(range.min)} - ${formatDateLabel(range.max)}.`;
        }

        function syncFeeType(form) {
            const feeTypeInput = form.querySelector('.fee-type-search');
            const feeTypeId = form.querySelector('.fee-type-id');
            const customFeeType = form.querySelector('.custom-fee-type-name');
            const amount = form.querySelector('.amount-input');
            if (!feeTypeInput || !feeTypeId) return;

            if (customFeeType && text(customFeeType.value) !== '') {
                feeTypeId.value = '';
                feeTypeInput.setCustomValidity('');
                return;
            }

            const list = feeTypeInput.getAttribute('list') ? document.getElementById(feeTypeInput.getAttribute('list')) : null;
            const matched = list ? Array.from(list.querySelectorAll('option')).find((option) => norm(option.value) === norm(feeTypeInput.value)) : null;
            if (!matched) {
                feeTypeId.value = '';
                feeTypeInput.setCustomValidity(text(feeTypeInput.value) === '' ? (messages.fee_type_or_custom_required || '') : '');
                if (amount && amount.dataset.autofill === '1') {
                    amount.value = '';
                    amount.dataset.autofill = '0';
                }
                return;
            }

            feeTypeId.value = matched.dataset.id || '';
            feeTypeInput.setCustomValidity('');
            if (amount && (!amount.value || amount.dataset.autofill === '1')) {
                amount.value = matched.dataset.amount || '';
                amount.dataset.autofill = '1';
            }
        }

        function studentParts(form) {
            const input = form.querySelector('.student-target-search');
            const hidden = form.querySelector('.student-target-id');
            const list = input && input.getAttribute('list') ? document.getElementById(input.getAttribute('list')) : null;
            const wrap = form.querySelector('.scope-student-wrap');
            return { input, hidden, list, wrap };
        }

        function setStudent(form, label, id, meta) {
            const { input, hidden, list } = studentParts(form);
            if (!input || !hidden) return;
            input.value = label || '';
            input.dataset.selectedLabel = label || '';
            input.dataset.selectedId = id ? String(id) : '';
            input.setCustomValidity('');
            hidden.value = id ? String(id) : '';
            if (!list) return;
            list.innerHTML = '';
            if (!label) return;
            const option = document.createElement('option');
            option.value = label;
            option.dataset.id = id ? String(id) : '';
            if (meta) option.label = meta;
            list.appendChild(option);
        }

        function studentVisible(form) {
            const { wrap } = studentParts(form);
            return Boolean(wrap && !wrap.classList.contains('d-none'));
        }

        function validateStudent(form, report) {
            const { input, hidden, list } = studentParts(form);
            if (!input || !hidden || !studentVisible(form)) {
                if (input) input.setCustomValidity('');
                return true;
            }

            const selectedLabel = input.dataset.selectedLabel || '';
            const selectedId = input.dataset.selectedId || '';
            if (selectedId && norm(input.value) === norm(selectedLabel)) {
                hidden.value = selectedId;
                input.setCustomValidity('');
                return true;
            }

            const matched = list ? Array.from(list.querySelectorAll('option')).find((option) => norm(option.value) === norm(input.value)) : null;
            if (!matched || !matched.dataset.id) {
                hidden.value = '';
                input.setCustomValidity(messages.student_invalid || '');
                if (report) input.reportValidity();
                return false;
            }

            input.dataset.selectedLabel = matched.value;
            input.dataset.selectedId = matched.dataset.id;
            hidden.value = matched.dataset.id;
            input.setCustomValidity('');
            return true;
        }

        function fetchStudents(input) {
            const keyword = text(input.value);
            const list = input.getAttribute('list') ? document.getElementById(input.getAttribute('list')) : null;
            if (!list) return;
            if (!config.studentSuggestionsUrl || (keyword !== '' && keyword.length < 2)) return;

            const requestKey = keyword;
            input.dataset.requestKey = requestKey;
            fetch(`${config.studentSuggestionsUrl}?q=${encodeURIComponent(keyword)}`, { headers: { Accept: 'application/json' } })
                .then((response) => response.ok ? response.json() : [])
                .then((items) => {
                    if (input.dataset.requestKey !== requestKey) return;
                    list.innerHTML = '';
                    (Array.isArray(items) ? items : []).forEach((item) => {
                        const option = document.createElement('option');
                        option.value = item.label || '';
                        option.dataset.id = String(item.id || '');
                        if (item.meta) option.label = item.meta;
                        list.appendChild(option);
                    });
                })
                .catch(() => {});
        }

        function buildName(form) {
            const explicitName = text(form.querySelector('.collection-name-input')?.value);
            if (explicitName !== '') return explicitName;

            const feeType = text(form.querySelector('.custom-fee-type-name')?.value) || text(form.querySelector('.fee-type-search')?.value) || messages.default_fee_type_name || 'Fee collection';
            const scopeMode = form.querySelector('.scope-mode-select')?.value || 'all';
            const grade = form.querySelector('.scope-grade-select')?.value || '';
            const student = text(form.querySelector('.student-target-search')?.value);
            const schoolYear = text(form.querySelector('.school-year-select')?.selectedOptions?.[0]?.text);
            const term = buildTermLabel(form.querySelector('.semester-select')?.value || '');
            let scope = messages.scope_all || 'Whole school';
            if (scopeMode === 'grade' && grade) scope = String(messages.scope_grade || 'Grade :grade').replace(':grade', grade);
            if (scopeMode === 'student' && student) scope = student;
            return [feeType, scope, term, schoolYear].filter(Boolean).join(' - ');
        }

        function syncNamePreview(form) {
            const preview = form.querySelector('.collection-name-preview');
            if (!preview) return;
            const name = buildName(form);
            preview.textContent = name ? String(messages.auto_name_generated || ':name').replace(':name', name) : (messages.auto_name_default || '');
        }

        function syncScope(form) {
            const mode = form.querySelector('.scope-mode-select');
            const gradeWrap = form.querySelector('.scope-grade-wrap');
            const grade = form.querySelector('.scope-grade-select');
            const { input, hidden, wrap } = studentParts(form);
            if (!mode) return;

            if (gradeWrap) gradeWrap.classList.toggle('d-none', mode.value !== 'grade');
            if (wrap) wrap.classList.toggle('d-none', mode.value !== 'student');
            if (grade && mode.value !== 'grade') grade.value = '';
            if (mode.value !== 'student' && input && hidden) setStudent(form, '', '', '');
            syncNamePreview(form);
        }

        function syncEditLock(form) {
            if (!form || form.id !== 'feeCollectionEditForm') return;
            const locked = form.dataset.lockedScope === '1';
            const scopeMode = form.querySelector('.scope-mode-select');
            const schoolYear = form.querySelector('.school-year-select');
            const schoolYearHidden = form.querySelector('.locked-school-year-input');
            const grade = form.querySelector('.scope-grade-select');
            const gradeHidden = form.querySelector('.locked-grade-input');
            const semester = form.querySelector('.semester-select');
            const semesterHidden = form.querySelector('.locked-semester-input');
            const feeType = form.querySelector('.fee-type-search');
            const customFeeType = form.querySelector('.custom-fee-type-name');
            const student = form.querySelector('.student-target-search');
            const note = form.querySelector('.js-locked-note');

            if (note) note.classList.toggle('d-none', !locked);
            if (scopeMode) scopeMode.disabled = locked;
            if (schoolYear && schoolYearHidden) {
                schoolYear.disabled = locked;
                schoolYearHidden.disabled = !locked;
                schoolYearHidden.value = locked ? schoolYear.value : '';
            }
            if (grade && gradeHidden) {
                grade.disabled = locked;
                gradeHidden.disabled = !(locked && scopeMode && scopeMode.value === 'grade');
                gradeHidden.value = locked && scopeMode && scopeMode.value === 'grade' ? grade.value : '';
            }
            if (semester && semesterHidden) {
                semester.disabled = locked;
                semesterHidden.disabled = !locked;
                semesterHidden.value = locked ? semester.value : '';
            }
            if (feeType) feeType.readOnly = locked;
            if (customFeeType) customFeeType.readOnly = locked;
            if (student) student.readOnly = locked;
        }

        function populateEdit(payload) {
            const form = document.getElementById('feeCollectionEditForm');
            if (!form || !payload) return;

            form.action = payload.action || form.action;
            form.dataset.lockedScope = payload.hasGenerated === true || payload.hasGenerated === '1' ? '1' : '0';
            form.querySelector('.fee-collection-id-input').value = payload.id || '';
            setSelect(form.querySelector('.school-year-select'), payload.schoolYearId || '');
            form.querySelector('.collection-name-input').value = payload.name || '';
            form.querySelector('.fee-type-search').value = payload.feeTypeSearch || '';
            form.querySelector('.fee-type-id').value = payload.feeTypeId || '';
            form.querySelector('.custom-fee-type-name').value = payload.customFeeTypeName || '';
            form.querySelector('.scope-mode-select').value = payload.scopeMode || 'all';
            setSelect(form.querySelector('.scope-grade-select'), payload.grade || '');
            setStudent(form, payload.studentLabel || '', payload.studentId || '', payload.studentMeta || '');
            setSelect(form.querySelector('.semester-select'), payload.semester || '');
            form.querySelector('.due-date-input').value = payload.dueDate || '';
            form.querySelector('.due-date-input').dataset.autofill = '0';
            form.querySelector('.amount-input').value = payload.amount || '';
            form.querySelector('.amount-input').dataset.autofill = '0';
            form.querySelector('.js-is-active-checkbox').checked = payload.isActive === true || payload.isActive === 1 || payload.isActive === '1';
            syncScope(form);
            syncFeeType(form);
            syncDueDate(form);
            syncNamePreview(form);
            syncEditLock(form);
        }

        function initForm(form) {
            form.querySelector('.collection-name-input')?.addEventListener('input', () => syncNamePreview(form));
            form.querySelector('.fee-type-search')?.addEventListener('input', () => { syncFeeType(form); syncNamePreview(form); });
            form.querySelector('.fee-type-search')?.addEventListener('change', () => { syncFeeType(form); syncNamePreview(form); });
            form.querySelector('.custom-fee-type-name')?.addEventListener('input', () => { syncFeeType(form); syncNamePreview(form); });
            form.querySelector('.custom-fee-type-name')?.addEventListener('change', () => { syncFeeType(form); syncNamePreview(form); });
            form.querySelector('.amount-input')?.addEventListener('input', (event) => { event.currentTarget.dataset.autofill = '0'; });
            form.querySelector('.due-date-input')?.addEventListener('input', (event) => { event.currentTarget.dataset.autofill = '0'; });
            form.querySelector('.school-year-select')?.addEventListener('change', () => { syncDueDate(form); syncNamePreview(form); syncEditLock(form); });
            form.querySelector('.semester-select')?.addEventListener('change', () => { syncDueDate(form); syncNamePreview(form); syncEditLock(form); });
            form.querySelector('.scope-mode-select')?.addEventListener('change', () => { syncScope(form); syncEditLock(form); });
            form.querySelector('.scope-grade-select')?.addEventListener('change', () => { syncNamePreview(form); syncEditLock(form); });

            const { input, hidden } = studentParts(form);
            if (input && hidden) {
                input.addEventListener('input', () => {
                    if (norm(input.value) !== norm(input.dataset.selectedLabel || '')) {
                        input.dataset.selectedLabel = '';
                        input.dataset.selectedId = '';
                        hidden.value = '';
                    }
                    input.setCustomValidity('');
                    syncNamePreview(form);
                    if (!studentVisible(form)) return;
                    clearTimeout(input.__studentTimer);
                    if (text(input.value) !== '' && text(input.value).length < 2) return;
                    input.__studentTimer = setTimeout(() => fetchStudents(input), 250);
                });
                input.addEventListener('change', () => { validateStudent(form, false); syncNamePreview(form); });
            }

            form.addEventListener('submit', (event) => {
                if (!validateStudent(form, true)) event.preventDefault();
            });

            syncScope(form);
            syncFeeType(form);
            validateStudent(form, false);
            syncDueDate(form);
            syncNamePreview(form);
            syncEditLock(form);
        }

        hoistModal(config.createModalId || 'createFeeCollectionModal');
        hoistModal(config.editModalId || 'feeCollectionEditModal');

        document.querySelectorAll('.js-fee-collection-form').forEach(initForm);

        const filterForm = document.getElementById('feeCollectionsFilterForm');
        if (filterForm) {
            const search = filterForm.querySelector('input[name="search"]');
            const schoolYear = filterForm.querySelector('select[name="school_year"]');
            search?.addEventListener('input', () => {
                clearTimeout(search.__filterTimer);
                if (text(search.value) !== '' && text(search.value).length < 2) return;
                search.__filterTimer = setTimeout(() => filterForm.requestSubmit(), Number(config.filterDebounceMs || 350));
            });
            schoolYear?.addEventListener('change', () => filterForm.requestSubmit());
        }

        document.getElementById(config.editModalId || 'feeCollectionEditModal')?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (trigger && trigger.classList.contains('js-open-fee-collection-edit')) populateEdit(trigger.dataset);
        });

        if (config.shouldOpenCreateModal && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById(config.createModalId || 'createFeeCollectionModal')).show();
        }

        if (config.editModalState && window.bootstrap?.Modal) {
            populateEdit(config.editModalState);
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById(config.editModalId || 'feeCollectionEditModal')).show();
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
