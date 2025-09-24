<?php
session_start();
require_once 'connect.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'nha_tuyen_dung') {
    header("Location: dangnhap.php?redirect=ung_vien_da_luu.php");
    exit();
}

// Xử lý các action POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Nhận dữ liệu đầu vào
    $input = file_get_contents('php://input');
    $data = json_decode($input, true) ?: $_POST;

    if (empty($data['action'])) {
        echo json_encode(['success' => false, 'message' => 'Thiếu action']);
        exit();
    }

    switch ($data['action']) {
        case 'unsave_candidate':
            if (empty($data['ho_so_id'])) {
                echo json_encode(['success' => false, 'message' => 'Thiếu thông tin ứng viên']);
                exit();
            }

            $stmt = $conn->prepare("DELETE FROM luu_ung_vien WHERE nha_tuyen_dung_id = ? AND ho_so_id = ?");
            $stmt->bind_param("ii", $_SESSION['user_id'], $data['ho_so_id']);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Đã bỏ lưu ứng viên']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa dữ liệu']);
            }
            exit();

        case 'send_contact':
            if (
                empty($data['ho_so_id']) || 
                empty($data['tieu_de']) || 
                empty($data['noi_dung']) || 
                empty($data['duong_dan'])
            ) {
                echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin']);
                exit();
            }

            $hoSoId = (int)$data['ho_so_id'];

            // Lấy thông tin ứng viên
            $stmt = $conn->prepare("
                SELECT 
                    hs.nguoi_dung_id, 
                    hs.ho_ten, 
                    hs.email, 
                    hs.so_dien_thoai,
                    hs.dia_chi
                FROM ho_so hs
                JOIN nguoi_dung nd ON hs.nguoi_dung_id = nd.id
                WHERE hs.id = ?
            ");
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn: ' . $conn->error]);
                exit();
            }

            $stmt->bind_param("i", $hoSoId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Hồ sơ ứng viên không tồn tại']);
                exit();
            }

            $candidate = $result->fetch_assoc();
            $nguoiDungId = $candidate['nguoi_dung_id'];

            // Xử lý đường dẫn Google Maps
            $googleMapsLink = trim($data['duong_dan']);
            if (!preg_match('/^(https?:\/\/)?(www\.)?(google\.[a-z]+\/maps|maps\.app\.goo\.gl|goo\.gl\/maps)/i', $googleMapsLink)) {
                $googleMapsLink = 'https://www.google.com/maps/search/' . urlencode($googleMapsLink);
            }

            // Chuẩn bị nội dung thông báo
            $fullContent = '
            <div style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto;">
                <div style="border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-bottom: 20px;">
                    <h2 style="color: #2c3e50; margin: 0;">Kính gửi Anh/Chị '.$candidate['ho_ten'].',</h2>
                </div>
                
                <div style="margin-bottom: 25px;">
                    '.nl2br(htmlspecialchars($data['noi_dung'])).'
                </div>
                
                <div style="background-color: #f8f9fa; padding: 15px; border-left: 4px solid #3498db; margin-bottom: 25px;">
                    <h3 style="color: #2c3e50; margin-top: 0; margin-bottom: 15px;">Thông tin liên hệ:</h3>
                    
                    <p style="margin: 8px 0;">
                        <strong style="display: inline-block; width: 80px;">Địa chỉ:</strong>
                        '.htmlspecialchars($candidate['dia_chi']).'
                    </p>
                    
                    <p style="margin: 8px 0;">
                        <strong style="display: inline-block; width: 80px;">Bản đồ:</strong>
                        <a href="'.$googleMapsLink.'" target="_blank" style="color: #3498db; text-decoration: none;">
                            <i class="fas fa-map-marker-alt"></i> Xem vị trí trên bản đồ
                        </a>
                    </p>
                    
                    <p style="margin: 8px 0;">
                        <strong style="display: inline-block; width: 80px;">SĐT:</strong>
                        <a href="tel:'.$candidate['so_dien_thoai'].'" style="color: #e74c3c; text-decoration: none; font-weight: bold;">
                            '.$candidate['so_dien_thoai'].'
                        </a>
                    </p>
                </div>
                
                <div style="text-align: right; font-style: italic; color: #7f8c8d; border-top: 1px solid #eee; padding-top: 15px;">
                    Trân trọng,<br>
                    <strong>Phòng Nhân sự</strong>
                </div>
            </div>';

            // Thêm thông báo vào DB
            $insertSql = "INSERT INTO thong_bao 
                         (nguoi_dung_id, tieu_de, noi_dung, duong_dan, trang_thai, ngay_tao) 
                         VALUES (?, ?, ?, ?, 'chưa đọc', NOW())";
            $stmt = $conn->prepare($insertSql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Lỗi chuẩn bị câu lệnh: ' . $conn->error]);
                exit();
            }

            $stmt->bind_param("isss", $nguoiDungId, $data['tieu_de'], $fullContent, $googleMapsLink);

            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Đã gửi thông báo đến ứng viên thành công'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Lỗi khi lưu thông báo: ' . $stmt->error]);
            }
            exit();
    }
}

