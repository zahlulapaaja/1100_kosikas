<style>
:root{--kt-navbar-h:68px;--kt-sidebar-w:248px;
--kt-blue:#0A6FD1;--kt-blue-dark:#08579F;--kt-blue-soft:#E8F3FD;--kt-orange:#D9480F;--kt-green:#1E7F12;
/* nama lama dipertahankan agar view yang ada ikut berubah */
--kt-navy:#14263D;--kt-navy-2:#203752;--kt-gold:var(--kt-blue);--kt-gold-soft:var(--kt-blue-soft);
--kt-cream:#F5F7FA;--kt-surface:#fff;--kt-ink:#1C2939;--kt-muted:#5F6B7C;--kt-line:#E3E8EF;
--kt-success:var(--kt-green);--kt-danger:#C62F2F;
--font-display:'Poppins',sans-serif;--font-body:'Poppins',sans-serif;
--bs-primary:#0A6FD1;--bs-primary-rgb:10,111,209;--bs-success:#1E7F12;--bs-success-rgb:30,127,18;
--bs-link-color:#0A6FD1;--bs-link-color-rgb:10,111,209;--bs-border-color:#E3E8EF}
body{background:var(--kt-cream);color:var(--kt-ink);font-family:var(--font-body);font-size:.9rem}
h1,h2,h3,h4,h5,h6{font-family:var(--font-display);font-weight:600}
.btn{border-radius:.55rem;font-weight:500}
.btn-primary{--bs-btn-bg:#0A6FD1;--bs-btn-border-color:#0A6FD1;--bs-btn-hover-bg:#08579F;--bs-btn-hover-border-color:#08579F;--bs-btn-active-bg:#08579F;--bs-btn-disabled-bg:#0A6FD1;--bs-btn-disabled-border-color:#0A6FD1}
.btn-outline-primary{--bs-btn-color:#0A6FD1;--bs-btn-border-color:#0A6FD1;--bs-btn-hover-bg:#0A6FD1;--bs-btn-hover-border-color:#0A6FD1;--bs-btn-active-bg:#08579F}
.btn-success{--bs-btn-bg:#1E7F12;--bs-btn-border-color:#1E7F12;--bs-btn-hover-bg:#17640E;--bs-btn-hover-border-color:#17640E}
.card{border:1px solid var(--kt-line);border-radius:.85rem;box-shadow:none}
.card-header{background:#fff;border-color:var(--kt-line);font-weight:600}
.form-control,.form-select,.input-group-text{border-color:#CDD5DF;border-radius:.55rem;font-size:.9rem}
.form-control:focus,.form-select:focus,.form-check-input:focus{border-color:var(--kt-blue);box-shadow:0 0 0 .2rem rgba(10,111,209,.18)}
.form-check-input:checked{background-color:var(--kt-blue);border-color:var(--kt-blue)}
.form-label{font-weight:500}
.table{--bs-table-hover-bg:var(--kt-blue-soft);vertical-align:middle}
.table thead th{background:#F0F4F8;color:var(--kt-muted);font-weight:600;font-size:.8rem;border-color:var(--kt-line)}
.kt-navbar{position:fixed;inset:0 0 auto;height:var(--kt-navbar-h);background:#fff;border-bottom:1px solid var(--kt-line);z-index:1040}
.kt-logo{height:46px;width:auto}.kt-logo-lg{width:200px;max-width:100%;height:auto}
.kt-burger{font-size:1.3rem;line-height:1;border:1px solid var(--kt-line)}
.kt-nav-pill{padding:.4rem .85rem;border-radius:999px;color:var(--kt-muted);text-decoration:none}
.kt-nav-pill.active{background:var(--kt-blue-soft);color:var(--kt-blue-dark)}
.kt-user-btn{display:inline-flex;align-items:center;gap:.5rem;border:1px solid var(--kt-line)}
.kt-avatar{width:28px;height:28px;border-radius:50%;background:var(--kt-blue);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.8rem}
.kt-btn-login{background:var(--kt-blue);color:#fff}.kt-btn-login:hover{background:var(--kt-blue-dark);color:#fff}
.kt-shell{display:flex;padding-top:var(--kt-navbar-h);min-height:100vh}
.kt-main{flex:1;min-width:0}
.kt-sidebar{--bs-offcanvas-width:272px;background:#fff!important}
.kt-sidebar .offcanvas-title{color:var(--kt-ink)!important}
.kt-sidebar .btn-close{filter:none}
.kt-sidebar-nav{padding:1rem .75rem;overflow-y:auto}
.kt-nav-section{font-size:.75rem;font-weight:600;color:var(--kt-muted);padding:.9rem .75rem .35rem}
.kt-nav-link{display:flex;align-items:center;gap:.7rem;padding:.6rem .75rem;border-radius:.6rem;color:var(--kt-ink);text-decoration:none;margin-bottom:2px}
.kt-nav-link:hover{background:var(--kt-cream);color:var(--kt-ink)}
.kt-nav-link.active{background:var(--kt-blue-soft);color:var(--kt-blue-dark);font-weight:600}
.kt-nav-link.disabled{color:#8a94a3;cursor:default;pointer-events:none}
.kt-soon{margin-left:auto;font-size:.65rem;background:#FFF0E8;color:var(--kt-orange);border-radius:99px;padding:.1rem .45rem}
.kt-sidebar-footer{padding:.75rem;border-top:1px solid var(--kt-line)}
@media(min-width:992px){.kt-sidebar{position:fixed;top:var(--kt-navbar-h);bottom:0;width:var(--kt-sidebar-w);border-right:1px solid var(--kt-line)}
.kt-sidebar .offcanvas-body{height:100%}.kt-main-with-sidebar{margin-left:var(--kt-sidebar-w)}}
.kt-guest-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:5rem 1rem 2rem}
.kt-auth-card{width:100%;max-width:400px;background:#fff;border:1px solid var(--kt-line);border-top:4px solid var(--kt-blue);border-radius:1rem;padding:2rem}
.kt-auth-hint{background:var(--kt-blue-soft);border-radius:.6rem;padding:.75rem}
@media(max-width:575px){.kt-auth-card{padding:1.5rem}.form-control,.form-select{font-size:16px}}
</style>
