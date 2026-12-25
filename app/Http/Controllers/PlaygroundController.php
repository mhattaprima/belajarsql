<?php

namespace App\Http\Controllers;

use App\Services\Sql\SchemaInspectorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PlaygroundController extends Controller
{
    public function __construct(
        private readonly SchemaInspectorService $schemaInspector,
    ) {}

    public function __invoke(Request $request): View
    {
        $schemaTables = $this->schemaInspector->inspect();

        $q = trim((string) $request->query('q', ''));
        $initialSql = ($q !== '' && mb_strlen($q) <= 2000) ? $q : null;

        $presets = [
            [
                'title' => 'Produk Aktif Termurah',
                'description' => 'Menampilkan 10 produk aktif dengan harga paling terjangkau beserta stoknya.',
                'sql' => "SELECT name, price, stock\nFROM products\nWHERE is_active = 1\nORDER BY price ASC\nLIMIT 10;",
            ],
            [
                'title' => 'Total Omzet per Kategori',
                'description' => 'Menggabungkan order_items, products, dan categories untuk menghitung omzet tiap kategori.',
                'sql' => "SELECT\n  c.name AS kategori,\n  SUM(oi.quantity) AS unit_terjual,\n  SUM(oi.quantity * oi.unit_price) AS total_omzet\nFROM order_items oi\nJOIN products p ON p.id = oi.product_id\nJOIN categories c ON c.id = p.category_id\nGROUP BY c.id, c.name\nORDER BY total_omzet DESC;",
            ],
            [
                'title' => 'Pelanggan Tanpa Pesanan',
                'description' => 'Menggunakan LEFT JOIN dan IS NULL untuk menemukan pelanggan yang belum pernah bertransaksi.',
                'sql' => "SELECT c.id, c.name, c.city, c.tier\nFROM customers c\nLEFT JOIN orders o ON o.customer_id = c.id\nWHERE o.id IS NULL\nORDER BY c.id ASC;",
            ],
            [
                'title' => 'Ringkasan Pesanan per Status',
                'description' => 'Agregasi jumlah transaksi dan total nilai pesanan berdasarkan status pengiriman.',
                'sql' => "SELECT\n  status,\n  COUNT(*) AS jumlah_pesanan,\n  SUM(total_amount) AS total_nilai\nFROM orders\nGROUP BY status\nORDER BY jumlah_pesanan DESC;",
            ],
            [
                'title' => 'Peringkat Produk Terlaris (Window Function)',
                'description' => 'Memberi peringkat produk berdasarkan total kuantitas terjual memakai RANK() OVER.',
                'sql' => "SELECT\n  p.name AS produk,\n  SUM(oi.quantity) AS total_terjual,\n  RANK() OVER (ORDER BY SUM(oi.quantity) DESC) AS peringkat\nFROM order_items oi\nJOIN products p ON p.id = oi.product_id\nGROUP BY p.id, p.name\nLIMIT 10;",
            ],
            [
                'title' => 'Cek Index Tanggal dengan EXPLAIN',
                'description' => 'Memeriksa rencana eksekusi MySQL saat menyaring pesanan tahun 2026 menggunakan range index.',
                'sql' => "EXPLAIN SELECT id, customer_id, order_date, total_amount\nFROM orders\nWHERE order_date >= '2026-01-01'\n  AND order_date < '2027-01-01';",
            ],
        ];

        return view('playground.index', compact('schemaTables', 'presets', 'initialSql'));
    }
}
