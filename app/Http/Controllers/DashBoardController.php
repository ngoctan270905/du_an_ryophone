<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Trang hiển thị dashboard (GET)
    public function index(Request $request)
    {
        $startDate = $request->input('startDate'); // null nếu không chọn
        $endDate   = $request->input('endDate');   // null nếu không chọn

        $stats = $this->getStats($startDate, $endDate);

        return view('admin.dashboard', [
            'stats' => $stats,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    // API trả JSON cho AJAX (POST)
    public function data(Request $request)
    {
        $startDate = $request->input('startDate');
        $endDate   = $request->input('endDate');

        $stats = $this->getStats($startDate, $endDate);

        return response()->json($stats);
    }

    // Hàm dùng chung để thống kê
    private function getStats($startDate, $endDate)
    {
        $orderQuery = Order::where('orders.trang_thai', 'delivered');

        if ($startDate && $endDate) {
            $orderQuery->whereBetween('orders.ngay_dat_hang', [$startDate, $endDate]);
        }

        // Tổng số sản phẩm bán được
        $totalProducts = (clone $orderQuery)
            ->join('order_details', 'orders.id', '=', 'order_details.id_don_hang')
            ->sum('order_details.so_luong') ?? 0;

        // Doanh thu
        $revenue = (clone $orderQuery)->sum('orders.tong_tien_hang') ?? 0;
        $revenueDisplay = number_format($revenue, 0, ',', '.') . ' VNĐ';

        // Đơn hàng mới
        $newOrders = (clone $orderQuery)->count();

        // Biểu đồ doanh thu (theo ngày)
        $chartData = (clone $orderQuery)
            ->groupBy('orders.ngay_dat_hang')
            ->orderBy('orders.ngay_dat_hang')
            ->selectRaw('DATE_FORMAT(orders.ngay_dat_hang, "%d/%m") as x, SUM(orders.tong_tien_hang) as y')
            ->get()
            ->map(fn($item) => ['x' => $item->x, 'y' => (float)$item->y])
            ->toArray();

        // Top 5 sản phẩm bán chạy
        $topProducts = OrderDetail::join('orders', 'order_details.id_don_hang', '=', 'orders.id')
            ->join('products', 'order_details.id_san_pham', '=', 'products.id')
            ->where('orders.trang_thai', 'delivered')
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.ngay_dat_hang', [$startDate, $endDate]);
            })
            ->groupBy('products.id', 'products.ten_san_pham')
            ->selectRaw('products.ten_san_pham as name, SUM(order_details.so_luong) as quantity, SUM(order_details.so_luong * order_details.gia) as revenue')
            ->orderByDesc('quantity')
            ->take(5)
            ->get()
            ->map(fn($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'revenue' => number_format($item->revenue, 0, ',', '.') . ' VNĐ'
            ])
            ->toArray();

        // Đơn hàng gần đây
        $recentOrders = Order::join('order_details', 'orders.id', '=', 'order_details.id_don_hang')
            ->join('products', 'order_details.id_san_pham', '=', 'products.id')
            ->where('orders.trang_thai', 'delivered')
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.ngay_dat_hang', [$startDate, $endDate]);
            })
            ->select('orders.ma_don_hang', 'orders.ho_ten_khach_hang', 'products.ten_san_pham', 'orders.tong_tien_hang', 'orders.ngay_dat_hang')
            ->orderByDesc('orders.ngay_dat_hang')
            ->take(3)
            ->get()
            ->map(fn($item) => [
                'ma_don_hang' => $item->ma_don_hang,
                'ho_ten_khach_hang' => $item->ho_ten_khach_hang,
                'ten_san_pham' => $item->ten_san_pham,
                'tong_tien_hang' => number_format($item->tong_tien_hang, 0, ',', '.') . ' VNĐ',
                'ngay_dat_hang' => Carbon::parse($item->ngay_dat_hang)->format('d/m/Y')
            ])
            ->toArray();

        return [
            'totalProducts' => $totalProducts,
            'revenue' => $revenue,
            'revenueDisplay' => $revenueDisplay,
            'newOrders' => $newOrders,
            'chartData' => $chartData,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
        ];
    }
}
