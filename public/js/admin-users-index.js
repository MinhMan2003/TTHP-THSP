document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.delete-btn').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();

            if (typeof window.Swal === 'undefined') {
                return;
            }

            const userName = this.getAttribute('data-user-name');
            const userAccount = this.getAttribute('data-user-account');
            const form = this.closest('.delete-form');

            window.Swal.fire({
                title: 'X\u00e1c nh\u1eadn x\u00f3a?',
                html: `B\u1ea1n c\u00f3 ch\u1eafc ch\u1eafn mu\u1ed1n x\u00f3a ng\u01b0\u1eddi d\u00f9ng<br><strong>"${userName}"</strong><br><small class="text-muted">${userAccount}</small>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash me-2"></i>X\u00f3a',
                cancelButtonText: '<i class="fas fa-times me-2"></i>H\u1ee7y',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed && form) {
                    form.submit();
                }
            });
        });
    });
});
