@extends('layouts.app')

@section('content')
<div class="admin-page product-editor">
    <section class="pe-panel product-form-panel">
        <div class="pe-heading">
            <span class="pe-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
            <div><h1>CẬP NHẬT MÓN ĂN</h1><p>Chỉnh sửa thông tin món ăn hiện tại.</p></div>
        </div>
        @include('admin.products._form')
    </section>
</div>
<style>
    .product-editor { --pe-primary:#d65c43; --pe-border:#e2e8f0; --pe-text:#293548; width:100%; min-width:0; container-type:inline-size; container-name:product-editor; }
    .product-editor * { box-sizing:border-box; }
    .product-editor .pe-panel { width:100%; max-width:none; margin:0 auto; padding:clamp(14px,2vw,24px); background:#fff; border:1px solid var(--pe-border); border-radius:12px; }
    .product-editor .pe-heading { display:flex; align-items:center; gap:10px; padding-bottom:12px; border-bottom:1px solid #eef0f4; margin-bottom:14px; }
    .product-editor .pe-icon { width:36px; height:36px; flex-shrink:0; display:grid; place-items:center; background:#fff0e8; color:var(--pe-primary); border-radius:9px; font-size:16px; }
    .product-editor .pe-heading h1 { margin:0; color:var(--pe-primary); font-size:var(--ff-font-title,16px); text-align:left; font-weight:700; }
    .product-editor .pe-heading p { margin:4px 0 0; color:#64748b; font-size:12px; }
    .product-editor .pe-panel .admin-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; gap:10px 18px; }
    .product-editor .pe-panel .admin-form-grid > label { display:flex; flex-direction:column; gap:4px; min-width:0; margin:0; color:var(--pe-text); font-size:var(--ff-font-text,12px); font-weight:600; }
    .product-editor .pe-panel .admin-input { display:block; width:100%; min-width:0; margin:0; padding:7px 10px; border:1px solid var(--pe-border); border-radius:7px; background:#fff; color:var(--pe-text); font:inherit; font-weight:400; font-size:var(--ff-font-control,12px); box-shadow:none; }
    .product-editor .pe-panel input.admin-input:not([type=file]), .product-editor .pe-panel select.admin-input { height:36px !important; min-height:36px !important; }
    .product-editor .pe-panel .admin-input:focus { outline:none; border-color:var(--pe-primary); box-shadow:0 0 0 3px rgba(214,92,67,.09); }
    .product-editor .pe-panel textarea.admin-input { height:auto; min-height:90px; resize:vertical; }
    .product-editor .pe-panel input[type=file] { height:auto; min-height:36px; max-width:100%; }
    .product-editor .pe-panel .product-image-preview { display:block; width:auto; max-width:100%; height:auto; max-height:110px; object-fit:contain; border-radius:7px; }
    .product-editor .pe-panel small { font-size:11px; font-weight:400; }
    .product-editor .pe-panel .admin-form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:14px; padding-top:12px; border-top:1px solid #eef0f4; }
    .product-editor .pe-panel .admin-button { display:inline-flex; align-items:center; justify-content:center; min-height:34px; padding:7px 14px; margin:0; border-radius:7px; font-size:var(--ff-font-control,12px); text-decoration:none; }
    @container product-editor (max-width:580px) {
        .product-editor .pe-panel { padding:12px; }
        .product-editor .pe-panel .admin-form-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .product-editor .pe-panel .admin-form-grid > * { grid-column:1 / -1; }
        .product-editor .pe-heading h1 { font-size:15px; }
        .product-editor .pe-heading p { font-size:11px; }
        .product-editor .pe-panel .admin-input { font-size:16px !important; }
        .product-editor .pe-panel input.admin-input:not([type=file]), .product-editor .pe-panel select.admin-input { height:44px !important; min-height:44px !important; }
        .product-editor .pe-panel input[type=file] { min-height:44px; }
        .product-editor .pe-panel .admin-form-actions { gap:8px; flex-wrap:nowrap; }
        .product-editor .pe-panel .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; white-space:normal; text-align:center; }
    }
    @media(max-width:600px) {
        .product-editor .pe-panel { padding:12px; }
        .product-editor .pe-panel .admin-form-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .product-editor .pe-panel .admin-form-grid > * { grid-column:1 / -1; }
        .product-editor .pe-panel .admin-input { font-size:16px !important; }
        .product-editor .pe-panel input.admin-input:not([type=file]), .product-editor .pe-panel select.admin-input { height:44px !important; min-height:44px !important; }
        .product-editor .pe-panel .admin-form-actions { gap:8px; flex-wrap:nowrap; }
        .product-editor .pe-panel .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; white-space:normal; text-align:center; }
    }
</style>
@endsection
