<!-- resources/views/subadmin/franchise/modals/approve.blade.php -->
<div class="modal fade" id="quickApproveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="quickApproveForm" action="{{ route('subadmin.franchise.approve', ':id') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i> Approve Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to approve this franchise application?</p>
                    <p><strong>Note:</strong> The applicant stays on their member account. A Super Admin must provision a separate business account before MOP posting unlocks.</p>
                    <div class="mb-3">
                        <label for="approveNotes" class="form-label">Admin Notes (Optional)</label>
                        <textarea class="form-control" id="approveNotes" name="admin_notes" rows="3"
                                  placeholder="Add any notes for the applicant..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Application</button>
                </div>
            </div>
        </form>
    </div>
</div>