// Lấy danh sách ứng viên đã lưu
$candidates = [];
try {
    $stmt = $conn->prepare("
        SELECT hs.id AS ho_so_id, 
               hs.ho_ten, 
               hs.anh_dai_dien, 
               hs.so_dien_thoai,
               hs.email,
               hs.dia_chi,
               (SELECT ut.link_CV FROM ung_tuyen ut 
                WHERE ut.ho_so_id = hs.id 
                ORDER BY ut.ngay_ung_tuyen DESC LIMIT 1) AS link_CV,
               luv.ngay_luu, 
               luv.ghi_chu
        FROM luu_ung_vien luv
        JOIN ho_so hs ON luv.ho_so_id = hs.id
        WHERE luv.nha_tuyen_dung_id = ?
        ORDER BY luv.ngay_luu DESC
    ");

    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch(Exception $e) {
    error_log('Lỗi khi lấy danh sách ứng viên: ' . $e->getMessage());
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ứng viên đã lưu | JobsIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        /* Giữ nguyên phần CSS như cũ */
        .candidate-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            overflow: hidden;
            height: 100%;
            background: white;
            position: relative;
        }

        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }

        .candidate-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(to bottom, #4361ee, #3a0ca3);
        }

        .candidate-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
        }

        .candidate-name {
            font-weight: 600;
            color: #2b2d42;
            margin-bottom: 0.25rem;
        }

        .save-date {
            font-size: 13px;
            color: #6c757d;
        }

        .contact-btn {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .contact-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
        }

        .unsave-btn {
            background: white;
            color: #dc3545;
            border: 1px solid #dc3545;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .unsave-btn:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        .note-box {
            background: #f8f9fa;
            border-left: 3px solid #4361ee;
            border-radius: 8px;
            padding: 12px;
        }

        .note-title {
            font-weight: 600;
            font-size: 14px;
            color: #4361ee;
            margin-bottom: 6px;
        }

        .note-content {
            font-size: 13px;
            color: #495057;
            line-height: 1.5;
        }

        .contact-modal .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
        }

        .contact-modal .modal-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 16px 24px;
            border-bottom: none;
        }

        .contact-modal .modal-title {
            font-weight: 600;
        }

        .contact-modal .modal-body {
            padding: 24px;
        }

        .contact-modal .form-label {
            font-weight: 500;
            color: #2b2d42;
            margin-bottom: 8px;
        }

        .contact-modal .form-control {
            border-radius: 8px;
            padding: 10px 14px;
            border: 1px solid #e9ecef;
            transition: all 0.3s;
        }

        .contact-modal .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .contact-modal textarea.form-control {
            min-height: 150px;
        }

        .contact-modal .modal-footer {
            border-top: none;
            padding: 16px 24px;
            background: #f8f9fa;
        }

        .empty-state {
            padding: 3rem;
            text-align: center;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .empty-state i {
            font-size: 4rem;
            color: #adb5bd;
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .empty-state h4 {
            color: #2b2d42;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6c757d;
            margin-bottom: 1.5rem;
        }

        .modal-content .form-control[readonly] {
            background-color: #f8f9fa !important;
            border: 1px solid #dee2e6;
            color: #495057;
        }

        .map-preview {
            height: 200px;
            margin-top: 15px;
            border-radius: 8px;
            overflow: hidden;
            display: none;
        }

        .map-preview iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold">
                <i class="fas fa-bookmark me-2 text-primary"></i> Ứng viên đã lưu
                <span class="badge bg-primary ms-2">
                    <?= count($candidates) ?>
                </span>
            </h4>
        </div>

        <?php if (!empty($candidates)): ?>
        <div class="row g-4">
            <?php foreach ($candidates as $c): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card candidate-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center">
                                <img src="<?= !empty($c['anh_dai_dien']) ? htmlspecialchars($c['anh_dai_dien']) : 
                                    'https://ui-avatars.com/api/?name='.urlencode($c['ho_ten']).'&background=random' ?>"
                                    class="candidate-avatar me-3" alt="Avatar">
                                <div>
                                    <h5 class="mb-1 fw-bold">
                                        <?= htmlspecialchars($c['ho_ten']) ?>
                                    </h5>
                                    <?php if (!empty($c['dia_chi'])): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?= htmlspecialchars($c['dia_chi']) ?>
                                    </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-calendar-alt me-1"></i>
                                <?= date('d/m/Y', strtotime($c['ngay_luu'])) ?>
                            </small>
                        </div>

                        <?php if (!empty($c['so_dien_thoai'])): ?>
                        <div class="mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-phone me-2 text-muted"></i>
                                <a href="tel:<?= htmlspecialchars($c['so_dien_thoai']) ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($c['so_dien_thoai']) ?>
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($c['email'])): ?>
                        <div class="mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-envelope me-2 text-muted"></i>
                                <a href="mailto:<?= htmlspecialchars($c['email']) ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($c['email']) ?>
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($c['ghi_chu'])): ?>
                        <div class="note-box p-3 mb-3 rounded">
                            <h6 class="mb-1 fw-bold"><i class="fas fa-sticky-note me-1"></i> Ghi chú:</h6>
                            <p class="mb-0 small">
                                <?= htmlspecialchars($c['ghi_chu']) ?>
                            </p>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-auto">
                            <?php if (!empty($c['link_CV'])): ?>
                            <a href="<?= htmlspecialchars($c['link_CV']) ?>" target="_blank"
                                class="btn btn-outline-primary action-btn" title="Xem CV của ứng viên">
                                <i class="fas fa-file-pdf me-1"></i> Xem CV
                            </a>
                            <?php endif; ?>

                            <button class="btn contact-btn" data-bs-toggle="modal" data-bs-target="#contactModal"
                                data-id="<?= $c['ho_so_id'] ?>" data-name="<?= htmlspecialchars($c['ho_ten']) ?>"
                                data-phone="<?= htmlspecialchars($c['so_dien_thoai'] ?? '') ?>"
                                data-email="<?= htmlspecialchars($c['email'] ?? '') ?>"
                                data-address="<?= htmlspecialchars($c['dia_chi'] ?? '') ?>">

                                <i class="fas fa-envelope me-1"></i> Liên hệ
                            </button>

                            <button class="btn unsave-btn action-btn" data-ho-so-id="<?= $c['ho_so_id'] ?>">
                                <i class="fas fa-trash-alt me-1"></i> Bỏ lưu
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state text-center py-5 bg-white rounded shadow-sm">
            <i class="fas fa-bookmark fa-4x text-muted mb-3"></i>
            <h4 class="mb-3 fw-bold">Bạn chưa lưu ứng viên nào</h4>
            <p class="text-muted">Khi bạn lưu ứng viên, họ sẽ xuất hiện tại đây</p>
            <a href="tim_ung_vien.php" class="btn btn-primary mt-3">
                <i class="fas fa-search me-1"></i> Tìm ứng viên ngay
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal Liên hệ -->
    <div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-envelope me-2"></i> Gửi thông báo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <form id="contactForm" autocomplete="off">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Người nhận</label>
                                <input type="text" class="form-control" id="modalRecipient" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Số điện thoại</label>
                                <input type="text" class="form-control" id="modalPhone" readonly>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email</label>
                                <input type="text" class="form-control" id="modalEmail" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Địa chỉ</label>
                                <input type="text" class="form-control" id="modalAddress" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Tiêu đề <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="tieu_de" required
                                placeholder="Ví dụ: Mời phỏng vấn tại [Tên công ty của bạn]">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nội dung <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="noi_dung" rows="6" required
                                placeholder="Nhập nội dung thông báo...&#10;&#10;Ví dụ:&#10;Kính mời bạn đến phỏng vấn vào [thời gian]&#10;Địa chỉ: [địa chỉ chi tiết]&#10;Liên hệ: [số điện thoại người phụ trách]"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Đường dẫn bản đồ <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="url" class="form-control" name="duong_dan" required
                                    placeholder="https://maps.google.com/..." pattern="https?://.+"
                                    title="Vui lòng nhập URL hợp lệ (bắt đầu bằng http:// hoặc https://)">
                                <button class="btn btn-outline-secondary" type="button" id="btnCheckMap">
                                    <i class="fas fa-map-marked-alt"></i> Kiểm tra
                                </button>
                            </div>
                            <small class="text-muted">Dán link Google Maps hoặc địa chỉ công ty</small>
                            <div id="mapPreview" class="map-preview">
                                <iframe src="" width="100%" height="200" style="border:0;" allowfullscreen=""
                                    loading="lazy"></iframe>
                            </div>
                        </div>

                        <input type="hidden" name="action" value="send_contact">
                        <input type="hidden" name="ho_so_id" id="modalHoSoId">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Hủy bỏ
                        </button>
                        <button type="submit" class="btn btn-primary" id="btnSubmit">
                            <i class="fas fa-paper-plane me-1"></i> Gửi thông báo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function () {
            // Khởi tạo modal

            // Xử lý khi modal hiển thị
            const contactModal = new bootstrap.Modal('#contactModal');
            $(document).on('click', '.contact-btn', function () {
                const button = $(this);
                $('#modalHoSoId').val(button.data('id'));
                $('#modalRecipient').val(button.data('name'));
                $('#modalPhone').val(button.data('phone') || 'Chưa cập nhật');
                $('#modalEmail').val(button.data('email') || 'Chưa cập nhật');
                $('#modalAddress').val(button.data('address') || 'Chưa cập nhật');


                // Hiển thị modal thủ công nếu cần
                $('#contactModal').modal('show');
            });

            // Kiểm tra link bản đồ
            $('#btnCheckMap').click(function () {
                let mapUrl = $('input[name="duong_dan"]').val().trim();
                if (!mapUrl) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Vui lòng nhập đường dẫn bản đồ',
                        confirmButtonText: 'Đóng'
                    });
                    return;
                }

                // Nếu không phải là link Google Maps, chuyển thành link tìm kiếm
                if (!mapUrl.match(/^(https?:\/\/)?(www\.)?(google\.[a-z]+\/maps|maps\.app\.goo\.gl|goo\.gl\/maps)/i)) {
                    mapUrl = 'https://www.google.com/maps/search/' + encodeURIComponent(mapUrl);
                    $('input[name="duong_dan"]').val(mapUrl);
                }

                // Hiển thị preview
                const embedUrl = mapUrl.replace('/search/', '/embed/');
                $('#mapPreview iframe').attr('src', embedUrl);
                $('#mapPreview').fadeIn();
            });

            // Xử lý gửi thông báo
            $('#contactForm').submit(function (e) {
                e.preventDefault();
                const btn = $('#btnSubmit');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Đang gửi...');

                $.ajax({
                    url: 'ung_vien_da_luu.php',
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function (response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Thành công',
                                text: response.message,
                                confirmButtonText: 'Đóng'
                            }).then(() => {
                                contactModal.hide();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: response.message,
                                confirmButtonText: 'Đóng'
                            });
                        }
                    },
                    error: function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: 'Lỗi kết nối đến server',
                            confirmButtonText: 'Đóng'
                        });
                    },
                    complete: function () {
                        btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i> Gửi thông báo');
                    }
                });
            });

            // Xử lý bỏ lưu ứng viên
            $('.unsave-btn').click(function () {
                const btn = $(this);
                const hoSoId = btn.data('ho-so-id');
                const card = btn.closest('.col-md-6.col-lg-4');

                Swal.fire({
                    title: 'Xác nhận',
                    text: 'Bạn có chắc muốn bỏ lưu ứng viên này?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Đồng ý',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Đang xử lý').prop('disabled', true);

                        $.ajax({
                            url: 'ung_vien_da_luu.php',
                            method: 'POST',
                            contentType: 'application/json',
                            data: JSON.stringify({
                                action: 'unsave_candidate',
                                ho_so_id: hoSoId
                            }),
                            success: function (response) {
                                if (response.success) {
                                    card.animate({
                                        opacity: 0
                                    }, 300, function () {
                                        $(this).remove();
                                        updateCandidateCount();

                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Thành công',
                                            text: response.message,
                                            showConfirmButton: false,
                                            timer: 1500
                                        });
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Lỗi',
                                        text: response.message,
                                        confirmButtonText: 'Đóng'
                                    });
                                    btn.html('<i class="fas fa-trash-alt me-1"></i> Bỏ lưu').prop('disabled', false);
                                }
                            },
                            error: function () {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Lỗi',
                                    text: 'Lỗi kết nối đến server',
                                    confirmButtonText: 'Đóng'
                                });
                                btn.html('<i class="fas fa-trash-alt me-1"></i> Bỏ lưu').prop('disabled', false);
                            }
                        });
                    }
                });
            });

            // Cập nhật số lượng ứng viên
            function updateCandidateCount() {
                const count = $('.col-md-6.col-lg-4').length;
                const badge = $('.badge.bg-primary');

                if (badge.length) {
                    badge.text(count);
                }

                // Nếu không còn ứng viên nào, reload trang sau 1.5s
                if (count === 0) {
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                }
            }
        });
    </script>
</body>

</html>