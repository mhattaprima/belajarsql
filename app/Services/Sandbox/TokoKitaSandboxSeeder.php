<?php

namespace App\Services\Sandbox;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TokoKitaSandboxSeeder
{
    /**
     * Build schema and seed the deterministic TokoKita dataset on the given connection.
     *
     * @return array<string, int> Row counts per table
     */
    public function seed(string $connection = 'mysql_sandbox'): array
    {
        $schema = Schema::connection($connection);
        $db = DB::connection($connection);

        $schema->disableForeignKeyConstraints();

        try {
            $schema->dropIfExists('reviews');
            $schema->dropIfExists('order_items');
            $schema->dropIfExists('orders');
            $schema->dropIfExists('products');
            $schema->dropIfExists('customers');
            $schema->dropIfExists('categories');

            $this->createTables($connection);
            $counts = $this->seedData($connection);
        } finally {
            $schema->enableForeignKeyConstraints();
        }

        $db->statement('ANALYZE TABLE categories, customers, products, orders, order_items, reviews');

        return $counts;
    }

    private function createTables(string $connection): void
    {
        $schema = Schema::connection($connection);

        $schema->create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
        });

        $schema->create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 150)->unique();
            $table->string('city', 80)->nullable();
            $table->enum('tier', ['regular', 'silver', 'gold'])->default('regular');
            $table->date('registered_at');
        });

        $schema->create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name', 150);
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->date('created_at');

            $table->index('category_id', 'idx_products_category_id');
            $table->index('price', 'idx_products_price');
            $table->foreign('category_id', 'fk_products_category')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();
        });

        $schema->create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->date('order_date');
            $table->enum('status', ['pending', 'paid', 'shipped', 'cancelled'])->default('pending');
            $table->unsignedInteger('total_amount');

            $table->index('customer_id', 'idx_orders_customer_id');
            $table->index('order_date', 'idx_orders_order_date');
            $table->foreign('customer_id', 'fk_orders_customer')
                ->references('id')
                ->on('customers')
                ->restrictOnDelete();
        });

        $schema->create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');

            $table->index('order_id', 'idx_order_items_order_id');
            $table->index('product_id', 'idx_order_items_product_id');
            $table->foreign('order_id', 'fk_order_items_order')
                ->references('id')
                ->on('orders')
                ->cascadeOnDelete();
            $table->foreign('product_id', 'fk_order_items_product')
                ->references('id')
                ->on('products')
                ->restrictOnDelete();
        });

        $schema->create('reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->date('created_at');

            $table->index('product_id', 'idx_reviews_product_id');
            $table->index('customer_id', 'idx_reviews_customer_id');
            $table->foreign('product_id', 'fk_reviews_product')
                ->references('id')
                ->on('products')
                ->cascadeOnDelete();
            $table->foreign('customer_id', 'fk_reviews_customer')
                ->references('id')
                ->on('customers')
                ->cascadeOnDelete();
        });
    }

    /**
     * @return array<string, int>
     */
    private function seedData(string $connection): array
    {
        $db = DB::connection($connection);

        $categories = [
            ['id' => 1, 'name' => 'Elektronik', 'slug' => 'elektronik'],
            ['id' => 2, 'name' => 'Buku', 'slug' => 'buku'],
            ['id' => 3, 'name' => 'Aksesori', 'slug' => 'aksesori'],
            ['id' => 4, 'name' => 'Kopi & Minuman', 'slug' => 'kopi-minuman'],
            ['id' => 5, 'name' => 'Alat Tulis', 'slug' => 'alat-tulis'],
        ];

        $customers = [
            ['id' => 1, 'name' => 'Andi Wijaya', 'email' => 'andi.wijaya@example.id', 'city' => 'Jakarta', 'tier' => 'gold', 'registered_at' => '2024-01-10'],
            ['id' => 2, 'name' => 'Budi Santoso', 'email' => 'budi.santoso@example.id', 'city' => 'Bandung', 'tier' => 'gold', 'registered_at' => '2024-01-22'],
            ['id' => 3, 'name' => 'Citra Lestari', 'email' => 'citra.lestari@example.id', 'city' => 'Surabaya', 'tier' => 'silver', 'registered_at' => '2024-02-05'],
            ['id' => 4, 'name' => 'Dewi Anggraini', 'email' => 'dewi.anggraini@example.id', 'city' => 'Yogyakarta', 'tier' => 'gold', 'registered_at' => '2024-02-18'],
            ['id' => 5, 'name' => 'Eko Prasetyo', 'email' => 'eko.prasetyo@example.id', 'city' => 'Jakarta', 'tier' => 'silver', 'registered_at' => '2024-03-04'],
            ['id' => 6, 'name' => 'Fitri Handayani', 'email' => 'fitri.handayani@example.id', 'city' => 'Semarang', 'tier' => 'regular', 'registered_at' => '2024-04-12'],
            ['id' => 7, 'name' => 'Gilang Ramadhan', 'email' => 'gilang.ramadhan@example.id', 'city' => 'Bandung', 'tier' => 'silver', 'registered_at' => '2024-05-20'],
            ['id' => 8, 'name' => 'Hana Permata', 'email' => 'hana.permata@example.id', 'city' => 'Medan', 'tier' => 'gold', 'registered_at' => '2024-06-15'],
            ['id' => 9, 'name' => 'Irfan Hakim', 'email' => 'irfan.hakim@example.id', 'city' => 'Surabaya', 'tier' => 'regular', 'registered_at' => '2024-07-08'],
            ['id' => 10, 'name' => 'Nadia Kusuma', 'email' => 'nadia.kusuma@example.id', 'city' => null, 'tier' => 'regular', 'registered_at' => '2024-09-14'],
            ['id' => 11, 'name' => 'Raka Pratama', 'email' => 'raka.pratama@example.id', 'city' => 'Makassar', 'tier' => 'silver', 'registered_at' => '2025-02-11'],
            ['id' => 12, 'name' => 'Sinta Dewi', 'email' => 'sinta.dewi@example.id', 'city' => 'Denpasar', 'tier' => 'regular', 'registered_at' => '2025-05-25'],
        ];

        $products = [
            ['id' => 1, 'category_id' => 1, 'name' => 'Keyboard Mekanikal TKL', 'price' => 850000, 'stock' => 15, 'is_active' => 1, 'created_at' => '2024-01-05'],
            ['id' => 2, 'category_id' => 1, 'name' => 'Mouse Wireless Ergonomis', 'price' => 320000, 'stock' => 30, 'is_active' => 1, 'created_at' => '2024-01-08'],
            ['id' => 3, 'category_id' => 1, 'name' => 'Headphone Studio Monitor', 'price' => 1250000, 'stock' => 8, 'is_active' => 1, 'created_at' => '2024-02-10'],
            ['id' => 4, 'category_id' => 1, 'name' => 'USB-C Hub 7-in-1', 'price' => 450000, 'stock' => 20, 'is_active' => 1, 'created_at' => '2024-03-01'],
            ['id' => 5, 'category_id' => 2, 'name' => 'Panduan Praktis MySQL 8', 'price' => 145000, 'stock' => 40, 'is_active' => 1, 'created_at' => '2024-01-12'],
            ['id' => 6, 'category_id' => 2, 'name' => 'Arsitektur Backend Modern', 'price' => 180000, 'stock' => 25, 'is_active' => 1, 'created_at' => '2024-02-14'],
            ['id' => 7, 'category_id' => 2, 'name' => 'Clean Code Edisi Indonesia', 'price' => 210000, 'stock' => 18, 'is_active' => 1, 'created_at' => '2024-03-20'],
            ['id' => 8, 'category_id' => 2, 'name' => 'Desain Sistem Terdistribusi', 'price' => 240000, 'stock' => 12, 'is_active' => 1, 'created_at' => '2024-05-02'],
            ['id' => 9, 'category_id' => 3, 'name' => 'Tas Laptop Kanvas 15 Inci', 'price' => 380000, 'stock' => 22, 'is_active' => 1, 'created_at' => '2024-01-25'],
            ['id' => 10, 'category_id' => 3, 'name' => 'Stand Laptop Aluminium', 'price' => 275000, 'stock' => 35, 'is_active' => 1, 'created_at' => '2024-02-28'],
            ['id' => 11, 'category_id' => 3, 'name' => 'Deskmat Kulit Sintetis', 'price' => 165000, 'stock' => 28, 'is_active' => 1, 'created_at' => '2024-04-06'],
            ['id' => 12, 'category_id' => 3, 'name' => 'Pouch Kabel Organizer', 'price' => 95000, 'stock' => 50, 'is_active' => 1, 'created_at' => '2024-04-18'],
            ['id' => 13, 'category_id' => 4, 'name' => 'Kopi Arabika Gayo 250g', 'price' => 115000, 'stock' => 45, 'is_active' => 1, 'created_at' => '2024-01-18'],
            ['id' => 14, 'category_id' => 4, 'name' => 'Kopi Robusta Toraja 250g', 'price' => 85000, 'stock' => 60, 'is_active' => 1, 'created_at' => '2024-02-22'],
            ['id' => 15, 'category_id' => 4, 'name' => 'Matcha Ceremonial Uji 100g', 'price' => 195000, 'stock' => 14, 'is_active' => 1, 'created_at' => '2024-05-11'],
            ['id' => 16, 'category_id' => 5, 'name' => 'Buku Catatan Dot Grid A5', 'price' => 65000, 'stock' => 0, 'is_active' => 1, 'created_at' => '2024-01-30'],
            ['id' => 17, 'category_id' => 5, 'name' => 'Pulpen Gel Hitam 0.5mm Set', 'price' => 45000, 'stock' => 25, 'is_active' => 1, 'created_at' => '2024-06-01'],
            ['id' => 18, 'category_id' => 5, 'name' => 'Stabilo Pastel 6 Warna', 'price' => 55000, 'stock' => 12, 'is_active' => 0, 'created_at' => '2024-06-15'],
        ];

        $productPrices = [];
        foreach ($products as $product) {
            $productPrices[$product['id']] = $product['price'];
        }

        // 30 orders across 2024-2026 (12 in 2024, 14 in 2025, 4 in 2026)
        // Customers 11 & 12 have zero orders; Products 17 & 18 have zero order items.
        $orderBlueprints = [
            ['id' => 1, 'customer_id' => 1, 'order_date' => '2024-01-20', 'status' => 'shipped', 'items' => [[1, 1], [5, 1]]],
            ['id' => 2, 'customer_id' => 2, 'order_date' => '2024-02-15', 'status' => 'shipped', 'items' => [[2, 1], [13, 2]]],
            ['id' => 3, 'customer_id' => 3, 'order_date' => '2024-03-10', 'status' => 'shipped', 'items' => [[9, 1], [12, 2]]],
            ['id' => 4, 'customer_id' => 4, 'order_date' => '2024-04-08', 'status' => 'shipped', 'items' => [[3, 1], [6, 1]]],
            ['id' => 5, 'customer_id' => 5, 'order_date' => '2024-05-12', 'status' => 'cancelled', 'items' => [[4, 1]]],
            ['id' => 6, 'customer_id' => 1, 'order_date' => '2024-06-18', 'status' => 'shipped', 'items' => [[10, 1], [13, 1], [16, 2]]],
            ['id' => 7, 'customer_id' => 6, 'order_date' => '2024-07-22', 'status' => 'shipped', 'items' => [[5, 2], [14, 1]]],
            ['id' => 8, 'customer_id' => 7, 'order_date' => '2024-08-14', 'status' => 'shipped', 'items' => [[7, 1], [11, 1]]],
            ['id' => 9, 'customer_id' => 8, 'order_date' => '2024-09-05', 'status' => 'shipped', 'items' => [[1, 1], [2, 1]]],
            ['id' => 10, 'customer_id' => 2, 'order_date' => '2024-10-11', 'status' => 'shipped', 'items' => [[8, 1], [15, 1]]],
            ['id' => 11, 'customer_id' => 9, 'order_date' => '2024-11-03', 'status' => 'cancelled', 'items' => [[11, 2]]],
            ['id' => 12, 'customer_id' => 4, 'order_date' => '2024-12-19', 'status' => 'shipped', 'items' => [[4, 1], [12, 1], [13, 2]]],

            ['id' => 13, 'customer_id' => 1, 'order_date' => '2025-01-14', 'status' => 'shipped', 'items' => [[3, 1]]],
            ['id' => 14, 'customer_id' => 3, 'order_date' => '2025-02-09', 'status' => 'shipped', 'items' => [[5, 1], [6, 1]]],
            ['id' => 15, 'customer_id' => 5, 'order_date' => '2025-03-01', 'status' => 'shipped', 'items' => [[2, 2], [10, 1]]],
            ['id' => 16, 'customer_id' => 8, 'order_date' => '2025-03-25', 'status' => 'shipped', 'items' => [[9, 1], [15, 2]]],
            ['id' => 17, 'customer_id' => 2, 'order_date' => '2025-04-17', 'status' => 'shipped', 'items' => [[1, 1], [11, 1]]],
            ['id' => 18, 'customer_id' => 10, 'order_date' => '2025-05-06', 'status' => 'shipped', 'items' => [[5, 1], [13, 1]]],
            ['id' => 19, 'customer_id' => 4, 'order_date' => '2025-06-12', 'status' => 'paid', 'items' => [[7, 1], [8, 1]]],
            ['id' => 20, 'customer_id' => 6, 'order_date' => '2025-07-04', 'status' => 'shipped', 'items' => [[12, 3], [14, 2]]],
            ['id' => 21, 'customer_id' => 7, 'order_date' => '2025-08-21', 'status' => 'cancelled', 'items' => [[3, 1]]],
            ['id' => 22, 'customer_id' => 1, 'order_date' => '2025-09-10', 'status' => 'shipped', 'items' => [[4, 2], [14, 1]]],
            ['id' => 23, 'customer_id' => 8, 'order_date' => '2025-10-02', 'status' => 'paid', 'items' => [[6, 2], [16, 1]]],
            ['id' => 24, 'customer_id' => 9, 'order_date' => '2025-10-28', 'status' => 'shipped', 'items' => [[2, 1], [13, 2]]],
            ['id' => 25, 'customer_id' => 3, 'order_date' => '2025-11-15', 'status' => 'paid', 'items' => [[10, 1], [11, 1]]],
            ['id' => 26, 'customer_id' => 5, 'order_date' => '2025-12-20', 'status' => 'pending', 'items' => [[1, 1], [12, 1]]],

            ['id' => 27, 'customer_id' => 1, 'order_date' => '2026-01-15', 'status' => 'shipped', 'items' => [[7, 1], [13, 2]]],
            ['id' => 28, 'customer_id' => 4, 'order_date' => '2026-02-11', 'status' => 'paid', 'items' => [[4, 1], [15, 1]]],
            ['id' => 29, 'customer_id' => 2, 'order_date' => '2026-03-08', 'status' => 'pending', 'items' => [[9, 1], [10, 1]]],
            ['id' => 30, 'customer_id' => 8, 'order_date' => '2026-04-03', 'status' => 'pending', 'items' => [[8, 1], [16, 2]]],
        ];

        $orders = [];
        $orderItems = [];
        $itemId = 1;

        foreach ($orderBlueprints as $blueprint) {
            $totalAmount = 0;
            foreach ($blueprint['items'] as [$productId, $quantity]) {
                $unitPrice = $productPrices[$productId];
                $totalAmount += $unitPrice * $quantity;
                $orderItems[] = [
                    'id' => $itemId++,
                    'order_id' => $blueprint['id'],
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ];
            }

            $orders[] = [
                'id' => $blueprint['id'],
                'customer_id' => $blueprint['customer_id'],
                'order_date' => $blueprint['order_date'],
                'status' => $blueprint['status'],
                'total_amount' => $totalAmount,
            ];
        }

        $reviews = [
            ['id' => 1, 'product_id' => 1, 'customer_id' => 1, 'rating' => 5, 'comment' => 'Switch terasa responsif dan kualitas bodi sangat kokoh.', 'created_at' => '2024-02-01'],
            ['id' => 2, 'product_id' => 5, 'customer_id' => 1, 'rating' => 5, 'comment' => 'Penjelasan indeks dan query MySQL 8 mudah dipahami.', 'created_at' => '2024-02-02'],
            ['id' => 3, 'product_id' => 2, 'customer_id' => 2, 'rating' => 4, 'comment' => 'Nyaman dipakai seharian, baterai awet.', 'created_at' => '2024-02-28'],
            ['id' => 4, 'product_id' => 13, 'customer_id' => 2, 'rating' => 5, 'comment' => 'Aroma kopi Gayo segar dan tingkat sangrai pas.', 'created_at' => '2024-03-01'],
            ['id' => 5, 'product_id' => 9, 'customer_id' => 3, 'rating' => 4, 'comment' => null, 'created_at' => '2024-03-22'],
            ['id' => 6, 'product_id' => 3, 'customer_id' => 4, 'rating' => 5, 'comment' => 'Detail suara jernih untuk kerja dan mendengarkan musik.', 'created_at' => '2024-04-20'],
            ['id' => 7, 'product_id' => 6, 'customer_id' => 4, 'rating' => 4, 'comment' => 'Studi kasus arsitektur backend cukup mendalam.', 'created_at' => '2024-04-22'],
            ['id' => 8, 'product_id' => 10, 'customer_id' => 1, 'rating' => 5, 'comment' => 'Stabil menopang laptop 15 inci tanpa goyang.', 'created_at' => '2024-06-30'],
            ['id' => 9, 'product_id' => 5, 'customer_id' => 6, 'rating' => 4, 'comment' => null, 'created_at' => '2024-08-05'],
            ['id' => 10, 'product_id' => 7, 'customer_id' => 7, 'rating' => 5, 'comment' => 'Terjemahan rapi dan contoh kodenya jelas.', 'created_at' => '2024-08-29'],
            ['id' => 11, 'product_id' => 1, 'customer_id' => 8, 'rating' => 4, 'comment' => 'Enak dipakai mengetik, agak berat saat dibawa.', 'created_at' => '2024-09-18'],
            ['id' => 12, 'product_id' => 15, 'customer_id' => 2, 'rating' => 5, 'comment' => 'Warna hijau pekat dan rasa umami seimbang.', 'created_at' => '2024-10-25'],
            ['id' => 13, 'product_id' => 4, 'customer_id' => 4, 'rating' => 3, 'comment' => 'Port lengkap tetapi agak hangat saat semua slot dipakai.', 'created_at' => '2025-01-04'],
            ['id' => 14, 'product_id' => 13, 'customer_id' => 10, 'rating' => 5, 'comment' => null, 'created_at' => '2025-05-19'],
            ['id' => 15, 'product_id' => 14, 'customer_id' => 6, 'rating' => 2, 'comment' => null, 'created_at' => '2025-07-18'],
        ];

        $db->table('categories')->insert($categories);
        $db->table('customers')->insert($customers);
        $db->table('products')->insert($products);
        $db->table('orders')->insert($orders);
        $db->table('order_items')->insert($orderItems);
        $db->table('reviews')->insert($reviews);

        return [
            'categories' => count($categories),
            'customers' => count($customers),
            'products' => count($products),
            'orders' => count($orders),
            'order_items' => count($orderItems),
            'reviews' => count($reviews),
        ];
    }
}
