<header id="header" class="header fixed-top">

    <div class="d-flex align-items-center justify-content-between w-100">
        <a href="{{ route('admin.dashboard') }}" class="logo d-flex align-items-center">
            <img src="{{ asset('assets/admin/img/brand/logo.png') }}" alt="" width="100">
        </a>

        <div class="page-actions">
            <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print / Save as PDF</button>
            <button type="button" class="btn btn-outline-primary toggle-sidebar-btn" aria-controls="sidebar" aria-expanded="true"><i class="bi bi-gear me-1"></i> Customize</button>
        </div>
    </div>

</header>
