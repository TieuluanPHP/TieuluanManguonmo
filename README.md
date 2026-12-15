<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# 🎟️ Đồ Án Phát Triển Web: Website Bán & Mua Vé Sự Kiện Trực Tuyến (Event Ticketing Web App)

> Nền tảng thương mại điện tử chuyên biệt cho việc quảng bá, quản lý và đặt mua vé sự kiện trực tuyến (Âm nhạc, Hội thảo, Thể thao, Workshop, Triển lãm...), được xây dựng trên nền tảng **Laravel 13** với hiệu năng cao, cơ chế giữ chỗ thông minh và bảo mật thanh toán.

---

## 🛠 Công Nghệ Sử Dụng (Tech Stack)

* **Backend:** [Laravel 13](https://laravel.com/) (PHP >= 8.3)
* **Frontend:** Blade Template, Tailwind CSS, Alpine.js / Vite
* **Cơ sở dữ liệu (Database):** MySQL 8.0+ / MariaDB
* **Cache & Khóa chống trùng vé (Concurrency / Lock):** 
* **Thư viện & Dịch vụ tích hợp:**


---

## ✨ Các Chức Năng Chính (Key Features)

### 1. Phân hệ Khách hàng (Customer / Attendee)
* **Khám phá sự kiện:** Tìm kiếm thông minh theo tên sự kiện, nghệ sĩ, diễn giả; lọc theo thể loại (Âm nhạc, Công nghệ, Workshop, Thể thao...), địa điểm (Hà Nội, TP.HCM...) và khoảng thời gian.
* **Chi tiết sự kiện:** Xem thông tin giới thiệu, lịch trình, địa điểm tổ chức (tích hợp bản đồ), danh sách các hạng vé (VIP, Standard, Early Bird,...).
* **Quy trình đặt vé & Giữ chỗ:**
  * Chọn số lượng vé theo hạng hoặc chọn vị trí ghế trên sơ đồ (Seat map).
  * Khóa giữ chỗ tạm thời trong 10-15 phút để khách thực hiện thanh toán (tránh bán trùng vé).
  * Áp dụng mã giảm giá (Coupon/Voucher sự kiện).
* **Thanh toán:** Tích hợp cổng thanh toán VNPay, MoMo hoặc Chuyển khoản ngân hàng.
* **Nhận vé & Quản lý vé:**
  * Tự động gửi Vé điện tử (E-ticket) có kèm **Mã QR Code độc nhất** qua Email và lưu trong mục "Vé của tôi".
  * Hỗ trợ tải vé dạng file PDF để in hoặc lưu về điện thoại.

### 2. Phân hệ Ban tổ chức sự kiện (Organizer Portal)
* **Quản lý sự kiện:** Đăng ký sự kiện mới (upload poster/banner, mô tả, thời gian, địa điểm, quy định sự kiện).
* **Cấu hình vé:** Tạo nhiều loại vé khác nhau với giá bán, số lượng giới hạn, thời gian mở/đóng bán cho từng hạng vé.
* **Soát vé tại cổng (Check-in Scanner):**
  * Giao diện quét mã QR bằng camera điện thoại/webcam để kiểm tra tính hợp lệ của vé ngay tại cổng vào.
  * Đánh dấu vé đã check-in theo thời gian thực, chống tái sử dụng vé gian lận.
* **Thống kê ban tổ chức:** Báo cáo tỉ lệ vé đã bán, doanh thu tạm tính và tỉ lệ khách đã check-in vào sự kiện.

### 3. Phân hệ Quản trị viên (Admin Dashboard)
* **Kiểm duyệt sự kiện:** Phê duyệt hoặc từ chối các sự kiện do các đơn vị tổ chức đăng tải lên hệ thống.
* **Quản trị người dùng & Phân quyền:** Quản lý tài khoản Khách hàng, Ban tổ chức và Nhân viên soát vé (RBAC).
* **Cấu hình phí sàn & Quyết toán:** Thiết lập phần trăm phí dịch vụ sàn, quản lý yêu cầu rút tiền/quyết toán doanh thu cho Ban tổ chức.
* **Báo cáo & Phân tích:** Biểu đồ doanh thu toàn sàn, số lượng vé bán theo tháng, danh mục sự kiện được quan tâm nhất.
* **Chính sách hỗ trợ:** Xử lý khiếu nại, hỗ trợ hoàn tiền hoặc hủy vé theo chính sách sự kiện.

---

## 👨‍💻 Phân Công Nhiệm Vụ (Team Assignment - 4 Thành Viên)

| Thành viên | Vai trò | Nhiệm vụ chính phụ trách |
| :--- | :--- | :--- |
| **Thành viên 1** |
| **Thành viên 2** | 
| **Thành viên 3** |
| **Thành viên 4** | 

---

## 🚀 Hướng Dẫn Cài Đặt (Installation Guide)

### Yêu cầu môi trường
* **PHP:** >= 8.3
* **Composer:** >= 2.x (nếu cài lại `vendor`)
* **MySQL:** >= 8.0 / MariaDB (có sẵn trên Laragon / XAMPP)

### Các bước cài đặt nhanh (Tải về chạy Seed là dùng được)

**Bước 1: Clone project về máy**
```bash
git clone https://github.com/TieuluanPHP/TieuluanManguonmo.git
cd TieuluanManguonmo
```

**Bước 2: Kiểm tra thư viện & file `.env`**
> Repository đã đính kèm sẵn `.env` (kết nối `DB_DATABASE=megatix`, `DB_USERNAME=root`, `DB_PASSWORD=` và sẵn `APP_KEY`) cùng thư mục `vendor`. Nếu máy chưa có hoặc cần cài lại thư viện PHP:
```bash
composer install
```

**Bước 3: Tạo database MySQL tên `megatix`**
* Mở phpMyAdmin / HeidiSQL / Laragon Database và tạo CSDL trống tên `megatix` (collation `utf8mb4_unicode_ci`).
* *(Nếu dùng cấu hình DB khác trong `.env`, nhớ cập nhật `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` tương ứng).*

**Bước 4: Chạy Migration và Seeder dữ liệu mẫu**
```bash
php artisan migrate:fresh --seed
```
Lệnh này tự động tạo toàn bộ bảng, `24` concert mẫu (đủ trạng thái đang mở bán, sắp đóng, bảo trì, đã kết thúc, chờ duyệt...), mã giảm giá (`TEST`, `MEGATIX20`, `WELCOME10`, `CHILLIES15`), vé điện tử & đánh giá mẫu.

**Bước 5: Tạo liên kết thư mục lưu ảnh (`Storage Link`)**
```bash
php artisan storage:link
```
*(Bắt buộc chạy 1 lần để hiển thị ảnh Poster Concert, Nghệ sĩ và Ảnh đại diện tài khoản tải lên).*

**Bước 6: Khởi chạy website**
```bash
php artisan serve
```
Truy cập hệ thống tại: `http://127.0.0.1:8000` (hoặc cấu hình Virtual Host trên Laragon).

---

## 🔑 Tài Khoản Thử Nghiệm Mặc Định (Sau Khi Chạy Seed)

> Hệ thống đăng nhập bằng **Tên đăng nhập** (không dùng email). Mật khẩu chung: **`password123`** • Mã bảo mật 6 chữ số (dùng ở trang **Quên mật khẩu?**): **`123456`**.

| Vai trò | Tên đăng nhập | Mật khẩu | Mã 6 số | Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin` | `password123` | `123456` | Quản trị toàn sàn, kiểm duyệt concert, users, hộp thư hỗ trợ |
| **Ban tổ chức (Organizer)** | `organizer1` – `organizer5` | `password123` | `123456` | Tạo/sửa concert, quản lý mã giảm giá, doanh thu & rút tiền |
| **Khách hàng (Customer)** | `customer1` – `customer6` | `password123` | `123456` | Có sẵn số dư ví; `customer2`–`6` đã có sẵn vé & đánh giá mẫu |

* **Mã giảm giá mẫu toàn sàn (mọi khách hàng, mọi concert)**: `TEST`, `TEST2` – `TEST10` (giảm `20%`).
* *Xem chi tiết toàn bộ luồng demo từng vai trò tại [DEMO_FLOWS.md](DEMO_FLOWS.md).*

---

## 🌿 Quy Trình Làm Việc Với Git (Team Git Workflow)

* **Nhánh chính:**
  * **`main`**: Bản hoàn chỉnh, ổn định nhất dùng để báo cáo / thuyết trình.
  * **`develop`**: Nhánh tích hợp thường xuyên của nhóm.
* **Quy ước đặt tên nhánh tính năng:**
  * `feature/auth-payment-vnpay` (Thành viên 1)
  * `feature/event-detail-seatmap` (Thành viên 2)
  * `feature/qr-ticket-checkin` (Thành viên 3)
  * `feature/admin-approval-stats` (Thành viên 4)
* **Quy trình phối hợp:**
  1. Tạo nhánh con từ `develop`: `git checkout -b feature/<ten-chuc-nang>`
  2. Code, test kỹ lưỡng trên máy cá nhân và commit có mô tả rõ ràng.
  3. Đẩy lên remote và tạo **Pull Request (PR)** vào `develop`.
  4. Team Leader review code trước khi gộp (merge).

