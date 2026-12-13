@extends('layouts.app')

@section('content')
@php
    $isAdmin = (int) session('user_role') === 1;
@endphp
<style>
    .bn-page { --bn-primary:#d65c43; --bn-text:#293548; --bn-muted:#64748b; --bn-border:#e2e7ef; width:100%; min-width:0; color:var(--bn-text); font-size:var(--ff-font-text,12px); }
    .bn-page *, .bn-page *::before, .bn-page *::after { box-sizing:border-box; }
    .bn-page .bn-panel { background:#fff; border:1px solid var(--bn-border); border-radius:12px; overflow:hidden; min-width:0; box-shadow:0 4px 18px rgba(30,41,59,.04); }
    .bn-page .bn-content { padding:16px; display:grid; gap:14px; min-width:0; }
    .bn-page .bn-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:12px 16px; border-bottom:1px solid var(--bn-border); }
    .bn-page .bn-heading h1 { margin:0; font-size:var(--ff-font-title,16px); font-weight:700; line-height:1.4; color:var(--bn-text); }
    .bn-page .bn-count { display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border-radius:7px; background:#fff1e9; color:var(--bn-primary); font-size:var(--ff-font-small,11px); font-weight:600; }
    .bn-page .bn-layout { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; align-items:start; }
    .bn-page .bn-layout.has-create { grid-template-columns:minmax(0,1.7fr) minmax(250px,1fr); }
    .bn-page .bn-section-title { margin:0; font-size:var(--ff-font-heading,14px); font-weight:700; color:var(--bn-text); }
    .bn-page .bn-section-title i { color:var(--bn-primary); margin-right:6px; }
    .bn-page .bn-section-body { padding:12px; }
    .bn-page .bn-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr)); gap:12px; }
    .bn-page .bn-card { border:1px solid var(--bn-border); border-radius:9px; overflow:hidden; min-width:0; background:#fff; }
    .bn-page .bn-image { display:block; width:100%; aspect-ratio: 3 / 1; object-fit:contain; background:#f8fafc; }
    .bn-page .bn-card-footer { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 12px; border-top:1px solid var(--bn-border); }
    .bn-page .bn-card-name { font-size:var(--ff-font-table,12px); font-weight:700; }
    .bn-page .bn-state { display:block; color:#15803d; font-size:var(--ff-font-small,11px); margin-top:3px; }
    .bn-page .bn-card-footer form { margin:0; padding:0; width:auto; }
    .bn-page .bn-delete { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border:1px solid #fecaca; border-radius:7px; background:#fef2f2; color:#dc2626; cursor:pointer; font-size:12px; }
    .bn-page .bn-delete:hover { background:#dc2626; color:#fff; }
    .bn-page .bn-form { display:grid; gap:12px; margin:0; }
    .bn-page .bn-upload { display:flex; flex-direction:column; align-items:center; gap:7px; padding:20px 12px; border:1px dashed #efb59e; border-radius:9px; background:#fffaf7; text-align:center; cursor:pointer; }
    .bn-page .bn-upload:hover { background:#fff1e9; }
    .bn-page .bn-upload:focus-within { outline:2px solid var(--bn-primary); outline-offset:2px; }
    .bn-page .bn-upload > i { font-size:24px; color:var(--bn-primary); }
    .bn-page .bn-upload strong { font-size:var(--ff-font-control,12px); color:var(--bn-primary); }
    .bn-page .bn-file { width:100%; min-width:0; font-size:var(--ff-font-small,11px); color:var(--bn-muted); }
    .bn-page .bn-file::file-selector-button { border:1px solid var(--bn-border); background:#fff; color:var(--bn-text); border-radius:5px; padding:6px 8px; cursor:pointer; font:inherit; }
    .bn-page .bn-help { font-size:var(--ff-font-small,11px); color:var(--bn-muted); line-height:1.5; }
    .bn-page .bn-divider { display:flex; align-items:center; gap:10px; color:var(--bn-muted); font-size:var(--ff-font-small,11px); }
    .bn-page .bn-divider::before,.bn-page .bn-divider::after { content:''; height:1px; background:var(--bn-border); flex:1; }
    .bn-page .bn-label { display:grid; gap:5px; font-weight:600; font-size:var(--ff-font-text,12px); }
    .bn-page .bn-url { width:100%; min-width:0; height:36px; padding:8px 10px; border:1px solid #dce1e9; border-radius:7px; font:inherit; font-weight:400; color:var(--bn-text); background:#fff; }
    .bn-page .bn-url:focus { outline:2px solid #efb59e; outline-offset:1px; }
    .bn-page .bn-preview { padding:8px; border:1px solid var(--bn-border); border-radius:8px; background:#f8fafc; }
    .bn-page .bn-preview img { width:100%; max-height:180px; object-fit:contain; display:block; margin-top:6px; border-radius:5px; }
    .bn-page [hidden] { display:none !important; }
    .bn-page .bn-submit { display:flex; align-items:center; justify-content:center; gap:6px; width:100%; min-height:36px; padding:8px 12px; background:var(--bn-primary); border:0; border-radius:7px; color:#fff; font:inherit; font-size:var(--ff-font-control,12px); font-weight:600; cursor:pointer; }
    .bn-page .bn-submit:hover { background:#bd4933; }
    .bn-page .bn-empty { grid-column:1/-1; padding:30px 12px; text-align:center; color:var(--bn-muted); }
    .bn-page .bn-empty i { display:block; font-size:26px; color:var(--bn-primary); margin-bottom:10px; }
    .bn-page .bn-error { color:#b91c1c; font-size:var(--ff-font-small,11px); }
    .bn-page .admin-alert { margin:0; }
    .bn-page .bn-content { container-type:inline-size; }
    @container (max-width:720px) { .bn-page .bn-layout.has-create { grid-template-columns:minmax(0,1fr); } }
    @media(max-width:767px) { .bn-page .bn-content { padding:10px; gap:10px; } .bn-page .bn-layout.has-create { grid-template-columns:minmax(0,1fr); } .bn-page .bn-heading { padding:12px; } .bn-page .bn-delete,.bn-page .bn-submit { min-height:44px; } .bn-page .bn-delete { width:44px; } }
    .bn-page .bn-image-wrap { position:relative; width:100%; aspect-ratio:3/1; background:#f8fafc; }
    .bn-page .bn-image-wrap .bn-image { height:100%; }
    .bn-page .bn-image-fallback { height:100%; display:flex; align-items:center; justify-content:center; flex-direction:column; gap:6px; color:#64748b; text-align:center; padding:8px; }
    .bn-page .bn-image-fallback i { font-size:22px; }
</style>

<div class="admin-page bn-page">
    <section class="admin-panel bn-panel">
        @include('admin.partials.food-management-tabs', ['activeTab' => 'banners'])
        <div class="bn-content">
            @if(session('success'))
                <div class="admin-alert" role="status">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="admin-alert admin-alert-error" role="alert">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="admin-alert admin-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="bn-panel bn-heading">
                <h1>QUẢN LÝ BANNER</h1>
                <span class="bn-count"><i class="fa-regular fa-image" aria-hidden="true"></i> {{ $banners->count() }} banner</span>
            </div>
            <div class="bn-layout {{ $isAdmin ? 'has-create' : '' }}">
                <section class="bn-panel">
                    <div class="bn-heading">
                        <h2 class="bn-section-title"><i class="fa-solid fa-images" aria-hidden="true"></i> Banner đang hiển thị</h2>
                    </div>
                    <div class="bn-section-body bn-grid">
                        @forelse($banners as $banner)
                            @php
                                $imageUrl = \Illuminate\Support\Str::startsWith($banner->image, ['http://', 'https://'])
                                    ? $banner->image
                                    : url('storage/' . ltrim(preg_replace('~^(?:public/)?storage/|^public/~', '', $banner->image), '/'));
                            @endphp
                            <article class="bn-card" data-banner-source="{{ $banner->image }}">
                                <div class="bn-image-wrap">
                                    <img class="bn-image" src="{{ $imageUrl }}" alt="Banner {{ $banner->id_banner }}" loading="lazy">
                                    <div class="bn-image-fallback" hidden><i class="fa-regular fa-image" aria-hidden="true"></i><span>Không tải được ảnh banner</span></div>
                                </div>
                                <div class="bn-card-footer">
                                    <div>
                                        <div class="bn-card-name">Banner #{{ $banner->id_banner }}</div>
                                        <span class="bn-state">● Đang hiển thị</span>
                                    </div>
                                    @if($isAdmin)
                                        <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa banner này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bn-delete" aria-label="Xóa banner {{ $banner->id_banner }}" title="Xóa banner"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="bn-empty"><i class="fa-regular fa-image" aria-hidden="true"></i>Chưa có banner nào đang hiển thị.</div>
                        @endforelse
                    </div>
                </section>
                @if($isAdmin)
                    <section class="bn-panel">
                        <div class="bn-heading">
                            <h2 class="bn-section-title"><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm banner mới</h2>
                        </div>
                        <div class="bn-section-body">
                            <form id="bnCreateForm" class="bn-form" action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <label class="bn-upload">
                                    <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                                    <strong>Tải ảnh từ máy</strong>
                                    <small class="bn-help">JPG, PNG hoặc WebP; tối đa 5 MB.</small>
                                    <input id="bnFile" class="bn-file" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                </label>
                                @error('image_file')<small class="bn-error">{{ $message }}</small>@enderror
                                <div class="bn-divider">Hoặc</div>
                                <label class="bn-label" for="bnUrl">Đường dẫn ảnh
                                    <input id="bnUrl" class="bn-url" type="url" name="image_url" value="{{ old('image_url') }}" placeholder="https://..." maxlength="2048">
                                </label>
                                @error('image_url')<small class="bn-error">{{ $message }}</small>@enderror
                                <div id="bnPreview" class="bn-preview" hidden>
                                    <span class="bn-help">Xem trước banner</span>
                                    <img id="bnPreviewImage" alt="Ảnh banner xem trước">
                                </div>
                                <small id="bnPreviewError" class="bn-error" role="status" hidden></small>
                                <button type="submit" class="bn-submit">Thêm banner</button>
                            </form>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </section>
</div>
<script>
(function () {
    document.querySelectorAll('.bn-page .bn-image-wrap img').forEach(function (image) {
        function failed() {
            image.hidden = true;
            image.nextElementSibling.hidden = false;
        }
        image.addEventListener('error', failed);
        if (image.complete && !image.naturalWidth) failed();
    });
    const form = document.getElementById('bnCreateForm');
    if (!form) return;
    const file = document.getElementById('bnFile');
    const url = document.getElementById('bnUrl');
    const preview = document.getElementById('bnPreview');
    const img = document.getElementById('bnPreviewImage');
    const error = document.getElementById('bnPreviewError');
    let objectUrl = null;
    let timer;
    function clearPreview() {
        img.removeAttribute('src');
        preview.hidden = true;
        error.hidden = true;
        if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
    }
    function showError(message) { error.textContent = message; error.hidden = false; }
    function refreshPreview() {
        clearPreview();
        const selected = file.files[0];
        if (selected) {
            if (selected.size > 5 * 1024 * 1024) { showError('Ảnh vượt quá 5 MB.'); return; }
            if (!/\.(jpe?g|png|webp)$/i.test(selected.name)) { showError('Vui lòng chọn ảnh JPG, PNG hoặc WebP.'); return; }
            objectUrl = URL.createObjectURL(selected);
            img.src = objectUrl;
        } else if (url.value.trim()) {
            try {
                const parsed = new URL(url.value.trim());
                if (!['https:', 'http:'].includes(parsed.protocol)) throw new Error();
                img.src = parsed.href;
            } catch (_) { showError('Đường dẫn ảnh chưa hợp lệ.'); }
        }
    }
    img.addEventListener('load', function () { preview.hidden = false; error.hidden = true; });
    img.addEventListener('error', function () { if (!img.getAttribute('src')) return; preview.hidden = true; showError('Không thể xem trước ảnh. Vui lòng kiểm tra lại ảnh hoặc URL.'); });
    file.addEventListener('change', function () { clearTimeout(timer); if (file.files.length) url.value = ''; refreshPreview(); });
    url.addEventListener('input', function () { if (url.value.trim()) file.value = ''; clearTimeout(timer); timer = setTimeout(refreshPreview, 350); });
    form.addEventListener('submit', function (event) {
        if (!file.files.length && !url.value.trim()) { event.preventDefault(); showError('Vui lòng chọn ảnh hoặc nhập đường dẫn ảnh.'); file.focus(); }
        else if (file.files.length && file.files[0].size > 5 * 1024 * 1024) { event.preventDefault(); showError('Ảnh vượt quá 5 MB.'); file.focus(); }
    });
    if (url.value.trim()) refreshPreview();
})();
</script>
@endsection
