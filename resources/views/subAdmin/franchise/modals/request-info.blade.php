<!-- resources/views/subadmin/franchise/modals/request-info.blade.php -->
<div class="modal fade" id="quickRequestInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="quickRequestInfoForm" action="{{ route('subadmin.franchise.request-more-info', ':id') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-question-circle me-2"></i> Request More Information</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>What additional information do you need from the applicant?</p>
                    <div class="mb-3">
                        <label for="moreInfoNotes" class="form-label">Information Request <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="moreInfoNotes" name="admin_notes" rows="4" required
                                  placeholder="Specify what additional information or documents you need..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Request Information</button>
                </div>
            </div>
        </form>
    </div>
</div>
