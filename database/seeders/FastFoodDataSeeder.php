<?php

namespace Database\Seeders;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FastFoodDataSeeder extends Seeder
{
    private function readJsonData(string $fileName): array
    {
        $path = storage_path('app/json_data/'.$fileName);

        if (! is_file($path)) {
            $this->command?->warn('Không tìm thấy dữ liệu mẫu: storage/app/json_data/'.$fileName);

            return [];
        }

        $data = json_decode(file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    public function run()
    {
        // ---------------------------------------------------------
        // 1. ĐỔ DỮ LIỆU TÀI KHOẢN (Bảng users có timestamps)
        // ---------------------------------------------------------
        $staffData = $this->readJsonData('users.json');
        foreach ($staffData as $user) {
            $email = trim((string) $user['email']);

            if (DB::table('users')->where('email', $email)->exists()) {
                continue;
            }

            DB::table('users')->insert([
                'name' => $user['fullName'],
                'email' => $email,
                'password' => Hash::make($user['password']),
                'phone' => $user['sdt'] ?? null,
                'address' => null,
                'role' => 2,
                'status' => ($user['status'] == 'Active') ? 1 : 0,
                'created_at' => Carbon::parse($user['createdAt']),
                'updated_at' => Carbon::parse($user['createdAt']),
            ]);
        }

        $customerData = $this->readJsonData('customers.json');
        foreach ($customerData as $customer) {
            $email = trim((string) $customer['email']);

            if (DB::table('users')->where('email', $email)->exists()) {
                continue;
            }

            $savedVouchers = $customer['SavedVouchers'] ?? null;
            if (is_array($savedVouchers)) {
                $savedVouchers = array_values(array_unique($savedVouchers));
            }

            DB::table('users')->insert([
                'name' => $customer['fullName'],
                'email' => $email,
                'password' => Hash::make($customer['password']),
                'phone' => $customer['phone'] ?? null,
                'address' => $customer['address'] ?? null,
                'role' => 0,
                'status' => ($customer['status'] == 'Active') ? 1 : 0,
                'saved_vouchers' => is_array($savedVouchers) ? json_encode($savedVouchers) : null,
                'created_at' => Carbon::parse($customer['createdAt']),
                'updated_at' => Carbon::parse($customer['createdAt']),
            ]);
        }

        // ---------------------------------------------------------
        // 2. ĐỔ DỮ LIỆU DANH MỤC & SẢN PHẨM (Không có timestamps)
        // ---------------------------------------------------------
        $foodsData = $this->readJsonData('foods.json');

        $categories = collect($foodsData)->pluck('category')->filter()->unique()->values();
        $categoryMap = [];
        foreach ($categories as $catName) {
            $catName = trim((string) $catName);
            $id = DB::table('categories')
                ->where('name', $catName)
                ->value('id_category');

            if ($id === null) {
                $id = DB::table('categories')->insertGetId([
                    'name' => $catName,
                    'status' => 1,
                ]);
            }

            $categoryMap[$catName] = $id;
        }

        foreach ($foodsData as $food) {
            $categoryName = trim((string) $food['category']);
            $categoryId = $categoryMap[$categoryName];
            $productName = trim((string) $food['name']);

            if (
                DB::table('products')
                    ->where('id_category', $categoryId)
                    ->where('name', $productName)
                    ->exists()
            ) {
                continue;
            }

            $flashSaleType = null;
            $flashSaleValue = null;
            $discountPercent = (int) ($food['discountPercent'] ?? 0);
            $discountFixedPrice = (int) ($food['discountFixedPrice'] ?? 0);

            if ($discountPercent > 0) {
                $flashSaleType = 1;
                $flashSaleValue = $discountPercent;
            } elseif ($discountFixedPrice > 0) {
                $flashSaleType = 2;
                $flashSaleValue = $discountFixedPrice;
            }

            DB::table('products')->insert([
                'id_category' => $categoryId,
                'name' => $productName,
                'price' => $food['basePrice'],
                'description' => $food['description'] ?? null,
                'isFlashSale' => $food['isFlashSale'] ?? false,
                'flash_sale_start_time' => $this->parseDateField($food, ['flashSaleStartTime', 'flash_sale_start_time']),
                'flash_sale_end_time' => $this->parseDateField($food, ['flashSaleEndTime', 'flash_sale_end_time']),
                'flash_sale_type' => $flashSaleType,
                'flash_sale_value' => $flashSaleValue,
                'image' => $food['image'],
                'is_active' => ($food['status'] === 'Available') ? 1 : 0,
                'variants' => isset($food['variants']) ? json_encode($food['variants'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }

        // ---------------------------------------------------------
        // 3. ĐỔ DỮ LIỆU KHUYẾN MÃI (Bảng promotions có timestamps)
        // ---------------------------------------------------------
        $promosData = $this->readJsonData('promotions.json');
        foreach ($promosData as $promo) {
            $promotionCode = trim((string) $promo['promotionId']);

            if (DB::table('promotions')->where('code', $promotionCode)->exists()) {
                continue;
            }

            $type = 1;
            $val = 0;
            if ($promo['discount']['type'] == 'Percent') {
                $type = 1;
                $val = is_array($promo['discount']['value']) ? $promo['discount']['value']['$numberDecimal'] : $promo['discount']['value'];
            } elseif ($promo['discount']['type'] == 'Fixed') {
                $type = 2;
                $val = is_array($promo['discount']['value']) ? $promo['discount']['value']['$numberDecimal'] : $promo['discount']['value'];
            } elseif ($promo['discount']['type'] == 'Shipping') {
                $type = 3;
                $val = is_array($promo['discount']['value']) ? $promo['discount']['value']['$numberDecimal'] : $promo['discount']['value'];
            }

            $minOrder = 0;
            if (isset($promo['conditions']['minOrderValue'])) {
                $minOrder = is_array($promo['conditions']['minOrderValue']) ? $promo['conditions']['minOrderValue']['$numberDecimal'] : $promo['conditions']['minOrderValue'];
            }

            DB::table('promotions')->insert([
                'code' => $promotionCode,
                'name' => $promo['name'],
                'type' => $type,
                'value' => (int) $val,
                'min_order_value' => (int) $minOrder,
                'quantity' => $promo['quantity'],
                'used' => 0,
                'start_date' => Carbon::parse($promo['validityPeriod']['start']['$date']),
                'end_date' => Carbon::parse($promo['validityPeriod']['end']['$date']),
                'status' => ($promo['status'] == 'Active') ? 1 : 0,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }

        // ---------------------------------------------------------
        // 4. ĐỔ DỮ LIỆU BANNERS
        // ---------------------------------------------------------
        $bannersData = $this->readJsonData('banners.json');
        foreach ($bannersData as $banner) {
            $bannerImage = $banner['bannerUrl'];

            if (DB::table('banners')->where('image', $bannerImage)->exists()) {
                continue;
            }

            DB::table('banners')->insert([
                'image' => $bannerImage,
                'status' => 1,
            ]);
        }

        // ---------------------------------------------------------
        // 5. ĐỔ DỮ LIỆU ORDERS VÀ ORDER_DETAILS (Từ orders.json)
        // ---------------------------------------------------------
        $ordersData = $this->readJsonData('orders.json');
        foreach ($ordersData as $order) {
            $userId = DB::table('users')->where('role', 0)->value('id_user') ?? 1;

            // Xử lý giá trị totalAmount (có thể là số hoặc object $numberDecimal)
            $totalAmount = is_array($order['totalAmount']) ? ($order['totalAmount']['$numberDecimal'] ?? 0) : $order['totalAmount'];
            $discountAmount = is_array($order['discountAmount']) ? ($order['discountAmount']['$numberDecimal'] ?? 0) : $order['discountAmount'];
            $shippingFee = is_array($order['deliveryFee']) ? ($order['deliveryFee']['$numberDecimal'] ?? 0) : $order['deliveryFee'];

            $status = 0;
            if ($order['status'] === 'Đang chuẩn bị') {
                $status = Order::STATUS_PREPARING;
            } elseif ($order['status'] === 'Đang giao') {
                $status = Order::STATUS_DELIVERING;
            } elseif ($order['status'] === 'Đã giao' || $order['status'] === 'Hoàn thành') {
                $status = Order::STATUS_DELIVERED;
            } elseif ($order['status'] === 'Đã hủy') {
                $status = Order::STATUS_CANCELLED;
            }

            // Phương thức thanh toán (ví dụ: COD -> 1, Chuyển khoản -> 2)
            $method = 1;
            if (isset($order['paymentMethod']) && $order['paymentMethod'] === 'Chuyển khoản') {
                $method = 2;
            }

            $orderCreatedAt = $this->parseDateField($order, ['createdAt', 'orderDate', 'created_at'])
                ?? Carbon::now();
            $orderUpdatedAt = $this->parseDateField($order, ['updatedAt', 'updated_at'])
                ?? $orderCreatedAt;

            // Insert vào bảng orders
            $orderId = DB::table('orders')->insertGetId([
                'id_user' => $userId,
                'customer_name' => $order['receiverName'] ?? 'Khách hàng',
                'customer_phone' => $order['receiverPhone'] ?? '0123456789',
                'customer_address' => is_array($order['deliveryAddress']) ? ($order['deliveryAddress']['address'] ?? 'TP.HCM') : 'TP.HCM',
                'id_promotion' => null,
                'discount_amount' => (int) $discountAmount,
                'total_price' => (int) $totalAmount,
                'note' => $order['note'] ?? null,
                'shipping_fee' => (int) $shippingFee,
                'status' => $status,
                'method' => $method,
                'created_at' => $orderCreatedAt,
                'updated_at' => $orderUpdatedAt,
            ]);

            // Duyệt mảng items trong đơn hàng để đưa vào order_details
            if (isset($order['items']) && is_array($order['items'])) {
                foreach ($order['items'] as $item) {
                    // Lấy id_product dựa theo tên sản phẩm hoặc mặc định 1
                    $productId = DB::table('products')->where('name', 'like', '%'.($item['foodName'] ?? '').'%')->value('id_product');
                    if (! $productId) {
                        $productId = 1; // Fallback nếu không khớp tên
                    }

                    $unitPrice = is_array($item['unitPrice']) ? ($item['unitPrice']['$numberDecimal'] ?? 0) : $item['unitPrice'];

                    DB::table('order_details')->insert([
                        'id_order' => $orderId,
                        'id_product' => $productId,
                        'quantity' => $item['quantity'],
                        'variants_selected' => isset($item['selectedVariants']) ? json_encode($item['selectedVariants'], JSON_UNESCAPED_UNICODE) : null,
                        'price' => (int) $unitPrice,
                        'created_at' => $orderCreatedAt,
                        'updated_at' => $orderUpdatedAt,
                    ]);
                }
            }
        }

        $this->command->info('Đã seed thành công toàn bộ dữ liệu');
    }

    private function parseDateField(array $data, array $fields): ?Carbon
    {
        foreach ($fields as $field) {
            $value = $data[$field] ?? null;
            if (is_array($value)) {
                $value = $value['$date'] ?? null;
            }

            if (is_string($value) && $value !== '') {
                return Carbon::parse($value);
            }
        }

        return null;
    }
}
