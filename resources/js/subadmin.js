
    $(document).ready(function() {
        // Handle approve button click
        $('.approve-btn').on('click', function() {
            const contentId = $(this).data('content-id');
            $(`#approveModal${contentId}`).modal('show');
        });

        // Handle reject button click
        $('.reject-btn').on('click', function() {
            const contentId = $(this).data('content-id');
            $(`#rejectModal${contentId}`).modal('show');
        });

        // Form validation for reject modal
        $('form').on('submit', function(e) {
            const form = $(this);
            if (form.find('textarea[name="rejection_reason"]').length) {
                const reason = form.find('textarea[name="rejection_reason"]').val().trim();
                if (!reason) {
                    e.preventDefault();
                    alert('Please provide a rejection reason.');
                    return false;
                }
            }
        });
    });

