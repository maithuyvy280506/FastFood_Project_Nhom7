@extends('layouts.app')

@section('content')
<div class="admin-page">
    <section class="admin-panel admin-banner-management">
        @include('admin.partials.food-management-tabs', ['activeTab' => 'banners'])

        <div class="admin-banner-content">
            @if(session('success'))
                <div class="admin-alert">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="admin-alert admin-alert-error">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
            @endif

            <!-- TIÊU ĐỀ -->
            <div class="admin-banner-heading">
                <h1>DANH SÁCH BANNER ĐANG HIỂN THỊ</h1>
                <span>{{ $banners->count() }} banner</span>
            </div>

            <!-- DANH SÁCH BANNER -->
            <div class="admin-banner-grid">
                @forelse($banners as $banner)
                    @php
                        $imageUrl = \Illuminate\Support\Str::startsWith($banner->image, ['http://', 'https://'])
                            ? $banner->image
                            : \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image);
                    @endphp
                    <article class="admin-banner-card" data-banner-source="{{ $banner->image }}">
                        <img class="admin-banner-preview"
                             src="{{ $imageUrl }}"
                             alt="Banner {{ $banner->id_banner }}">

                        <div class="admin-banner-actions">
                            <!-- XÓA BANNER -->
                            <form action="{{ route('admin.banners.destroy', $banner) }}"
                                  method="POST"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa banner này?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="admin-banner-delete"
                                        aria-label="Xóa banner {{ $banner->id_banner }}"
                                        title="Xóa banner">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="admin-banner-empty">
                        Chưa có banner nào đang hiển thị.
                    </p>
                @endforelse
            </div>

            <!-- THÊM BANNER MỚI -->
            <section class="admin-banner-create">
                <h2>THÊM BANNER MỚI</h2>

                <form action="{{ route('admin.banners.store') }}"
                      method="POST"
                      enctype="multipart/form-data">
                    @csrf

                    <label>
                        Tải file ảnh từ máy:
                        <input class="admin-input"
                               type="file"
                               name="image_file"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <small>JPG, PNG hoặc WebP; tối đa 5 MB.</small>
                        @error('image_file')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <label>
                        Hoặc nhập Link URL ảnh:
                        <input class="admin-input"
                               type="url"
                               name="image_url"
                               value="{{ old('image_url') }}"
                               placeholder="https://..."
                               maxlength="2048">
                        @error('image_url')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <button type="submit" class="admin-button">
                        <i class="fa-solid fa-plus"></i> Thêm Banner
                    </button>
                </form>
            </section>
        </div>
    </section>
</div>
@endsection