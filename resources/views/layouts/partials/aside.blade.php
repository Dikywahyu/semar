<aside class="left-sidebar with-vertical">
    <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
            <a href="{{ url('/dashboard') }}" class="text-nowrap logo-img">
                <img src="../../assets/UNITRI.png" class="dark-logo" height="50px" alt="Logo-Dark" />
                <img src="../../assets/UNITRI.png" class="light-logo" height="50px" alt="Logo-light" />
            </a>
            <a href="javascript:void(0)" class="sidebartoggler ms-auto text-decoration-none fs-5 d-block d-xl-none">
                <i class="ti ti-x"></i>
            </a>
        </div>

        {{-- Menggunakan collect() agar aman untuk Array maupun Collection --}}
        @php
        $menuCollection = collect($menus ?? []);
        @endphp

        @if($menuCollection->isNotEmpty())
        <div class="px-3 pt-2 pb-1">
            <div class="input-group input-group-sm rounded-3 border bg-light-subtle overflow-hidden">
                <span class="input-group-text bg-transparent border-0 text-muted pe-1">
                    <i class="ti ti-search fs-4"></i>
                </span>
                <input type="text" id="sidebarMenuSearch" class="form-control border-0 bg-transparent shadow-none ps-1"
                       placeholder="Cari menu..." autocomplete="off">
                <button type="button" id="sidebarMenuClear" class="btn btn-sm border-0 bg-transparent text-muted d-none" title="Bersihkan">
                    <i class="ti ti-x fs-4"></i>
                </button>
            </div>
        </div>
        <nav class="sidebar-nav scroll-sidebar" data-simplebar>
            <ul id="sidebarnav">
                @foreach($menuCollection->groupBy('category') as $category => $items)
                @php $catIndex = $loop->index; @endphp
                <li class="nav-small-cap" data-cat-group="{{ $catIndex }}">
                    <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                    <span class="hide-menu text-uppercase fw-bold fs-2">{{ $category ?: 'General' }}</span>
                </li>

                @foreach($items as $menu)
                @php
                // Memastikan akses attribute aman baik format Array ['key'] atau Object ->key
                $menu = (array) $menu;
                @endphp
                <li class="sidebar-item {{ ($menu['active'] ?? false) ? 'selected' : '' }}"
                    data-cat-group="{{ $catIndex }}"
                    data-search-text="{{ strtolower(($menu['title'] ?? '') . ' ' . ($category ?? '')) }}">
                    <a class="sidebar-link {{ $menu['class'] ?? '' }} {{ ($menu['active'] ?? false) ? 'active' : '' }}"
                        href="{{ $menu['url'] ?? '#' }}"
                        aria-expanded="false">
                        <span>
                            @if(str_contains($menu['icon'] ?? '', ':'))
                            <iconify-icon icon="{{ $menu['icon'] }}" class="fs-6"></iconify-icon>
                            @else
                            <i class="{{ $menu['icon'] ?? 'ti ti-circle' }}"></i>
                            @endif
                        </span>
                        <span class="hide-menu">{{ $menu['title'] ?? 'Untitled' }}</span>
                    </a>
                </li>
                @endforeach
                @endforeach
                <li id="sidebarMenuEmpty" class="px-3 py-3 text-center text-muted small d-none">
                    <i class="ti ti-search-off d-block fs-5 mb-1"></i>
                    Menu tidak ditemukan
                </li>
            </ul>
        </nav>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('sidebarMenuSearch');
            const clearBtn = document.getElementById('sidebarMenuClear');
            const emptyEl = document.getElementById('sidebarMenuEmpty');
            if (!input) return;

            const items = Array.from(document.querySelectorAll('#sidebarnav .sidebar-item[data-search-text]'));
            const caps = Array.from(document.querySelectorAll('#sidebarnav .nav-small-cap[data-cat-group]'));

            function filterSidebar() {
                const q = (input.value || '').trim().toLowerCase();
                if (clearBtn) clearBtn.classList.toggle('d-none', q === '');

                const visiblePerCat = {};
                let totalVisible = 0;

                items.forEach(item => {
                    const text = item.getAttribute('data-search-text') || '';
                    const match = q === '' || text.includes(q);
                    item.classList.toggle('d-none', !match);
                    if (match) {
                        const grp = item.getAttribute('data-cat-group');
                        visiblePerCat[grp] = (visiblePerCat[grp] || 0) + 1;
                        totalVisible++;
                    }
                });

                caps.forEach(cap => {
                    const grp = cap.getAttribute('data-cat-group');
                    cap.classList.toggle('d-none', !visiblePerCat[grp]);
                });

                if (emptyEl) emptyEl.classList.toggle('d-none', totalVisible > 0);
            }

            input.addEventListener('input', filterSidebar);
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    input.value = '';
                    filterSidebar();
                }
            });
            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    filterSidebar();
                    input.focus();
                });
            }

            function scrollToActiveMenu() {
                const activeLink = document.querySelector('#sidebarnav a.sidebar-link.active, #sidebarnav .sidebar-item.selected > a');
                if (!activeLink) return;
                const navEl = activeLink.closest('.scroll-sidebar');
                if (!navEl) return;
                const scrollWrapper = navEl.querySelector('.simplebar-content-wrapper') || navEl;
                const navRect = scrollWrapper.getBoundingClientRect();
                const linkRect = activeLink.getBoundingClientRect();
                const offset = linkRect.top - navRect.top - (navRect.height / 2) + (linkRect.height / 2);
                if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
                    scrollWrapper.scrollTo({ top: Math.max(0, scrollWrapper.scrollTop + offset), behavior: 'auto' });
                }
            }
            setTimeout(scrollToActiveMenu, 120);
            window.addEventListener('load', () => setTimeout(scrollToActiveMenu, 120));
        });
        </script>
        @else
        <div class="p-3 text-center text-muted fs-2">
            Tidak ada menu yang tersedia.
        </div>
        @endif


        <div class="fixed-profile p-3 mx-4 mb-2 bg-secondary-subtle rounded mt-3">
            <div class="hstack gap-3">
                <div class="john-img">
                    @if(Auth::user()?->avatar)
                    <img src="{{ Auth::user()->avatar }}" class="rounded-circle" width="40" height="40" alt="user-img" />
                    @else
                    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'User') }}&background=0085db&color=fff" class="rounded-circle" width="40" height="40" alt="user-img" />
                    @endif
                </div>
                <div class="john-title">
                    <h6 class="mb-0 fs-3 fw-semibold">{{ Auth::user()->name ?? 'User' }}</h6>
                    <span class="fs-2 text-muted">{{ Auth::user()?->getRoleNames()?->first() ?? 'User' }}</span>
                </div>
                <button class="border-0 bg-transparent text-primary ms-auto"
                    type="button"
                    aria-label="logout"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Logout"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="ti ti-power fs-6"></i>
                </button>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</aside>