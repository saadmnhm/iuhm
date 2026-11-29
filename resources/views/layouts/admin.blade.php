<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Association Initiative Urbaine | Admin Panel</title>
    <link rel="shortcut icon" href="{{ asset('assets/iuhm_logo.png') }}" type="image/x-icon">
    <meta name="description" content="Association Initiative Urbaine | Casablanca">
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/style.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"  />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">


    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head-scripts')
    @livewireStyles
    <!-- Alpine is bundled inside Livewire; do NOT load it separately -->
    <style>
        /* Global select styling */
        select {
            padding: 0.5rem 2rem 0.5rem 0.75rem !important;
            appearance: none !important;
            -webkit-appearance: none !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%236b7280'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.5rem center !important;
            background-size: 1.25rem !important;
            outline: none !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
        }
    </style>
</head>
<body class="bg-[#FBF8FD] ">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        @include('livewire.admin.aside')


    </div>




@livewireScripts

    <!-- Toast listener (Alpine is bundled inside Livewire 3 — do NOT load it separately) -->

    <div x-data="toastHandler()" x-cloak x-show="show" x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0" style="position:fixed;right:1rem;bottom:1rem;z-index:1100;">
        <div :class="type === 'error' ? 'bg-red-600' : (type === 'warning' ? 'bg-yellow-500' : 'bg-green-600')"
             class="text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-3">
            <svg x-show="type === 'success'" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round"
                 stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <svg x-show="type === 'error'" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round"
                 stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <div class="text-sm" x-text="message"></div>
            <button @click="show = false" class="ml-2 opacity-90 hover:opacity-100">
                <i class="ri-close-line"></i>
            </button>
        </div>
    </div>

    <script>
        function toastHandler() {
            return {
                show: false,
                message: '',
                type: 'success',
                timeout: null,
                init() {
                    @if(session('toast'))
                        this.message = @json(session('toast'));
                        this.type = 'success';
                        this.show = true;
                        this.autoHide();
                    @endif

                    window.addEventListener('notify', (e) => {
                        const d = e.detail || {};
                        this.message = d.message || d.msg || 'Action réussie.';
                        this.type = d.type || 'success';
                        this.show = true;
                        this.autoHide();
                    });
                },
                autoHide() {
                    clearTimeout(this.timeout);
                    this.timeout = setTimeout(() => this.show = false, 3500);
                }
            }
        }
    </script>

    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('livewire:init', () => {
            let handlingSessionExpired = false;
            const keepAliveUrl = `{{ route('admin.keep-alive') }}`;

            const pingSession = () => {
                fetch(keepAliveUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    cache: 'no-store',
                }).catch(() => {});
            };

            pingSession();
            setInterval(pingSession, 240000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    pingSession();
                }
            });

            Livewire.on('alert', (data) => {
                Swal.fire({
                    title: data.title || 'Success',
                    text: data.message,
                    icon: data.type || 'success',
                    confirmButtonColor: '#648454',
                });
            });

            @if(session('alert'))
                Swal.fire({
                    title: @json(session('alert.title') ?? 'Succès'),
                    text: @json(session('alert.message') ?? ''),
                    icon: @json(session('alert.type') ?? 'success'),
                    confirmButtonColor: '#648454',
                });
            @endif

            Livewire.hook('request', ({ fail }) => {
                fail(({ status, preventDefault }) => {
                    if (status === 419) { // CSRF token mismatch / session expired
                        preventDefault();

                        // Prevent multiple stacked popups from polling/concurrent requests
                        if (handlingSessionExpired) {
                            return;
                        }
                        handlingSessionExpired = true;

                        const redirectTo = `{{ route('admin.login') }}?expired=1&_t=${Date.now()}`;

                        Swal.fire({
                            title: 'Session Expirée',
                            text: 'Votre session a expiré. Vous allez être redirigé vers la connexion.',
                            icon: 'warning',
                            confirmButtonColor: '#648454',
                            confirmButtonText: 'Se reconnecter',
                            allowOutsideClick: false,
                            timer: 5000,
                            timerProgressBar: true,
                        }).then(() => {
                            window.location.replace(redirectTo);
                        });

                        // Fallback in case the modal is blocked/closed unexpectedly
                        setTimeout(() => {
                            window.location.replace(redirectTo);
                        }, 5500);
                    }
                });
            });
        });
    </script>
    <script>
        // Diagnostic: log Livewire elements missing server snapshot
        document.addEventListener('DOMContentLoaded', () => {
            try {
                const els = Array.from(document.querySelectorAll('[wire\\:id]'));
                const missing = els.filter(e => !e.hasAttribute('wire:snapshot'));
                if (missing.length > 0) {
                    console.warn(`Livewire diagnostic: ${missing.length} element(s) with wire:id but missing wire:snapshot:`);
                    missing.forEach((el, idx) => {
                        console.warn(idx + 1 + ':', el.tagName, el.getAttribute('wire:id'), el);
                    });
                } else {
                    console.log('Livewire diagnostic: all wired elements have snapshots.');
                }
            } catch (err) {
                console.error('Livewire diagnostic error:', err);
            }
        });
        // Watch for DOM mutations that add Livewire elements without snapshots
        (function() {
            try {
                const observer = new MutationObserver(mutations => {
                    for (const m of mutations) {
                        for (const node of Array.from(m.addedNodes || [])) {
                            if (!(node instanceof Element)) continue;
                            // check the node and its descendants
                            const candidates = node.matches('[wire\\:id]') ? [node] : Array.from(node.querySelectorAll('[wire\\:id]'));
                            candidates.forEach(el => {
                                if (!el.hasAttribute('wire:snapshot')) {
                                    const parent = el.parentElement ? `${el.parentElement.tagName}${el.parentElement.id ? '#'+el.parentElement.id : ''}.${el.parentElement.className}` : 'no-parent';
                                    const snippet = (el.outerHTML || '').slice(0, 300).replace(/\s+/g, ' ');
                                    console.warn('Livewire diagnostic (mutation): element added with wire:id but missing wire:snapshot:', el.tagName, el.getAttribute('wire:id'), 'parent=', parent, 'snippet=', snippet);
                                }
                            });
                        }
                    }
                });

                observer.observe(document.documentElement || document.body, { childList: true, subtree: true });
                // expose for debugging
                window.__livewireSnapshotObserver = observer;
            } catch (e) {
                console.error('Livewire snapshot observer error', e);
            }
        })();
    </script>
</body>
</html>
