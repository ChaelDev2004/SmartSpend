<x-layouts.app>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow" style="border-left:4px solid #0e7c6b;">
                <div class="card-header py-3" style="background:#0e7c6b; color:#fff;">
                    <h4 class="mb-0">
                        <i class="fas fa-box-archive mr-2"></i>Confirm Archive
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert" style="background:rgba(14,124,107,.08); border-color:rgba(14,124,107,.25);">
                        <div class="d-flex">
                            <div class="mr-3">
                                <i class="fas fa-box-archive fa-2x" style="color:#0e7c6b;"></i>
                            </div>
                            <div>
                                <h5 class="alert-heading">Move this account to archive</h5>
                                <p class="mb-0">Only inactive users can be archived. They can be restored later, and will auto-restore if they log in again. Permanent deletion happens after the configured retention period.</p>
                            </div>
                        </div>
                    </div>

                    <div class="card border mb-4">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                @if($user->profile_image)
                                    <img src="{{ asset('storage/' . $user->profile_image) }}"
                                         alt="{{ $user->name }}"
                                         class="rounded-circle mr-3"
                                         style="width: 60px; height: 60px; object-fit: cover;">
                                @else
                                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center mr-3"
                                         style="width: 60px; height: 60px; background:#0e7c6b;">
                                        <span class="h4 mb-0">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    </div>
                                @endif
                                <div>
                                    <h5 class="mb-1">{{ $user->name }}</h5>
                                    <p class="text-muted mb-0">{{ $user->email }}</p>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <small class="text-muted">Role</small>
                                        <div class="font-weight-bold">
                                            {{ $user->role_label }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <small class="text-muted">Status</small>
                                        <div class="font-weight-bold">
                                            @if($user->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
                    @endphp

                    @if(!$canArchive)
                        <div class="alert alert-warning">
                            This user is still active. Deactivate them first before archiving.
                        </div>
                    @endif

                    <form action="{{ route('user-management.destroy.post', $user) }}" method="POST" id="deleteForm">
                        @csrf
                        @method('POST')

                        <div class="d-flex justify-content-between mt-4">
                            <a href="{{ route('user-management') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Cancel
                            </a>
                            <button type="submit"
                                    class="btn"
                                    style="background:#0e7c6b; color:#fff;"
                                    @disabled(!$canArchive)>
                                <i class="fas fa-box-archive mr-1"></i> Archive User
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</x-layouts.app>
