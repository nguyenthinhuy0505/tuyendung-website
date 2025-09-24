<?php
session_start();
require_once 'connect.php';

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get total candidates
$sql_total = "SELECT COUNT(*) as total FROM ung_tuyen";
$result_total = $conn->query($sql_total);
$total_candidates = $result_total->fetch_assoc()['total'];

// Get today's candidates
$sql_today = "SELECT COUNT(*) as today FROM ung_tuyen WHERE DATE(ngay_ung_tuyen) = CURDATE()";
$result_today = $conn->query($sql_today);
$today_candidates = $result_today->fetch_assoc()['today'];

// Get quality rate (only actual data from database)
$sql_quality = "SELECT 
                (COUNT(CASE WHEN link_CV IS NOT NULL AND link_CV != '' THEN 1 END) / COUNT(*)) * 100 as quality_rate 
                FROM ung_tuyen";
$result_quality = $conn->query($sql_quality);
$quality_rate = round($result_quality->fetch_assoc()['quality_rate'], 1);

// Calculate month-over-month change for total candidates (actual data)
$sql_last_month = "SELECT COUNT(*) as last_month FROM ung_tuyen 
                  WHERE ngay_ung_tuyen BETWEEN DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$result_last_month = $conn->query($sql_last_month);
$last_month_count = $result_last_month->fetch_assoc()['last_month'];
$total_change = $last_month_count > 0 ? 
                round((($total_candidates - $last_month_count) / $last_month_count * 100), 0) : 0;

// Calculate day-over-day change for today's candidates (actual data)
$sql_yesterday = "SELECT COUNT(*) as yesterday FROM ung_tuyen WHERE DATE(ngay_ung_tuyen) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
$result_yesterday = $conn->query($sql_yesterday);
$yesterday_count = $result_yesterday->fetch_assoc()['yesterday'];
$today_change = $yesterday_count > 0 ? 
               round((($today_candidates - $yesterday_count) / $yesterday_count * 100), 0) : 0;

// Calculate quality rate change (actual data)
$sql_last_month_quality = "SELECT 
                          (COUNT(CASE WHEN link_CV IS NOT NULL AND link_CV != '' THEN 1 END) / COUNT(*)) * 100 as quality_rate 
                          FROM ung_tuyen
                          WHERE ngay_ung_tuyen BETWEEN DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$result_last_month_quality = $conn->query($sql_last_month_quality);
$last_month_quality = $result_last_month_quality->fetch_assoc()['quality_rate'];
$quality_change = $last_month_quality > 0 ? 
                 round(($quality_rate - $last_month_quality), 0) : 0;

// Get data for chart
$sql_chart = "SELECT 
              DATE(ngay_ung_tuyen) as date, 
              COUNT(*) as count 
              FROM ung_tuyen 
              WHERE DATE(ngay_ung_tuyen) BETWEEN '$start_date' AND '$end_date'
              GROUP BY DATE(ngay_ung_tuyen)
              ORDER BY DATE(ngay_ung_tuyen)";
$result_chart = $conn->query($sql_chart);

$chart_labels = [];
$chart_data = [];

