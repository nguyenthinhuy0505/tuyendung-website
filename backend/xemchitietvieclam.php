<?php
session_start();
require_once 'connect.php';

$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$job_id) {
    die("ID công việc không hợp lệ");
}

try {
    $stmt = $conn->prepare("
        SELECT vl.*, ct.ten_cong_ty, ct.dia_chi AS ct_dia_chi, ct.website, ct.logo_url
        FROM viec_lam vl
        JOIN cong_ty ct ON vl.cong_ty_id = ct.id
        WHERE vl.id = ?
    ");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    $job = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$job) {
        die("Không tìm thấy việc làm này");
    }
} catch (Exception $e) {
    die("Lỗi khi tải thông tin: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= htmlspecialchars($job['tieu_de']) ?> -
        <?= htmlspecialchars($job['ten_cong_ty']) ?>
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
   <style>
    :root {
    --primary: #4361ee;
    --primary-light: #eef2ff;
    --primary-dark: #3a56d4;
    --secondary: #3f37c9;
    --accent: #f72585;
    --accent-light: #fff0f6;
    --success: #4cc9f0;
    --light: #f8f9fa;
    --dark: #212529;
    --gray: #6c757d;
    --light-gray: #e9ecef;
    --border-radius: 12px;
    --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background-color: #f9fafc;
    color: var(--dark);
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

.container {
    max-width: 1200px;
    padding: 0 20px;
}

/* Job Header */
.job-header {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: white;
    padding: 3rem 2.5rem;
    border-radius: var(--border-radius);
    margin: 2rem 0;
    box-shadow: var(--box-shadow);
    position: relative;
    overflow: hidden;
}

.job-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 100%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 70%);
    transform: rotate(30deg);
}

.job-title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    position: relative;
    line-height: 1.3;
}

.company-info {
    display: flex;
    align-items: center;
    margin-bottom: 2rem;
    position: relative;
}

.company-logo {
    width: 80px;
    height: 80px;
    object-fit: contain;
    border-radius: 12px;
    border: 2px solid white;
    margin-right: 1.5rem;
    background-color: white;
    padding: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.company-name {
    font-size: 1.4rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.company-website {
    color: rgba(255, 255, 255, 0.85);
    font-size: 0.95rem;
    transition: var(--transition);
}

.company-website:hover {
    color: white;
    text-decoration: underline;
}

.salary-badge {
    background-color: rgba(255, 255, 255, 0.15);
    color: #ffde59;
    padding: 0.6rem 1.2rem;
    border-radius: 50px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    backdrop-filter: blur(5px);
}

.meta-info {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1rem;
    background: rgba(255, 255, 255, 0.1);
    padding: 0.6rem 1rem;
    border-radius: 8px;
    backdrop-filter: blur(5px);
}

.meta-item i {
    font-size: 1.2rem;
}
  .back-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--primary);
        margin: 1.5rem 0;
        transition: var(--transition);
        text-decoration: none;
        font-weight: 500;
    }

    .back-button:hover {
        color: var(--primary-dark);
        transform: translateX(-3px);
    }
/* Job Sections */
.job-section {
    background: white;
    border-radius: var(--border-radius);
    padding: 2.5rem;
    margin-bottom: 2rem;
    box-shadow: var(--box-shadow);
    border: 1px solid rgba(0, 0, 0, 0.03);
    transition: var(--transition);
}

.job-section:hover {
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.section-title {
    color: var(--primary);
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--light-gray);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.section-title i {
    font-size: 1.3rem;
}

.job-detail-list {
    padding-left: 0;
    list-style: none;
}

.job-detail-list li {
    margin-bottom: 1rem;
    position: relative;
    padding-left: 2rem;
    line-height: 1.7;
}

.job-detail-list li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0.7rem;
    width: 8px;
    height: 8px;
    background-color: var(--primary);
    border-radius: 50%;
}

.highlight-box {
    background: var(--primary-light);
    border-left: 4px solid var(--primary);
    padding: 2rem;
    border-radius: 8px;
    margin: 2.5rem 0;
}

