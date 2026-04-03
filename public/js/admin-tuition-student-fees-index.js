document.addEventListener('DOMContentLoaded', function () {
    var DONG_SUFFIX = '\u0111';

    function toNumber(value) {
        var amount = Number(value || 0);
        return Number.isFinite(amount) ? amount : 0;
    }

    function formatMoney(value) {
        return toNumber(value).toLocaleString('vi-VN') + DONG_SUFFIX;
    }

    function relocateModal(modalId) {
        var modal = document.getElementById(modalId);

        if (!modal) {
            return null;
        }

        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        return modal;
    }

    function submitForm(form) {
        if (!form) {
            return;
        }

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
            return;
        }

        form.submit();
    }

    function updateAmountInputLimits(input, value) {
        if (!input) {
            return;
        }

        var amount = Math.max(toNumber(value), 0);
        var min = amount >= 1000 ? 1000 : (amount > 0 ? 1 : 0);
        var suggestedValue = amount >= 1000
            ? (Math.floor(amount / 1000) * 1000 || amount)
            : amount;

        input.min = String(min);
        input.max = String(amount > 0 ? amount : min);
        input.value = String(Math.max(Math.min(suggestedValue, amount || min), min));
    }

    function bindBusyEmailForms() {
        document.querySelectorAll('.js-fee-notice-email-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var submitButton = form.querySelector('.js-fee-notice-submit-btn');

                if (submitButton && submitButton.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }

                if (submitButton) {
                    submitButton.dataset.submitting = '1';
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>\u0110ang x\u1ebfp h\u00e0ng';
                }

                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'info',
                        title: '\u0110ang x\u1ebfp h\u00e0ng g\u1eedi email',
                        text: 'H\u1ec7 th\u1ed1ng \u0111ang chu\u1ea9n b\u1ecb phi\u1ebfu h\u1ecdc ph\u00ed g\u1eedi cho ph\u1ee5 huynh. Vui l\u00f2ng ch\u1edd trong gi\u00e2y l\u00e1t.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: function () {
                            window.Swal.showLoading();
                        },
                    });
                }
            });
        });
    }

    function bindLazyFilters() {
        var form = document.getElementById('studentFeesFilterForm');

        if (!form) {
            return;
        }

        var searchInput = form.querySelector('input[name="search"]');
        var selectFields = Array.prototype.slice.call(form.querySelectorAll('select[name]'));

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.clearTimeout(searchInput.__filterTimer);

                var keyword = searchInput.value.trim();
                if (keyword !== '' && keyword.length < 2) {
                    return;
                }

                searchInput.__filterTimer = window.setTimeout(function () {
                    submitForm(form);
                }, 350);
            });
        }

        selectFields.forEach(function (selectField) {
            selectField.addEventListener('change', function () {
                submitForm(form);
            });
        });
    }

    function renderGroupDetailLoading(panel) {
        if (!panel) {
            return;
        }

        panel.innerHTML = '<div class="student-fees-group-loading text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status" aria-hidden="true"></div><span>\u0110ang t\u1ea3i chi ti\u1ebft h\u1ecdc ph\u00ed...</span></div>';
    }

    function renderGroupDetailError(panel) {
        if (!panel) {
            return;
        }

        panel.innerHTML = '<div class="alert alert-warning m-3 mb-0" role="alert"><div class="mb-2">Kh\u00f4ng t\u1ea3i \u0111\u01b0\u1ee3c chi ti\u1ebft h\u1ecdc ph\u00ed. Vui l\u00f2ng th\u1eed l\u1ea1i.</div><button type="button" class="btn btn-sm btn-outline-secondary js-student-fees-retry-details">Th\u1eed l\u1ea1i</button></div>';
    }

    function loadGroupDetail(collapse, forceReload) {
        if (!collapse) {
            return;
        }

        if (!forceReload && collapse.dataset.loaded === '1') {
            return;
        }

        if (collapse.dataset.loading === '1') {
            return;
        }

        var panel = collapse.querySelector('.js-student-fees-detail-panel');
        var detailsUrl = collapse.dataset.detailsUrl || '';

        if (!panel || detailsUrl === '' || !window.fetch) {
            return;
        }

        collapse.dataset.loading = '1';
        renderGroupDetailLoading(panel);

        fetch(detailsUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Request failed');
                }

                return response.text();
            })
            .then(function (html) {
                panel.innerHTML = html;
                collapse.dataset.loaded = '1';
            })
            .catch(function () {
                collapse.dataset.loaded = '0';
                renderGroupDetailError(panel);
            })
            .finally(function () {
                collapse.dataset.loading = '0';
            });
    }

    function bindLazyGroupDetails() {
        document.querySelectorAll('.js-student-fees-detail-collapse').forEach(function (collapse) {
            collapse.addEventListener('show.bs.collapse', function () {
                loadGroupDetail(collapse, false);
            });

            collapse.addEventListener('click', function (event) {
                var retryButton = event.target.closest('.js-student-fees-retry-details');

                if (!retryButton) {
                    return;
                }

                event.preventDefault();
                loadGroupDetail(collapse, true);
            });
        });
    }

    function bindGroupEmailModal() {
        var modal = relocateModal('studentFeesGroupEmailModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeesGroupEmailForm');

            if (!trigger || !form) {
                return;
            }

            form.action = trigger.dataset.action || '';

            var studentField = form.querySelector('.js-student-fees-group-student');
            var emailField = form.querySelector('.js-student-fees-group-email');
            var outstandingCount = form.querySelector('.js-student-fees-group-outstanding-count');
            var remainingAmount = form.querySelector('.js-student-fees-group-remaining-amount');
            var studentCode = trigger.dataset.studentCode || '-';
            var studentName = trigger.dataset.studentName || '-';

            if (studentField) {
                studentField.value = studentName + ' - ' + studentCode;
            }

            if (emailField) {
                emailField.value = trigger.dataset.recipientEmail || '';
            }

            if (outstandingCount) {
                outstandingCount.textContent = String(trigger.dataset.outstandingCount || '0');
            }

            if (remainingAmount) {
                remainingAmount.textContent = formatMoney(trigger.dataset.remainingAmount || 0);
            }
        });
    }

    function bindSingleEmailModal() {
        var modal = relocateModal('studentFeeEmailModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeeEmailForm');

            if (!trigger || !form) {
                return;
            }

            form.action = trigger.dataset.action || '';

            var studentField = form.querySelector('.js-student-fee-email-student');
            var emailField = form.querySelector('.js-student-fee-email-address');

            if (studentField) {
                studentField.value = trigger.dataset.studentLabel || '-';
            }

            if (emailField) {
                emailField.value = trigger.dataset.recipientEmail || '';
            }
        });
    }

    function bindPaymentModal() {
        var modal = relocateModal('studentFeePaymentModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeePaymentForm');

            if (!trigger || !form) {
                return;
            }

            var remainingAmount = toNumber(trigger.dataset.remainingAmount);
            var studentFeeIdField = form.querySelector('.js-student-fee-payment-id');
            var studentField = form.querySelector('.js-student-fee-payment-student');
            var feeTypeField = form.querySelector('.js-student-fee-payment-fee-type');
            var remainingField = form.querySelector('.js-student-fee-payment-remaining-label');
            var amountInput = form.querySelector('.js-student-fee-payment-amount');

            if (studentFeeIdField) {
                studentFeeIdField.value = trigger.dataset.studentFeeId || '';
            }

            if (studentField) {
                studentField.value = trigger.dataset.studentLabel || '-';
            }

            if (feeTypeField) {
                feeTypeField.value = trigger.dataset.feeTypeName || '-';
            }

            if (remainingField) {
                remainingField.value = formatMoney(remainingAmount);
            }

            updateAmountInputLimits(amountInput, remainingAmount);
        });
    }

    function bindEditModal() {
        var modal = relocateModal('studentFeeEditModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeeEditForm');

            if (!trigger || !form) {
                return;
            }

            var amountField = form.querySelector('.js-student-fee-edit-amount');
            var paidAmountField = form.querySelector('.js-student-fee-edit-paid-amount');
            var statusField = form.querySelector('.js-student-fee-edit-status');

            form.action = trigger.dataset.action || '';

            if (amountField) {
                amountField.value = trigger.dataset.amount || '';
            }

            if (paidAmountField) {
                paidAmountField.value = formatMoney(trigger.dataset.paidAmount || 0);
            }

            if (statusField) {
                statusField.value = trigger.dataset.statusLabel || '';
            }
        });
    }

    function bindAdjustmentModal() {
        var modal = relocateModal('studentFeeAdjustmentModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeeAdjustmentForm');

            if (!trigger || !form) {
                return;
            }

            var studentField = form.querySelector('.js-student-fee-adjustment-student');
            var feeTypeField = form.querySelector('.js-student-fee-adjustment-fee-type');
            var currentAmountField = form.querySelector('.js-student-fee-adjustment-current-amount');
            var paidAmountField = form.querySelector('.js-student-fee-adjustment-paid-amount');
            var remainingAmountField = form.querySelector('.js-student-fee-adjustment-remaining-amount');
            var latestNote = form.querySelector('.js-student-fee-adjustment-latest-note');
            var noteText = trigger.dataset.latestAdjustmentNote || '';

            form.action = trigger.dataset.action || '';

            if (studentField) {
                studentField.value = trigger.dataset.studentLabel || '-';
            }

            if (feeTypeField) {
                feeTypeField.value = trigger.dataset.feeTypeName || '-';
            }

            if (currentAmountField) {
                currentAmountField.textContent = formatMoney(trigger.dataset.currentAmount || 0);
            }

            if (paidAmountField) {
                paidAmountField.textContent = formatMoney(trigger.dataset.paidAmount || 0);
            }

            if (remainingAmountField) {
                remainingAmountField.textContent = formatMoney(trigger.dataset.remainingAmount || 0);
            }

            if (latestNote) {
                latestNote.textContent = noteText !== '' ? ('Dieu chinh gan nhat: ' + noteText) : '';
                latestNote.classList.toggle('d-none', noteText === '');
            }
        });
    }

    function bindCreditTransferModal() {
        var modal = relocateModal('studentFeeCreditTransferModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('studentFeeCreditTransferForm');

            if (!trigger || !form) {
                return;
            }

            var sourceField = form.querySelector('.js-student-fee-transfer-source');
            var creditField = form.querySelector('.js-student-fee-transfer-credit-label');
            var studentField = form.querySelector('.js-student-fee-transfer-student');
            var remainingField = form.querySelector('.js-student-fee-transfer-remaining-label');
            var amountInput = form.querySelector('.js-student-fee-transfer-amount');
            var destinationSelect = form.querySelector('.js-student-fee-transfer-destination');
            var options = [];

            form.action = trigger.dataset.action || '';

            if (sourceField) {
                sourceField.value = trigger.dataset.sourceLabel || '-';
            }

            if (creditField) {
                creditField.value = formatMoney(trigger.dataset.availableCredit || 0);
            }

            if (studentField) {
                studentField.textContent = trigger.dataset.studentLabel || '-';
            }

            if (remainingField) {
                remainingField.textContent = formatMoney(trigger.dataset.remainingAmount || 0);
            }

            updateAmountInputLimits(amountInput, trigger.dataset.availableCredit || 0);

            try {
                options = JSON.parse(trigger.dataset.transferOptions || '[]');
            } catch (error) {
                options = [];
            }

            if (!destinationSelect) {
                return;
            }

            destinationSelect.innerHTML = '<option value="">Chon khoan nhan bu tru</option>';

            options.forEach(function (optionData) {
                var option = document.createElement('option');
                option.value = String(optionData.id || '');
                option.textContent = optionData.label || '';
                destinationSelect.appendChild(option);
            });
        });
    }

    bindBusyEmailForms();
    bindLazyFilters();
    bindLazyGroupDetails();
    bindGroupEmailModal();
    bindSingleEmailModal();
    bindPaymentModal();
    bindEditModal();
    bindAdjustmentModal();
    bindCreditTransferModal();
});
