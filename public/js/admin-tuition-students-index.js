(function () {
    if (window.__adminTuitionStudentsIndexInitialized) {
        return;
    }

    window.__adminTuitionStudentsIndexInitialized = true;

    const init = function () {
        const config = window.studentsPageConfig || {};
        const gradeOptionsBySchoolLevel = config.gradeOptionsBySchoolLevel || {};
        const modalPartialUrls = config.modalPartialUrls || {};
        const busyButtons = new WeakSet();
        const managedModalIds = [
            config.createModalId || 'createStudentModal',
            config.importModalId || 'importStudentsModal',
        ].filter(Boolean);
        const modalMarkupCache = new Map();
        const modalRequestCache = new Map();

        function getCreateSchoolLevelField() {
            return document.getElementById('createSchoolLevelField');
        }

        function getCreateGradeField() {
            return document.getElementById('createGradeField');
        }

        function activateBusyState(button) {
            if (!button || busyButtons.has(button)) {
                return;
            }

            const label = button.querySelector('.students-btn-label') || button;
            const busyText = button.dataset.busyText ? button.dataset.busyText.trim() : '';
            button.dataset.originalText = label.textContent.trim();

            if (busyText) {
                label.textContent = busyText;
            }

            button.setAttribute('data-busy-active', 'true');
            busyButtons.add(button);
        }

        function bindBusyForm(formId) {
            const form = document.getElementById(formId);
            if (!form || form.dataset.studentsBusyBound === 'true') {
                return;
            }

            form.dataset.studentsBusyBound = 'true';

            form.addEventListener('submit', function () {
                const submitButton = form.querySelector('button[type="submit"]');
                activateBusyState(submitButton);
            });
        }

        function bindLazyFilters(formId) {
            const form = document.getElementById(formId);
            if (!form) {
                return;
            }

            const searchInput = form.querySelector('input[name="search"]');
            const selectFields = Array.from(form.querySelectorAll('select[name]'));

            if (searchInput && searchInput.dataset.studentsSearchBound !== 'true') {
                searchInput.dataset.studentsSearchBound = 'true';

                let searchTimer = null;

                searchInput.addEventListener('input', function () {
                    window.clearTimeout(searchTimer);

                    const keyword = searchInput.value.trim();
                    if (keyword !== '' && keyword.length < 2) {
                        return;
                    }

                    searchTimer = window.setTimeout(function () {
                        form.requestSubmit();
                    }, 350);
                });
            }

            selectFields.forEach(function (selectField) {
                if (selectField.dataset.studentsFilterBound === 'true') {
                    return;
                }

                selectField.dataset.studentsFilterBound = 'true';
                selectField.addEventListener('change', function () {
                    form.requestSubmit();
                });
            });
        }

        function relocateModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) {
                return null;
            }

            modal.classList.add('students-page-modal');

            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            return modal;
        }

        function renderGradeOptions() {
            const schoolLevelField = getCreateSchoolLevelField();
            const gradeField = getCreateGradeField();

            if (!schoolLevelField || !gradeField) {
                return;
            }

            const options = gradeOptionsBySchoolLevel[schoolLevelField.value] || [];
            const selected = gradeField.dataset.selected || gradeField.value;

            gradeField.innerHTML = '';

            if (!options.length) {
                gradeField.innerHTML = '<option value="">' + (config.gradePlaceholder || 'Chọn khối') + '</option>';
                return;
            }

            options.forEach(function (grade) {
                const option = document.createElement('option');
                option.value = grade;
                option.textContent = grade;

                if (grade === selected) {
                    option.selected = true;
                }

                gradeField.appendChild(option);
            });
        }

        function bindCreateFormFields() {
            const schoolLevelField = getCreateSchoolLevelField();
            const gradeField = getCreateGradeField();

            if (!schoolLevelField || !gradeField) {
                return;
            }

            if (schoolLevelField.dataset.studentsGradeBound !== 'true') {
                schoolLevelField.dataset.studentsGradeBound = 'true';
                schoolLevelField.addEventListener('change', function () {
                    const currentGradeField = getCreateGradeField();

                    if (currentGradeField) {
                        currentGradeField.dataset.selected = '';
                    }

                    renderGradeOptions();
                });
            }

            renderGradeOptions();
        }

        function fetchModalMarkup(modalId) {
            const modalUrl = modalPartialUrls[modalId];
            if (!modalId || !modalUrl) {
                return Promise.resolve(null);
            }

            if (modalMarkupCache.has(modalId)) {
                return Promise.resolve(modalMarkupCache.get(modalId));
            }

            if (modalRequestCache.has(modalId)) {
                return modalRequestCache.get(modalId);
            }

            const request = window.fetch(modalUrl, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Unable to load modal ' + modalId);
                }

                return response.text();
            }).then(function (markup) {
                modalMarkupCache.set(modalId, markup);
                modalRequestCache.delete(modalId);

                return markup;
            }).catch(function (error) {
                modalRequestCache.delete(modalId);
                window.console.error(error);

                return null;
            });

            modalRequestCache.set(modalId, request);

            return request;
        }

        function hydrateManagedModal(modal) {
            if (!modal) {
                return null;
            }

            relocateModal(modal.id);
            bindBusyForm('createStudentForm');
            bindBusyForm('importStudentsForm');
            bindCreateFormFields();

            return modal;
        }

        function injectManagedModal(modalId, markup) {
            if (!markup) {
                return null;
            }

            const container = document.createElement('div');
            container.innerHTML = markup.trim();

            const modal = container.querySelector('#' + modalId);
            if (!modal) {
                return null;
            }

            document.body.appendChild(modal);

            return hydrateManagedModal(modal);
        }

        function ensureManagedModal(modalId) {
            const existingModal = relocateModal(modalId);
            if (existingModal) {
                return Promise.resolve(hydrateManagedModal(existingModal));
            }

            if (modalMarkupCache.has(modalId)) {
                return Promise.resolve(injectManagedModal(modalId, modalMarkupCache.get(modalId)));
            }

            return fetchModalMarkup(modalId).then(function (markup) {
                return injectManagedModal(modalId, markup);
            });
        }

        function openManagedModal(modalId) {
            if (!modalId || !window.bootstrap || !window.bootstrap.Modal) {
                return Promise.resolve();
            }

            return ensureManagedModal(modalId).then(function (modal) {
                if (!modal) {
                    return;
                }

                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            });
        }

        function bindManagedModalTrigger(button) {
            if (!button || button.dataset.studentsModalBound === 'true') {
                return;
            }

            button.dataset.studentsModalBound = 'true';

            button.addEventListener('click', function (event) {
                const modalId = button.getAttribute('data-students-modal-id');
                if (!modalId || !window.bootstrap || !window.bootstrap.Modal) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                openManagedModal(modalId);
            });
        }

        function warmManagedModals() {
            managedModalIds.forEach(function (modalId) {
                if (document.getElementById(modalId)) {
                    return;
                }

                fetchModalMarkup(modalId);
            });
        }

        document.querySelectorAll('[data-students-modal-trigger]').forEach(bindManagedModalTrigger);
        bindBusyForm('studentsFilterForm');
        bindLazyFilters('studentsFilterForm');
        bindBusyForm('createStudentForm');
        bindBusyForm('importStudentsForm');
        bindCreateFormFields();

        document.querySelectorAll('.students-export-link').forEach(function (link) {
            if (link.dataset.studentsBusyBound === 'true') {
                return;
            }

            link.dataset.studentsBusyBound = 'true';
            link.addEventListener('click', function () {
                activateBusyState(link);
            });
        });

        const importResult = document.getElementById(config.importResultId || 'studentsImportResult');
        if (importResult) {
            window.requestAnimationFrame(function () {
                importResult.classList.add('students-import-result--flash');
                importResult.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        if (config.shouldOpenCreateModal && window.bootstrap && window.bootstrap.Modal) {
            openManagedModal(config.createModalId || 'createStudentModal');
        }

        if (config.requestedModalId && window.bootstrap && window.bootstrap.Modal) {
            openManagedModal(config.requestedModalId);
        }

        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(warmManagedModals, { timeout: 1200 });
        } else {
            window.setTimeout(warmManagedModals, 1200);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
        return;
    }

    init();
})();