/* Buttons */
.action-buttons {
    display: flex;
    gap: 1.5rem;
    margin: 2.5rem 0;
    flex-wrap: wrap;
}

.btn-apply {
    background: linear-gradient(to right, var(--accent), #ff3d8b);
    color: white;
    padding: 1rem 2.5rem;
    border-radius: 50px;
    font-weight: 600;
    border: none;
    box-shadow: 0 4px 15px rgba(248, 37, 133, 0.3);
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.05rem;
}

.btn-apply:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(248, 37, 133, 0.4);
    background: linear-gradient(to right, #ff3d8b, var(--accent));
    color: white;
}

.btn-save {
    background: white;
    color: var(--primary);
    padding: 1rem 2rem;
    border-radius: 50px;
    font-weight: 600;
    border: 1px solid var(--light-gray);
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.05rem;
}

.btn-save:hover {
    background: var(--light);
    border-color: var(--primary);
    color: var(--primary-dark);
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(67, 97, 238, 0.1);
}

.btn-save.saved {
    background: var(--primary-light);
    color: var(--primary-dark);
    border-color: var(--primary);
}

/* Related Jobs */
/* CSS cho phần việc làm liên quan */
.related-jobs {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 25px;
}


.related-job-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(67, 97, 238, 0.15);
    border-color: #4361ee;
}
/* CSS cập nhật */
.related-job-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    border: 1px solid #e0e0e0;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.related-job-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.view-detail-btn {
    margin-top: auto;
    align-self: flex-start;
    background: linear-gradient(to right, #4361ee, #3a56d4);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 15px;
}

