document.addEventListener('DOMContentLoaded', function () {
    const testButton = document.getElementById('testPayosConnectionButton');

    if (!testButton) {
        return;
    }

    testButton.addEventListener('click', function () {
        if (typeof window.Swal === 'undefined') {
            return;
        }

        const testUrl = this.getAttribute('data-test-url');

        if (!testUrl) {
            return;
        }

        window.Swal.fire({
            title: '\u0110ang ki\u1ec3m tra...',
            text: 'Vui l\u00f2ng ch\u1edd',
            allowOutsideClick: false,
            didOpen: function () {
                window.Swal.showLoading();
            },
        });

        fetch(testUrl)
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    return window.Swal.fire({
                        icon: 'success',
                        title: 'Th\u00e0nh c\u00f4ng',
                        text: data.message,
                    });
                }

                return window.Swal.fire({
                    icon: 'error',
                    title: 'K\u1ebft n\u1ed1i th\u1ea5t b\u1ea1i',
                    text: data.message,
                });
            })
            .catch(function () {
                window.Swal.fire({
                    icon: 'error',
                    title: 'L\u1ed7i',
                    text: 'Kh\u00f4ng th\u1ec3 k\u1ebft n\u1ed1i m\u00e1y ch\u1ee7 \u0111\u1ec3 ki\u1ec3m tra PayOS.',
                });
            });
    });
});
