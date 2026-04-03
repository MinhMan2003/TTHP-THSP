document.addEventListener('DOMContentLoaded', function () {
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

    function bindLazyFilters() {
        var form = document.getElementById('transactionsFilterForm');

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

    function bindSuggestions() {
        var form = document.getElementById('transactionsFilterForm');

        if (!form || !window.fetch) {
            return;
        }

        var searchInput = form.querySelector('input[name="search"]');
        if (!searchInput) {
            return;
        }

        var datalistId = searchInput.getAttribute('list');
        var datalist = datalistId ? document.getElementById(datalistId) : null;
        var suggestionsUrl = searchInput.dataset.suggestionsUrl || '';
        var activeController = null;

        if (!datalist || suggestionsUrl === '') {
            return;
        }

        searchInput.addEventListener('input', function () {
            window.clearTimeout(searchInput.__suggestionTimer);

            var keyword = searchInput.value.trim();
            if (keyword.length < 2) {
                if (activeController) {
                    activeController.abort();
                }

                if (keyword === '') {
                    datalist.innerHTML = '';
                }

                return;
            }

            searchInput.__suggestionTimer = window.setTimeout(function () {
                if (activeController) {
                    activeController.abort();
                }

                activeController = typeof AbortController === 'function' ? new AbortController() : null;

                fetch(suggestionsUrl + '?q=' + encodeURIComponent(keyword), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeController ? activeController.signal : undefined,
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Suggestion request failed');
                        }

                        return response.json();
                    })
                    .then(function (suggestions) {
                        if (!Array.isArray(suggestions)) {
                            return;
                        }

                        datalist.innerHTML = '';

                        suggestions.forEach(function (value) {
                            if (typeof value !== 'string' || value.trim() === '') {
                                return;
                            }

                            var option = document.createElement('option');
                            option.value = value;
                            datalist.appendChild(option);
                        });
                    })
                    .catch(function (error) {
                        if (error && error.name === 'AbortError') {
                            return;
                        }
                    });
            }, 200);
        });
    }

    function bindUpdateStatusModal() {
        var modal = relocateModal('updateStatusModal');

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var form = document.getElementById('updateStatusForm');
            var select = document.getElementById('updateStatusSelect');

            if (!trigger || !form || !select) {
                return;
            }

            var actionTemplate = form.dataset.actionTemplate || '';
            var currentStatus = trigger.dataset.currentStatus || 'pending';
            form.action = actionTemplate.replace('__PAYMENT_ID__', trigger.dataset.paymentId || '');
            select.value = currentStatus;

            if (select.value !== currentStatus) {
                select.value = 'pending';
            }
        });
    }

    bindLazyFilters();
    bindSuggestions();
    bindUpdateStatusModal();
});
