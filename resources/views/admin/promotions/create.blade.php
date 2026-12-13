@extends('layouts.app')

@section('content')
<div class="admin-page promotion-editor">
    <section class="pe-panel admin-panel admin-form-panel promotion-form-panel">
        <div class="pe-heading">
            <span class="pe-icon"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i></span>
            <div><h1>THÊM MÃ KHUYẾN MÃI</h1><p>Nhập thông tin để tạo mã khuyến mãi mới.</p></div>
        </div>
        @include('admin.promotions._form')
    </section>
</div>
<style>
    .promotion-editor { --pe-primary:#d65c43; --pe-border:#e2e8f0; --pe-text:#293548; width:100%; min-width:0; container-type:inline-size; container-name:promotion-editor; font-size:12px; line-height:1.5; }
    .promotion-editor * { box-sizing:border-box; }
    .promotion-editor .pe-panel { width:100%; max-width:100% !important; min-width:0; margin:0 auto; padding:clamp(14px,2vw,24px); background:#fff; border:1px solid var(--pe-border); border-radius:12px; }
    .promotion-editor .pe-heading { display:flex; align-items:center; gap:10px; padding-bottom:12px; border-bottom:1px solid #eef0f4; margin-bottom:14px; }
    .promotion-editor .pe-icon { width:36px; height:36px; flex-shrink:0; display:grid; place-items:center; background:#fff0e8; color:var(--pe-primary); border-radius:9px; font-size:16px; }
    .promotion-editor .pe-heading h1 { margin:0; color:var(--pe-primary); font-size:var(--ff-font-title,16px); text-align:left; font-weight:700; }
    .promotion-editor .pe-heading p { margin:4px 0 0; color:#64748b; font-size:12px; }
    .promotion-editor .pe-panel .admin-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; gap:10px 18px; }
    .promotion-editor .pe-panel .admin-form-grid > label { display:flex; flex-direction:column; gap:4px; min-width:0; margin:0; color:var(--pe-text); font-size:var(--ff-font-text,12px); font-weight:600; }
    .promotion-editor .pe-panel :is(.admin-input,.form-control,.form-select) { display:block; width:100%; min-width:0; margin:0; padding:7px 10px; border:1px solid var(--pe-border); border-radius:7px; background:#fff; color:var(--pe-text); font:inherit; font-weight:400; font-size:var(--ff-font-control,12px); box-shadow:none; }
    .promotion-editor .pe-panel input:is(.admin-input,.form-control):not([type=file]):not([type=checkbox]):not([type=radio]):not([type=hidden]), .promotion-editor .pe-panel select:is(.admin-input,.form-select,.form-control) { height:36px !important; min-height:36px !important; }
    .promotion-editor .pe-panel :is(.admin-input,.form-control,.form-select):focus { outline:none; border-color:var(--pe-primary); box-shadow:0 0 0 3px rgba(214,92,67,.09); }
    .promotion-editor .pe-panel textarea:is(.admin-input,.form-control) { height:auto; min-height:90px; resize:vertical; }
    .promotion-editor .pe-panel small { font-size:11px; font-weight:400; }
    .promotion-editor .pe-panel .admin-form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:14px; padding-top:12px; border-top:1px solid #eef0f4; }
    .promotion-editor .pe-panel .admin-button { display:inline-flex; align-items:center; justify-content:center; min-height:34px; padding:7px 14px; margin:0; border-radius:7px; font-size:var(--ff-font-control,12px); text-decoration:none; }
    @container promotion-editor (max-width:580px) {
        .promotion-editor .pe-panel { padding:12px; }
        .promotion-editor .pe-panel .admin-form-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .promotion-editor .pe-panel .admin-form-grid > * { grid-column:1 / -1; }
        .promotion-editor .pe-heading h1 { font-size:15px; }
        .promotion-editor .pe-heading p { font-size:11px; }
        .promotion-editor .pe-panel :is(.admin-input,.form-control,.form-select) { font-size:16px !important; }
        .promotion-editor .pe-panel input:is(.admin-input,.form-control):not([type=file]):not([type=checkbox]):not([type=radio]):not([type=hidden]), .promotion-editor .pe-panel select:is(.admin-input,.form-select,.form-control) { height:44px !important; min-height:44px !important; }
        .promotion-editor .pe-panel .admin-form-actions { gap:8px; flex-wrap:nowrap; }
        .promotion-editor .pe-panel .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; white-space:normal; text-align:center; }
    }
    @media(max-width:600px) {
        .promotion-editor .pe-panel { padding:12px; }
        .promotion-editor .pe-panel .admin-form-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .promotion-editor .pe-panel .admin-form-grid > * { grid-column:1 / -1; }
        .promotion-editor .pe-panel :is(.admin-input,.form-control,.form-select) { font-size:16px !important; }
        .promotion-editor .pe-panel input:is(.admin-input,.form-control):not([type=file]):not([type=checkbox]):not([type=radio]):not([type=hidden]), .promotion-editor .pe-panel select:is(.admin-input,.form-select,.form-control) { height:44px !important; min-height:44px !important; }
        .promotion-editor .pe-panel .admin-form-actions { gap:8px; flex-wrap:nowrap; }
        .promotion-editor .pe-panel .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; white-space:normal; text-align:center; }
    }
</style>
@endsection
