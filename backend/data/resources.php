<?php
// D:\xampp\htdocs\tuyendungvieclam\backend\data\resources.php

// Define the resources data as a PHP array.
$resourcesData = [
    "title" => "Tài Nguyên Tuyển Dụng",
    "description" => "Công cụ và tài liệu hữu ích dành riêng cho sinh viên tìm việc làm part-time và thực tập",
    "resources" => [
        [
            "id" => 1,
            "title" => "Mẫu CV Tiếng Việt",
            "icon" => "file-alt", // Just the icon name, the `fas fa-` prefix is in the HTML
            "description" => "Bộ 5 mẫu CV thiết kế chuyên nghiệp dành riêng cho sinh viên, dễ dàng chỉnh sửa theo nhu cầu",
            "link" => "https://www.topcv.vn/mau-cv",
            "button_text" => "Tải về ngay",
            "button_icon" => "download",
            "tag" => "PDF, DOCX"
        ],
        [
            "id" => 2,
            "title" => "Mẫu Thư Xin Việc",
            "icon" => "envelope-open-text",
            "description" => "Bộ sưu tập 10+ mẫu cover letter ấn tượng cho các vị trí part-time và thực tập sinh",
            "link" => "https://vieclam24h.vn/cam-nang/mau-thu-xin-viec.html",
            "button_text" => "Xem mẫu",
            "button_icon" => "external-link-alt",
            "tag" => "DOCX"
        ],
        [
            "id" => 3,
            "title" => "Cẩm Nang Phỏng Vấn",
            "icon" => "comments",
            "description" => "Tổng hợp 50 câu hỏi phỏng vấn thường gặp nhất kèm hướng dẫn trả lời chi tiết",
            "link" => "https://www.careerbuilder.vn/cam-nang/kinh-nghiem-phong-van",
            "button_text" => "Đọc ngay",
            "button_icon" => "book-open",
            "tag" => "Hướng dẫn"
        ],
        [
            "id" => 4,
            "title" => "Báo Cáo Lương 2023",
            "icon" => "chart-line",
            "description" => "Thống kê mức lương part-time theo ngành nghề và kinh nghiệm tại Việt Nam",
            "link" => "https://itviec.com/blog/wp-content/uploads/2023/02/IT-Viec-Salary-Report-2023.pdf",
            "button_text" => "Tải PDF",
            "button_icon" => "file-pdf",
            "tag" => "Dữ liệu"
        ],
        [
            "id" => 5,
            "title" => "Trắc Nghiệm Nghề Nghiệp",
            "icon" => "clipboard-check",
            "description" => "Bài test MBTI chính xác giúp xác định ngành nghề phù hợp với tính cách cá nhân",
            "link" => "https://www.16personalities.com/free-personality-test",
            "button_text" => "Làm test",
            "button_icon" => "play",
            "tag" => "Online"
        ],
        [
            "id" => 6,
            "title" => "Kỹ Năng Mềm",
            "icon" => "tools",
            "description" => "Hướng dẫn phát triển 10 kỹ năng mềm quan trọng nhất cho sinh viên mới ra trường",
            "link" => "https://sinhvienplus.vn/kinh-nghiem-lam-part-time/",
            "button_text" => "Học ngay",
            "button_icon" => "graduation-cap",
            "tag" => "Kinh nghiệm"
        ]
    ]
];

// Return the array so it can be assigned to a variable in the calling file.
return $resourcesData;