.view-detail-btn:hover {
    background: linear-gradient(to right, #3a56d4, #2f46b9);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2);
}

.view-detail-btn i {
    font-size: 0.9em;
}

/* Cập nhật phần meta */
.related-job-meta {
    display: flex;
    gap: 15px;
    margin: 10px 0;
    flex-wrap: wrap;
}

.related-job-location {
    color: #6c757d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 5px;
}

.company-logo-small {
    width: 50px;
    height: 50px;
    object-fit: contain;
    border-radius: 8px;
    border: 1px solid #f0f0f0;
    margin-bottom: 15px;
    background: white;
    padding: 5px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.related-job-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 8px;
    line-height: 1.4;
    transition: color 0.3s ease;
}

.related-job-card:hover .related-job-title {
    color: #4361ee;
}

.related-job-company {
    color: #6c757d;
    font-size: 0.95rem;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.related-job-company:before {
    content: "🏢";
    font-size: 0.9em;
}

.related-job-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin: 15px 0;
}

.related-job-salary {
    background: #f8f9fa;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #e67e22;
    font-weight: 500;
}

.related-job-salary i {
    color: #f39c12;
}

.related-job-deadline {
    font-size: 0.85rem;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 15px;
    padding-top: 12px;
    border-top: 1px dashed #eee;
}

.related-job-deadline i {
    color: #95a5a6;
}

.no-related-jobs {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px 20px;
    background: #f8f9fa;
    border-radius: 12px;
    color: #7f8c8d;
}

.no-related-jobs i {
    font-size: 2rem;
    margin-bottom: 15px;
    color: #bdc3c7;
}

.no-related-jobs p {
    margin: 0;
    font-size: 1rem;
}

/* Hiệu ứng ribbon cho công việc mới */
.new-ribbon {
    position: absolute;
    top: 10px;
    right: -25px;
    background: #f72585;
    color: white;
    padding: 3px 30px;
    font-size: 0.7rem;
    font-weight: bold;
    transform: rotate(45deg);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

/* Responsive */
@media (max-width: 768px) {
    .related-jobs {
        grid-template-columns: 1fr;
    }
    
    .related-job-card {
        padding: 18px;
    }
}
/* Back button */
.back-button {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--primary);
    padding: 0.6rem 1.2rem;
    border-radius: 50px;
    font-weight: 500;
    text-decoration: none;
    transition: var(--transition);
    background-color: var(--primary-light);
    border: 1px solid rgba(67, 97, 238, 0.2);
    box-shadow: 0 2px 8px rgba(67, 97, 238, 0.08);
    margin: 1.5rem 0;
}

.back-button:hover {
    background-color: rgba(67, 97, 238, 0.1);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(67, 97, 238, 0.12);
    color: var(--primary-dark);
}

.back-button i {
    font-size: 0.9rem;
    transition: var(--transition);
}

.back-button:hover i {
    transform: translateX(-3px);
}

/* Phiên bản mobile */
@media (max-width: 768px) {
    .back-button {
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
    }
}
/* Responsive */
@media (max-width: 992px) {
    .job-title {
        font-size: 1.8rem;
    }
    
    .company-logo {
        width: 70px;
        height: 70px;
    }
}

@media (max-width: 768px) {
    .job-header {
        padding: 2rem 1.5rem;
        margin: 1rem 0;
    }
    
    .job-title {
        font-size: 1.6rem;
    }
    
    .company-logo {
        width: 60px;
        height: 60px;
        margin-right: 1rem;
    }
    
    .company-name {
        font-size: 1.2rem;
    }
    
    .meta-item {
        padding: 0.5rem 0.8rem;
        font-size: 0.9rem;
    }
    
    .job-section {
        padding: 1.75rem;
    }
    
    .section-title {
        font-size: 1.3rem;
    }
    
    .action-buttons {
        gap: 1rem;
    }
    
    .btn-apply,
    .btn-save {
        padding: 0.9rem 1.8rem;
        font-size: 1rem;
    }
}

@media (max-width: 576px) {
    .job-header {
        padding: 1.5rem;
    }
    
    .job-title {
        font-size: 1.4rem;
    }
    
    .company-info {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .company-logo {
        margin-bottom: 1rem;
    }
    
    .meta-info {
        gap: 0.8rem;
    }
    
    .meta-item {
        width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 1rem;
    }
    
    .btn-apply,
    .btn-save {
        width: 100%;
        justify-content: center;
    }
    
    .related-jobs {
        grid-template-columns: 1fr;
    }
}
   </style>
</head>

<body>
 
    <div class="container py-4">
          <a href="javascript:history.back()" class="back-button">
    <i class="bi bi-arrow-left"></i> Quay lại
</a>
        <!-- Header -->
        <div class="job-header">
            <h1 class="job-title">
                <?= htmlspecialchars($job['tieu_de']) ?>
            </h1>

            <div class="company-info">
                <?php if (!empty($job['logo_url'])): ?>
                <img src="<?= htmlspecialchars($job['logo_url']) ?>" class="company-logo" alt="Logo công ty">
                <?php else: ?>
                <img src="assets/default-company.png" class="company-logo" alt="Logo mặc định">
                <?php endif; ?>
                <div>
                    <div class="company-name">
                        <?= htmlspecialchars($job['ten_cong_ty']) ?>
                    </div>
                    <?php if (!empty($job['website'])): ?>
                    <a href="<?= htmlspecialchars($job['website']) ?>" target="_blank"
                        class="company-website text-decoration-none">
                        <i class="bi bi-globe"></i>
                        <?= htmlspecialchars($job['website']) ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($job['muc_luong'])): ?>
            <div class="salary-badge">
                <i class="bi bi-cash-stack"></i>
                <?= htmlspecialchars($job['muc_luong']) ?>
            </div>
            <?php endif; ?>

            <div class="meta-info">
                <?php if (!empty($job['dia_diem'])): ?>
                <div class="meta-item">
                    <i class="bi bi-geo-alt"></i>
                    <span>
                        <?= htmlspecialchars($job['dia_diem']) ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['kinh_nghiem'])): ?>
                <div class="meta-item">
                    <i class="bi bi-person-badge"></i>
                    <span>
                        <?= htmlspecialchars($job['kinh_nghiem']) ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['loai_viec_lam'])): ?>
                <div class="meta-item">
                    <i class="bi bi-clock"></i>
                    <span>
                        <?= htmlspecialchars($job['loai_viec_lam']) ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['han_nop'])): ?>
                <div class="meta-item">
                    <i class="bi bi-calendar-check"></i>
                    <span>Hạn nộp:
                        <?= date('d/m/Y', strtotime($job['han_nop'])) ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
 
            <div class="d-flex gap-3">
                <a href="ungtuyen.php?id=<?= htmlspecialchars($job['id'] ?? '') ?>" class="btn btn-apply">
                    <i class="bi bi-send"></i> Ứng tuyển ngay
                </a>
                <button class="btn btn-save">
                    <i class="bi bi-bookmark"></i> Lưu tin
                </button>
            </div>
        </div>

        <!-- Chi tiết công việc -->
        <div class="job-section">
            <h3 class="section-title">
                <i class="bi bi-file-text"></i> Mô tả công việc
            </h3>
            <?php if (!empty($job['mo_ta'])): ?>
            <ul class="job-detail-list">
                <?php foreach (explode("\n", $job['mo_ta']) as $item): ?>
                <?php if (trim($item)): ?>
                <li>
                    <?= htmlspecialchars(trim($item)) ?>
                </li>
                <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p class="text-muted">Chưa có mô tả công việc</p>
            <?php endif; ?>
        </div>

        <!-- Yêu cầu công việc -->
        <div class="job-section">
            <h3 class="section-title">
                <i class="bi bi-list-check"></i> Yêu cầu công việc
            </h3>
            <?php if (!empty($job['yeu_cau'])): ?>
            <ul class="job-detail-list">
                <?php foreach (explode("\n", $job['yeu_cau']) as $item): ?>
                <?php if (trim($item)): ?>
                <li>
                    <?= htmlspecialchars(trim($item)) ?>
                </li>
                <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p class="text-muted">Chưa có thông tin yêu cầu</p>
            <?php endif; ?>
        </div>

        <!-- Quyền lợi -->
        <div class="job-section">
            <h3 class="section-title">
                <i class="bi bi-gift"></i> Quyền lợi
            </h3>
            <?php if (!empty($job['quyen_loi'])): ?>
            <ul class="job-detail-list">
                <?php foreach (explode("\n", $job['quyen_loi']) as $item): ?>
                <?php if (trim($item)): ?>
                <li>
                    <?= htmlspecialchars(trim($item)) ?>
                </li>
                <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p class="text-muted">Chưa có thông tin quyền lợi</p>
            <?php endif; ?>
        </div>

        <!-- Thông tin khác -->
        <div class="job-section">
            <h3 class="section-title">
                <i class="bi bi-info-circle"></i> Thông tin khác
            </h3>
            <div class="row">
                <div class="col-md-6">
                    <p><strong><i class="bi bi-geo-alt-fill text-primary"></i> Địa điểm làm việc:</strong>
                        <?= !empty($job['dia_diem']) ? htmlspecialchars($job['dia_diem']) : 'Chưa cập nhật' ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p><strong><i class="bi bi-clock-fill text-primary"></i> Loại công việc:</strong>
                        <?= !empty($job['loai_viec_lam']) ? htmlspecialchars($job['loai_viec_lam']) : 'Chưa cập nhật' ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p><strong><i class="bi bi-calendar-check-fill text-primary"></i> Ngày đăng:</strong>
                        <?= date('d/m/Y', strtotime($job['ngay_dang'])) ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p><strong><i class="bi bi-calendar-x-fill text-primary"></i> Hạn nộp hồ sơ:</strong>
                        <?= !empty($job['han_nop']) ? date('d/m/Y', strtotime($job['han_nop'])) : 'Không giới hạn' ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Cách thức ứng tuyển -->
  <div class="d-flex gap-3">
    <a href="<?= isset($_SESSION['user']) ? 'ungtuyen.php?id='.$job['id'] : 'dangnhap.php?redirect='.urlencode('chi-tiet-viec-lam.php?id='.$job['id']) ?>" 
       class="btn btn-apply">
        <i class="bi bi-send"></i> Ứng tuyển ngay
    </a>
    <button class="btn btn-save">
        <i class="bi bi-bookmark"></i> Lưu tin
    </button>