while($row = $result_chart->fetch_assoc()) {
    $chart_labels[] = date('d/m', strtotime($row['date']));
    $chart_data[] = $row['count'];
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê ứng viên ứng tuyển</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
   <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            padding: 20px;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-top: 100px;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #6b73ff 0%, #000dff 100%);
            color: white;
            padding: 24px 32px;
        }

        .dashboard-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .dashboard-header p {
            opacity: 0.9;
            font-size: 16px;
        }

        .dashboard-content {
            padding: 32px;
        }

        .chart-container {
            margin-bottom: 40px;
        }

        .chart-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #2c3e50;
            display: flex;
            align-items: center;
        }

        .chart-title i {
            margin-right: 12px;
            color: #6b73ff;
        }

        .chart-wrapper {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            height: 400px;
            position: relative;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .stat-card h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 12px;
            font-weight: 500;
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .stat-card .change {
            font-size: 14px;
            display: flex;
            align-items: center;
        }

        .stat-card .change.up {
            color: #2ecc71;
        }

        .stat-card .change.down {
            color: #e74c3c;
        }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-group {
            display: flex;
            align-items: center;
        }

        .filter-group label {
            margin-right: 10px;
            font-size: 14px;
            color: #7f8c8d;
        }

        select, input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            font-size: 14px;
        }

        .date-range {
            display: flex;
            align-items: center;
        }

        .date-range span {
            margin: 0 10px;
            color: #7f8c8d;
        }

        .btn {
            padding: 8px 16px;
            background: #6b73ff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #5a62e0;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-group {
                margin-bottom: 10px;
                width: 100%;
            }
            
            .date-range {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Thống kê ứng viên ứng tuyển</h1>
            <p>Phân tích số lượng ứng viên tham gia ứng tuyển theo thời gian</p>
        </div>
        
        <div class="dashboard-content">
            <form method="GET" class="filter-bar">
                <div class="filter-group">
                    <label>Loại biểu đồ:</label>
                    <select id="chart-type" name="chart_type">
                        <option value="line">Đường</option>
                        <option value="bar">Cột</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Khoảng thời gian:</label>
                    <div class="date-range">
                        <input type="date" id="start-date" name="start_date" value="<?php echo $start_date; ?>">
                        <span>đến</span>
                        <input type="date" id="end-date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn" id="apply-filter">Áp dụng</button>
            </form>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Tổng số ứng viên</h3>
                    <div class="value" id="total-candidates"><?php echo number_format($total_candidates); ?></div>
                    <div class="change <?php echo $total_change >= 0 ? 'up' : 'down'; ?>">
                        <i class="arrow"><?php echo $total_change >= 0 ? '↑' : '↓'; ?></i> 
                        <?php echo abs($total_change); ?>% so với tháng trước
                    </div>
                </div>
                
                <div class="stat-card">
                    <h3>Ứng viên mới hôm nay</h3>
                    <div class="value" id="today-candidates"><?php echo $today_candidates; ?></div>
                    <div class="change <?php echo $today_change >= 0 ? 'up' : 'down'; ?>">
                        <i class="arrow"><?php echo $today_change >= 0 ? '↑' : '↓'; ?></i> 
                        <?php echo abs($today_change); ?>% so với hôm qua
                    </div>
                </div>
                
                <div class="stat-card">
                    <h3>Tỷ lệ ứng viên chất lượng</h3>
                    <div class="value" id="quality-rate"><?php echo $quality_rate; ?>%</div>
                    <div class="change <?php echo $quality_change >= 0 ? 'up' : 'down'; ?>">
                        <i class="arrow"><?php echo $quality_change >= 0 ? '↑' : '↓'; ?></i> 
                        <?php echo abs($quality_change); ?>% so với tháng trước
                    </div>
                </div>
            </div>
            
            <div class="chart-container">
                <h2 class="chart-title">
                    <i>📈</i> Số lượng ứng viên ứng tuyển theo ngày
                </h2>
                <div class="chart-wrapper">
                    <canvas id="applicants-chart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart data from PHP
        const chartData = {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Số lượng ứng viên',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: 'rgba(107, 115, 255, 0.2)',
                borderColor: 'rgba(107, 115, 255, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        };

        // Initialize chart
        const ctx = document.getElementById('applicants-chart').getContext('2d');
        let applicantsChart = new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Số lượng ứng viên'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Ngày'
                        }
                    }
                }
            }
        });

        // Handle chart type change
        document.getElementById('chart-type').addEventListener('change', function() {
            applicantsChart.destroy();
            applicantsChart = new Chart(ctx, {
                type: this.value,
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Số lượng ứng viên'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Ngày'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>