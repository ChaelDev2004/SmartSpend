<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
/*
 * SweetAlert2 v11 scopes its button rules inside :where(), which carries zero
 * specificity, so the Tailwind Preflight reset in styles.css (button {
 * background-color: transparent; color: inherit }) wins and the buttons render
 * invisible. These selectors outweigh the reset while still honouring the
 * per-call *ButtonColor options, which SweetAlert sets as inline custom props.
 */
.swal2-container .swal2-actions .swal2-styled {
    border: 0;
    border-radius: 10px;
    padding: .62em 1.5em;
    font-family: inherit;
    font-size: .95rem;
    font-weight: 600;
    color: #fff;
    background-image: none;
    box-shadow: none;
}

.swal2-container .swal2-actions .swal2-styled.swal2-confirm {
    background-color: var(--swal2-confirm-button-background-color, #5c6ef8);
}

.swal2-container .swal2-actions .swal2-styled.swal2-cancel {
    background-color: var(--swal2-cancel-button-background-color, #8b8fa8);
}

.swal2-container .swal2-actions .swal2-styled.swal2-deny {
    background-color: var(--swal2-deny-button-background-color, #f5445e);
}

.swal2-container .swal2-actions .swal2-styled:hover { filter: brightness(1.08); }

.swal2-container .swal2-actions .swal2-styled:focus-visible {
    outline: 2px solid #fff;
    outline-offset: -4px;
    box-shadow: 0 0 0 3px rgba(92, 110, 248, .45);
}

.swal2-container .swal2-close { color: #8b8fa8; background-color: transparent; }
.swal2-container .swal2-close:hover { color: #f5445e; }
</style>
<script>
(function () {
    function showSwal(payload) {
        if (!window.Swal || !payload) return;

        let data = payload;
        if (Array.isArray(payload)) {
            data = payload[0] || {};
        } else if (payload && typeof payload === 'object' && payload.detail !== undefined) {
            data = Array.isArray(payload.detail) ? (payload.detail[0] || {}) : payload.detail;
        }

        if (!data || (typeof data === 'object' && !data.icon && !data.title && !data.text && !data.message)) {
            return;
        }

        Swal.fire({
            icon: data.icon || 'info',
            title: data.title || '',
            text: data.text || data.message || '',
            confirmButtonColor: '#0e7c6b',
            timer: data.timer || (data.icon === 'success' ? 2200 : undefined),
            timerProgressBar: !!(data.timer || data.icon === 'success'),
            showConfirmButton: data.showConfirmButton !== false && data.icon !== 'success',
        });
    }

    function bindLivewireSwal() {
        if (!window.Livewire || typeof Livewire.on !== 'function') return;

        Livewire.on('swal', function (...args) {
            showSwal(args.length === 1 ? args[0] : Object.assign({}, ...args.filter(a => a && typeof a === 'object')));
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        @if (session('success'))
            showSwal({
                icon: 'success',
                title: 'Success',
                text: @json(session('success')),
            });
        @endif

        @if (session('message'))
            showSwal({
                icon: 'success',
                title: 'Success',
                text: @json(session('message')),
            });
        @endif

        @if (session('error'))
            showSwal({
                icon: 'error',
                title: 'Error',
                text: @json(session('error')),
                showConfirmButton: true,
            });
        @endif

        @if (session('warning'))
            showSwal({
                icon: 'warning',
                title: 'Notice',
                text: @json(session('warning')),
                showConfirmButton: true,
            });
        @endif

        @if ($errors->any())
            showSwal({
                icon: 'error',
                title: 'Login failed',
                text: @json($errors->first()),
                showConfirmButton: true,
            });
        @endif
    });

    // Register immediately if Livewire already booted; otherwise wait for init.
    if (window.Livewire) {
        bindLivewireSwal();
    }
    document.addEventListener('livewire:init', bindLivewireSwal);
    document.addEventListener('livewire:initialized', bindLivewireSwal);

    window.addEventListener('swal', function (event) {
        showSwal(event);
    });
})();
</script>
