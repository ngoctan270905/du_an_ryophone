@extends('layouts.admin')

@section('content')
<div class="container mx-auto p-6">
    <!-- Bộ lọc ngày -->
    <div class="mb-6 bg-white rounded-lg shadow-lg p-6 flex flex-col md:flex-row md:items-center md:space-x-4 space-y-4 md:space-y-0">
        <div class="flex items-center space-x-4">
            <label for="startDate" class="text-lg font-semibold text-gray-800">Từ ngày:</label>
            <input type="date" id="startDate" class="border rounded p-2" max="{{ date('Y-m-d') }}" value="{{ $startDate ?? '' }}">
        </div>
        <div class="flex items-center space-x-4">
            <label for="endDate" class="text-lg font-semibold text-gray-800">Đến ngày:</label>
            <input type="date" id="endDate" class="border rounded p-2" max="{{ date('Y-m-d') }}" value="{{ $endDate ?? '' }}">
        </div>
        <div class="flex space-x-2">
            <button id="weekFilter" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Tuần này</button>
            <button id="monthFilter" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Tháng này</button>
            <button id="lastMonthFilter" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Tháng trước</button>
        </div>
    </div>

    <!-- Các thẻ thống kê -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Thẻ 1: Tổng số sản phẩm bán được -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex flex-col">
                <h2 class="text-xl font-semibold text-gray-800">Tổng sản phẩm bán</h2>
                <p id="totalProducts" class="text-2xl font-bold text-blue-600 mt-1">{{ $stats['totalProducts'] }}</p>
            </div>
        </div>

        <!-- Thẻ 2: Doanh thu -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex flex-col">
                <h2 class="text-xl font-semibold text-gray-800">Doanh thu</h2>
                <p id="revenue" class="text-2xl font-bold text-green-600 mt-1">{{ $stats['revenueDisplay'] }}</p>
            </div>
        </div>

        <!-- Thẻ 3: Đơn hàng mới -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex flex-col">
                <h2 class="text-xl font-semibold text-gray-800">Đơn hàng mới</h2>
                <p id="newOrders" class="text-2xl font-bold text-purple-600 mt-1">{{ $stats['newOrders'] }}</p>
            </div>
        </div>
    </div>

    <!-- Biểu đồ và bảng dữ liệu -->
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Biểu đồ -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-start">
                <i class="fas fa-chart-line text-lg text-gray-600 mr-2"></i>
                Doanh thu theo thời gian
            </h2>
            <div id="revenueChart" class="w-full h-64"></div>
        </div>

        <!-- Top 5 sản phẩm bán chạy -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-start">
                <i class="fas fa-star text-lg text-gray-600 mr-2"></i>
                Top 5 sản phẩm bán chạy
            </h2>
            <table class="w-full text-left">
                <thead>
                    <tr class="text-gray-600">
                        <th class="pb-3">STT</th>
                        <th class="pb-3">Tên sản phẩm</th>
                        <th class="pb-3">Số lượng</th>
                        <th class="pb-3">Doanh thu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stats['topProducts'] as $index => $product)
                        <tr class="border-t">
                            <td class="py-3">{{ $index + 1 }}</td>
                            <td>{{ $product['name'] }}</td>
                            <td>{{ $product['quantity'] }}</td>
                            <td>{{ $product['revenue'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bảng đơn hàng gần đây -->
    <div class="mt-6 bg-white rounded-lg shadow-lg p-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-start">
            <i class="fas fa-receipt text-lg text-gray-600 mr-2"></i>
            Đơn hàng gần đây
        </h2>
        <table class="w-full text-left">
            <thead>
                <tr class="text-gray-600">
                    <th class="pb-3">Mã đơn</th>
                    <th class="pb-3">Khách hàng</th>
                    <th class="pb-3">Sản phẩm</th>
                    <th class="pb-3">Số tiền</th>
                    <th class="pb-3">Ngày</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stats['recentOrders'] as $order)
                    <tr class="border-t">
                        <td class="py-3">{{ $order['ma_don_hang'] }}</td>
                        <td>{{ $order['ho_ten_khach_hang'] }}</td>
                        <td>{{ $order['ten_san_pham'] }}</td>
                        <td>{{ $order['tong_tien_hang'] }}</td>
                        <td>{{ $order['ngay_dat_hang'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Dữ liệu ban đầu từ PHP
    let stats = @json($stats);

    // Khởi tạo biểu đồ ApexCharts
    const options = {
        chart: {
            type: 'line',
            height: 256,
            toolbar: { show: false }
        },
        series: [{
            name: 'Doanh thu (VNĐ)',
            data: stats.chartData
        }],
        xaxis: {
            type: 'category'
        },
        yaxis: {
            labels: {
                formatter: function (value) {
                    return (value / 1000000) + 'M VNĐ';
                }
            }
        },
        colors: ['#2563eb'],
        dataLabels: { enabled: false },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        annotations: {
            points: [{
                x: stats.chartData[0]?.x || '',
                y: Math.max(...(stats.chartData.map(d => d.y) || [0])) * 1.1,
                marker: { size: 0 },
                label: {
                    text: `Tổng: ${stats.revenueDisplay}`,
                    offsetY: -20,
                    style: {
                        color: '#1f2937',
                        background: '#f3f4f6',
                        padding: { top: 4, right: 8, bottom: 4, left: 8 },
                        fontSize: '12px',
                        fontWeight: 600
                    }
                }
            }]
        }
    };
    const revenueChart = new ApexCharts(document.querySelector('#revenueChart'), options);
    revenueChart.render();

    // Lấy phần tử input và nút
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    const weekFilter = document.getElementById('weekFilter');
    const monthFilter = document.getElementById('monthFilter');
    const lastMonthFilter = document.getElementById('lastMonthFilter');

    // Hàm gọi AJAX để lấy dữ liệu mới
    function fetchStats(startDate, endDate) {
       fetch('{{ route("admin.dashboard.data") }}', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({ startDate, endDate })
})

        .then(response => response.json())
        .then(data => {
            stats = data;
            updateStats();
        })
        .catch(error => console.error('Error:', error));
    }

    // Hàm cập nhật thống kê và biểu đồ
    function updateStats() {
        document.getElementById('totalProducts').textContent = stats.totalProducts;
        document.getElementById('revenue').textContent = stats.revenueDisplay;
        document.getElementById('newOrders').textContent = stats.newOrders;

        revenueChart.updateSeries([{ data: stats.chartData }]);
        revenueChart.updateOptions({
            annotations: {
                points: [{
                    x: stats.chartData[0]?.x || '',
                    y: Math.max(...(stats.chartData.map(d => d.y) || [0])) * 1.1,
                    marker: { size: 0 },
                    label: {
                        text: `Tổng: ${stats.revenueDisplay}`,
                        offsetY: -20,
                        style: {
                            color: '#1f2937',
                            background: '#f3f4f6',
                            padding: { top: 4, right: 8, bottom: 4, left: 8 },
                            fontSize: '12px',
                            fontWeight: 600
                        }
                    }
                }]
            }
        });
    }

    // Hàm tính ngày tuần này
    function getThisWeek() {
        const end = new Date();
        const start = new Date(end);
        start.setDate(end.getDate() - 6);
        return {
            start: start.toISOString().split('T')[0],
            end: end.toISOString().split('T')[0]
        };
    }

    // Hàm tính tháng này
    function getThisMonth() {
        const end = new Date();
        const start = new Date(end.getFullYear(), end.getMonth(), 1);
        return {
            start: start.toISOString().split('T')[0],
            end: end.toISOString().split('T')[0]
        };
    }

    // Hàm tính tháng trước
    function getLastMonth() {
        const end = new Date();
        end.setMonth(end.getMonth() - 1);
        end.setDate(0);
        const start = new Date(end.getFullYear(), end.getMonth(), 1);
        return {
            start: start.toISOString().split('T')[0],
            end: end.toISOString().split('T')[0]
        };
    }

    // Sự kiện khi thay đổi ngày
    startDateInput.addEventListener('change', () => {
        if (startDateInput.value && endDateInput.value) {
            fetchStats(startDateInput.value, endDateInput.value);
        }
    });
    endDateInput.addEventListener('change', () => {
        if (startDateInput.value && endDateInput.value) {
            fetchStats(startDateInput.value, endDateInput.value);
        }
    });

    // Sự kiện nút lọc nhanh
    weekFilter.addEventListener('click', () => {
        const { start, end } = getThisWeek();
        startDateInput.value = start;
        endDateInput.value = end;
        fetchStats(start, end);
    });

    monthFilter.addEventListener('click', () => {
        const { start, end } = getThisMonth();
        startDateInput.value = start;
        endDateInput.value = end;
        fetchStats(start, end);
    });

    lastMonthFilter.addEventListener('click', () => {
        const { start, end } = getLastMonth();
        startDateInput.value = start;
        endDateInput.value = end;
        fetchStats(start, end);
    });
});
</script>
@endsection
