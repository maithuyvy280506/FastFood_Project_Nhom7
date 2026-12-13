@extends('layouts.app')

@section('content')
@php
    $title = 'Chi Tiết Món Ăn';
    $isActive = (int) ($food->is_active ?? 1);
    $statusBg = $isActive === 1 ? '#e8f8f5' : '#f8f9f9';
    $statusColor = $isActive === 1 ? '#2ecc71' : '#999';
    $statusText = $isActive === 1 ? 'Đang bán' : 'Tạm ngưng';
    $isPrivileged = in_array((int) session('user_role', 0), [1, 2], true);

    $currentPrice = $food->currentPrice();
    $variantsValue = $food->variants ?? null;
    $variants = is_string($variantsValue)
        ? json_decode($variantsValue, true)
        : $variantsValue;
    $variants = is_array($variants) ? $variants : [];
@endphp

<style>
    .food-detail {
        width: 100%; max-width: 1000px; min-width: 0;
        margin: 0 auto; padding: 15px 20px;
        box-sizing: border-box; container: food-detail / inline-size;
    }
    .food-detail *, .food-detail *::before, .food-detail *::after { box-sizing: border-box; }
    .food-detail .food-detail-card {
        display: grid; grid-template-columns: minmax(0, 42fr) minmax(0, 58fr);
        width: 100%; max-width: 100%; min-width: 0;
        background: #fff; border: 1px solid #ffe8d6; border-radius: 14px;
        overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,.05);
    }
    .food-detail .food-detail-media {
        position: relative; width: 100%; min-width: 0; min-height: 380px;
        overflow: hidden; background: #fff5f2;
    }
    .food-detail .food-detail-media img {
        display: block; position: absolute; inset: 0; width: 100%;
        max-width: 100%; height: 100%; object-fit: cover; margin: 0;
    }
    .food-detail .food-detail-content {
        width: 100%; min-width: 0; max-width: 100%; padding: 20px 25px;
        display: flex; flex-direction: column; justify-content: space-between;
        overflow-wrap: anywhere; gap: 8px;
    }
    .food-detail-content > div { min-width: 0; max-width: 100%; }
    .food-detail .food-detail-variants {
        display: flex; flex-direction: column; gap: 6px; min-width: 0;
        max-height: 120px; overflow-y: auto; padding-right: 4px;
    }
    .food-detail .food-detail-variant {
        display: grid; grid-template-columns: minmax(0, 1fr) auto;
        align-items: center; gap: 8px; width: 100%; min-width: 0; margin: 0;
        font-size: var(--ff-font-text, 14px); color: #555; cursor: pointer;
        background: #fafafa; padding: 6px 10px; border-radius: 6px; border: 1px solid #eee;
    }
    .food-detail-variant > span:first-child { min-width: 0; overflow-wrap: anywhere; }
    .food-detail-variant input { flex: 0 0 auto; margin: 0; }
    .food-detail #foodNote { display: block; min-width: 0; max-width: 100%; font: inherit; font-size: var(--ff-font-control, 14px); }
    .food-detail #foodQuantity { max-width: 100%; font: inherit; }
    .food-detail .food-detail-actions {
        border-top: 1px dashed #eee; padding-top: 12px;
        display: flex; flex-wrap: wrap; gap: 10px; min-width: 0;
    }
    .food-detail .food-detail-actions > * {
        display: inline-flex; align-items: center; justify-content: center;
        min-height: 44px; min-width: 0; max-width: 100%; margin: 0;
        white-space: normal; line-height: 1.4; text-align: center;
    }
    .food-detail-actions i { flex-shrink: 0; }
    @media (max-width: 760px) {
        .food-detail { padding: 8px; }
    }
    /* Dựa vào chiều rộng khung nội dung, kể cả khi layout có sidebar. */
    @container food-detail (max-width: 700px) {
        .food-detail .food-detail-card { grid-template-columns: minmax(0, 1fr); }
        .food-detail .food-detail-media { min-height: 0; height: auto; aspect-ratio: 4 / 3; max-height: 300px; }
        .food-detail .food-detail-content {
            --ff-font-title: 18px; --ff-font-metric: 20px; --ff-font-text: 13px;
            --ff-font-control: 13px; --ff-font-badge: 12px;
            padding: 14px; font-size: 13px;
        }
        .food-detail .food-detail-variants { max-height: none; padding-right: 0; overflow: visible; }
        .food-detail .food-detail-variant { min-height: 44px; padding: 8px; }
        .food-detail #foodQuantity { min-height: 44px; font-size: 16px; }
        .food-detail #foodNote { font-size: 16px; min-height: 70px; }
        .food-detail .food-detail-actions { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.65fr); gap: 8px; }
        .food-detail .food-detail-actions > * { width: 100%; padding: 10px 6px !important; }
        .food-detail .food-detail-actions > :only-child { grid-column: 1 / -1; }
    }
    @container food-detail (max-width: 300px) {
        .food-detail .food-detail-content { padding: 10px; }
        .food-detail .food-detail-actions { grid-template-columns: minmax(0, 1fr); }
    }
    /* Fallback cho trình duyệt chưa hỗ trợ container queries. */
    @supports not (container-type: inline-size) {
        @media (max-width: 760px) {
            .food-detail .food-detail-card { grid-template-columns: minmax(0, 1fr); }
            .food-detail .food-detail-media { min-height: 0; aspect-ratio: 4 / 3; max-height: 300px; }
            .food-detail .food-detail-content { padding: 14px; }
            .food-detail .food-detail-variants { max-height: none; overflow: visible; }
            .food-detail .food-detail-actions { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
        }
    }
</style>

<div class="food-detail">
    <div class="food-detail-card">
        <div class="food-detail-media">
            <img src="{{ $food->image }}" alt="{{ $food->name }}">
        </div>

        <div class="food-detail-content">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: var(--ff-font-badge); padding: 3px 8px; border-radius: 6px; font-weight: bold; background: {{ $statusBg }}; color: {{ $statusColor }};">
                        {{ $statusText }}
                    </span>
                </div>

                <h1 style="font-size: var(--ff-font-title); font-weight: bold; color: #333; margin-bottom: 8px;">{{ $food->name }}</h1>

                @if ($food->isFlashSaleActive())
                    <div style="font-size:var(--ff-font-text);color:#a4b0be;text-decoration:line-through;">
                        {{ number_format($food->price, 0, ',', '.') }}đ
                    </div>
                    <span class="badge-flashsale" style="position:static;display:inline-block;margin-bottom:6px;">Flash Sale</span>
                @endif
                <div style="font-size: var(--ff-font-metric); color: #e74c3c; font-weight: 900; margin-bottom: 12px;">
                    {{ number_format($currentPrice, 0, ',', '.') }}đ
                </div>

                <label for="foodQuantity" style="display:block;margin-bottom:12px;font-size:var(--ff-font-text);font-weight:bold;color:#444;">
                    Số lượng
                    <input id="foodQuantity" type="number" value="1" min="1" max="99" style="display:block;width:90px;margin-top:6px;padding:7px;border:1px solid #ddd;border-radius:6px;">
                </label>

                @if (count($variants) > 0)
                    <div style="margin-bottom: 12px; border-top: 1px dashed #eee; padding-top: 10px;">
                        <label style="display: block; font-weight: bold; font-size: 13px; color: #444; margin-bottom: 6px;">
                            <i class="fa-solid fa-list-ul" style="color: #ff9f43; margin-right: 5px;"></i>
                            Tùy chọn thêm:
                        </label>
                        <div class="food-detail-variants">
                            @foreach ($variants as $variant)
                                @php
                                    $varName = is_array($variant) ? ($variant['name'] ?? '') : $variant;
                                    $varPrice = is_array($variant) ? ($variant['extraPrice'] ?? 0) : 0;
                                @endphp
                                <label class="food-detail-variant">
                                    <span style="display: flex; align-items: center; gap: 6px;">
                                        <input type="checkbox" name="selectedVariants" value="{{ $varName }}" style="accent-color: #e74c3c; width: 14px; height: 14px;">
                                        {{ $varName }}
                                    </span>
                                    <span style="color: #e74c3c; font-weight: bold; white-space: nowrap;">
                                        +{{ number_format($varPrice, 0, ',', '.') }}đ
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div style="margin-bottom: 12px; border-top: 1px dashed #eee; padding-top: 10px;">
                    <label for="foodNote" style="display: block; font-weight: bold; font-size: 13px; color: #444; margin-bottom: 6px;">
                        <i class="fa-solid fa-note-sticky" style="color: #ff9f43; margin-right: 5px;"></i>
                        Ghi chú cho quán:
                    </label>
                    <textarea id="foodNote" rows="2" placeholder="Ví dụ: Không lấy hành, ít cay..." style="width: 100%; padding: 8px 10px; border: 1px solid #ddd; border-radius: 6px; resize: vertical;"></textarea>
                </div>
            </div>

            <div class="food-detail-actions">
                <a href="{{ url('/foods') }}" style="flex: 1; text-align: center; padding: 10px; border: 1px solid #ddd; border-radius: 6px; color: #555; text-decoration: none; font-weight: bold; font-size: var(--ff-font-control);">
                    <i class="fa-solid fa-arrow-left" style="margin-right: 4px;"></i>
                    Quay lại
                </a>
                @if(! $isPrivileged)
                    <button id="addToCartButton" type="button" onclick="submitAddToCart('{{ $food->id_product }}')" style="flex: 2; background: linear-gradient(135deg, #e74c3c, #ff9f43); color: white; border: none; padding: 10px; border-radius: 6px; font-weight: bold; font-size: var(--ff-font-control); cursor: pointer;">
                        <i class="fa-solid fa-cart-shopping" style="margin-right: 5px;"></i>
                        Thêm vào giỏ hàng
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function submitAddToCart(foodId) {
        const isLoggedIn = @json(session('user_email') || session('user_name') ? 'true' : 'false');

        if (isLoggedIn === 'false') {
            showSiteToast('Vui lòng đăng nhập để thêm món vào giỏ hàng!', 'info');
            setTimeout(() => window.location.href = '{{ url('/login') }}', 1200);
            return;
        }

        const selectedVariants = [];
        document.querySelectorAll('input[name="selectedVariants"]:checked').forEach((checkbox) => {
            selectedVariants.push(checkbox.value);
        });

        const note = document.getElementById('foodNote').value.trim();
        const quantity = Number.parseInt(document.getElementById('foodQuantity').value, 10);
        const button = document.getElementById('addToCartButton');

        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
            showSiteToast('Số lượng phải từ 1 đến 99', 'error');
            return;
        }

        button.disabled = true;
        fetch('{{ route('cart.add') }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json; charset=utf-8',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                food_id: foodId,
                quantity,
                variants_selected: selectedVariants,
                note
            })
        })
        .then(async (response) => {
            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Không thể thêm món vào giỏ hàng');
            }

            showSiteToast(data.message);
            ['cart-count', 'cartCountBadge'].forEach((id) => {
                const badge = document.getElementById(id);
                if (badge) {
                    badge.innerText = data.totalCount;
                }
            });
        })
        .catch((error) => {
            console.error('Unable to add product to cart:', error);
            showSiteToast(error.message || 'Đã xảy ra lỗi kết nối với server!', 'error');
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = '<i class="fa-solid fa-cart-shopping" style="margin-right: 5px;"></i>Thêm vào giỏ hàng';
        });
    }
</script>
@endsection