</div>
<div class="job-section">
    <h3 class="section-title"><i class="bi bi-briefcase"></i> Việc làm liên quan</h3>
    <div class="related-jobs">
        <?php
        try {
            // Truy vấn với điều kiện trạng thái chính xác
            $sql_related = "SELECT vl.id, vl.tieu_de, vl.muc_luong, vl.dia_diem, vl.han_nop, ct.ten_cong_ty, ct.logo_url
            FROM viec_lam vl
            JOIN cong_ty ct ON vl.cong_ty_id = ct.id
            WHERE vl.id != ? 
            AND vl.trang_thai = 'đã duyệt'
            AND vl.cong_ty_id = ?
            ORDER BY vl.ngay_dang DESC
            LIMIT 4";

$stmt_related = $conn->prepare($sql_related);
if ($stmt_related === false) {
    die("Lỗi chuẩn bị truy vấn: " . $conn->error);
}

// Chỉ bind 2 tham số
$success = $stmt_related->bind_param("ii", $job['id'], $job['cong_ty_id']);
if (!$success) {
    die("Lỗi bind tham số: " . $stmt_related->error);
}

if (!$stmt_related->execute()) {
    die("Lỗi thực thi: " . $stmt_related->error);
}

            $result_related = $stmt_related->get_result();

           if ($result_related->num_rows > 0) {
    while ($row = $result_related->fetch_assoc()) {
        echo '
        <div class="related-job-card">
            '.(!empty($row['logo_url']) ? '<img src="'.htmlspecialchars($row['logo_url']).'" class="company-logo-small">' : '').'
            
            <div class="related-job-content">
                <div class="related-job-title">'.htmlspecialchars($row['tieu_de']).'</div>
                <div class="related-job-company">'.htmlspecialchars($row['ten_cong_ty']).'</div>
                
                <div class="related-job-meta">
                    <div class="related-job-salary">
                        <i class="bi bi-cash-coin"></i> '.htmlspecialchars($row['muc_luong'] ?? 'Thương lượng').'
                    </div>
                    <div class="related-job-location">
                        <i class="bi bi-geo-alt"></i> '.htmlspecialchars($row['dia_diem']).'
                    </div>
                </div>
                
                <div class="related-job-deadline">
                    <i class="bi bi-clock"></i> Hạn nộp: '.date('d/m/Y', strtotime($row['han_nop'])).'
                </div>
                
                <button onclick="window.location.href=\'xemchitietvieclam.php?id='.$row['id'].'\'" 
                        class="view-detail-btn">
                    <i class="bi bi-eye"></i> Xem chi tiết
                </button>
            </div>
        </div>';
    }
} else {
                // Debug: Kiểm tra có bản ghi nào thỏa điều kiện không
                $check_sql = "SELECT COUNT(*) as total FROM viec_lam WHERE trang_thai COLLATE utf8mb4_unicode_ci = 'đã duyệt'";
                $count = $conn->query($check_sql)->fetch_assoc()['total'];
                error_log("Total approved jobs: $count");
                
                echo '<div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Hiện không có việc làm liên quan
                      </div>';
            }
            
            $stmt_related->close();
        } catch (Exception $e) {
            error_log("Lỗi việc làm liên quan: " . $e->getMessage());
            echo '<div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> Lỗi hệ thống khi tải việc làm liên quan
                  </div>';
        }
        ?>
    </div>
</div>
</div>
</div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Xử lý nút ứng tuyển
        document.querySelectorAll('.btn-apply').forEach(btn => {
            btn.addEventListener('click', function () {
                // Hiển thị form ứng tuyển
                alert('Chức năng ứng tuyển sẽ được thực hiện ở đây');
                // Có thể mở modal hoặc chuyển hướng đến trang ứng tuyển
            });
        });

        // Xử lý nút lưu tin
        document.querySelectorAll('.btn-save').forEach(btn => {
            btn.addEventListener('click', function () {
                this.innerHTML = '<i class="bi bi-bookmark-check"></i> Đã lưu';
                this.classList.remove('btn-save');
                this.classList.add('btn-success');
                alert('Tin tuyển dụng đã được lưu vào mục yêu thích của bạn');
            });
        });
    </script>
</body>

</html>