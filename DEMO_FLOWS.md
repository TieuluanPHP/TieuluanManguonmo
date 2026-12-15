# KỊCH BẢN & TẤT CẢ LUỒNG XỬ LÝ DEMO WEBSITE MEGATIX

> Tài liệu tổng hợp toàn bộ luồng nghiệp vụ thực tế của hệ thống **MEGATIX**, phân chia rõ theo từng vai trò để phục vụ buổi báo cáo/demo.  
> *Ghi chú bảo trì: Luôn cập nhật bổ sung vào tài liệu này mỗi khi phát triển thêm chức năng mới.*

---

## 🔑 Thông Tin Chuẩn Bị Nhanh Khi Demo

* **Tài khoản mẫu (Đăng nhập bằng `Tên đăng nhập`, không dùng email)**:
  * **Khách hàng (`customer`)**: `customer1`, `customer2`, `customer3`, `customer4`, `customer5`, `customer6` / Mật khẩu chung: `password123`
    *(Lưu ý: `customer2`–`customer6` đã có sẵn ví, vé điện tử và đánh giá mẫu chân thực trên Trang chủ)*
  * **Ban tổ chức (`organizer`)**: `organizer1`, `organizer2`, `organizer3`, `organizer4`, `organizer5` / Mật khẩu chung: `password123`
  * **Quản trị viên (`admin`)**: `admin` / Mật khẩu: `password123`
  * **Mã bảo mật 6 chữ số mặc định cho bộ tài khoản demo**: `123456` *(dùng ở trang Quên mật khẩu)*
* **Mã giảm giá mẫu (Voucher — Khách hàng tự nhập mã khi đặt vé)**:
  * `TEST`, `TEST2` – `TEST10` — Giảm `20%` (10 mã toàn sàn, **mọi khách hàng** đều dùng được cho **mọi concert của mọi Ban tổ chức**)
  * `MEGATIX20` — Giảm `20%` (Loại: Nhà tài trợ, áp dụng mọi show của `organizer1`)
  * `WELCOME10` — Giảm `10%` (Loại: Khách mua vé lần đầu của `organizer1`)
  * `CHILLIES15` — Giảm `15%` (Loại: Mua từ `2` vé trở lên cho show *Chillies: Trên Những Đám Mây* của `organizer5`)

---

## 1. Luồng Khách Vãng Lai (Guest — Chưa Đăng Nhập)

1. **Khám phá & Tìm kiếm Sự kiện (`/`)** — [`HomeController@index`](app/Http/Controllers/HomeController.php):
   * Xem Hero Banner Sự kiện nổi bật (tự động lấy sự kiện được Admin ghim, hoặc chọn ngẫu nhiên theo ID nếu chưa ghim/hết hạn).
   * Tìm kiếm theo tên sự kiện, mô tả hoặc **tên nghệ sĩ**; lọc theo **Thể loại**, **Địa điểm** và **Trạng thái mở bán** (`Đang mở bán` / `Đã đóng cổng`); phân trang `12` sự kiện/trang.
   * Quan sát các badge trạng thái tự động trên thẻ concert: `Vé Ghế Ngồi` / `Vé Đứng (GA)`, `Sắp đóng cổng` (còn `< 24h` trước mốc đóng), `Đóng cổng (Trước 24h)`, `Hết vé`.
   * Xem khu vực **"Khách Hàng Nói Gì Về MEGATIX"** hiển thị điểm đánh giá trung bình sàn và 3 nhận xét mới nhất.
2. **Xem Chi Tiết Sự Kiện (`/events/{slug}`)** — [`EventDetailController@show`](app/Http/Controllers/EventDetailController.php):
   * Xem thông tin thời gian, địa điểm, nghệ sĩ, mô tả, bảng giá từng hạng vé & số lượng vé còn lại.
   * Nếu sự kiện quá hạn hoặc trong vòng 24h trước giờ diễn: hiển thị thông báo đóng cổng.
   * Bấm **"Đăng Nhập Để Mua Vé"** để chuyển tới trang đăng nhập.
   * *(Lưu ý: Khách vãng lai không hiển thị mục Hỏi đáp & Hỗ trợ hay Hỗ Trợ Khách Hàng trên giao diện; truy cập trực tiếp `/faq` sẽ được chuyển hướng sang đăng nhập).*
3. **Đăng ký, Đăng nhập & Quên Mật Khẩu (`/register`, `/login`, `/forgot-password`)** — [`AuthController`](app/Http/Controllers/AuthController.php):
   * Đăng ký siêu tốc với `name` (duy nhất, không đổi được) + `password` + tùy chọn **Mã bảo mật 6 chữ số** (`recovery_pin`, có thể **tạo luôn** hoặc **bỏ qua**).
   * Đăng nhập bằng `name` + `password` $\rightarrow$ tự điều hướng về Dashboard tương ứng theo vai trò (`admin`, `organizer`, hoặc `home`).
   * **Quên mật khẩu (`/forgot-password`)**: Nhập `Tên đăng nhập` + **Mã bảo mật 6 chữ số** (tối đa **3 lần thử**: sai cảnh cáo số lượt còn lại, sai quá 3 lần tạm khóa khôi phục **15 phút**). Nhập đúng trong 3 lần sẽ **hiển thị lại mật khẩu hiện tại** kèm tùy chọn **đặt lại mật khẩu mới** ngay bên dưới.

---

## 2. Luồng Chung Cho Cả 3 Vai Trò (Customer, Organizer, Admin)

1. **Trang Cá Nhân (`/profile`)** — [`ProfileController`](app/Http/Controllers/ProfileController.php):
   * Truy cập qua menu tài khoản $\rightarrow$ **"Trang cá nhân"**.
   * Xem dòng **Tên đăng nhập (`name`)** ở chế độ chỉ đọc (không thể thay đổi, chỉ dùng để đăng nhập).
   * **Ảnh Đại Diện Tài Khoản (`PUT /profile/avatar`, `DELETE /profile/avatar`)**: Kéo & thả hoặc chọn ảnh từ máy tính giống mục upload ảnh Concert (JPG, JPEG, PNG, WEBP — tối đa `5MB`), xem trước **Mô Phỏng Hiển Thị Thực Tế** ngay lập tức trước khi lưu, tự động xóa ảnh cũ khi thay mới hoặc bấm **"Gỡ ảnh hiện tại"** để quay lại chữ cái mặc định; đồng bộ hiển thị ở Header, Đánh giá trang chủ, Chi tiết concert, Quản lý người dùng & Hộp thư hỗ trợ Admin.
   * **Đổi Tên hiển thị (`PUT /profile/display-name`)**: Cho phép trùng giữa các tài khoản; hiển thị đồng bộ ở Header, đánh giá trang chủ, modal đặt vé và thẻ vé.
   * **Đổi Mật khẩu (`PUT /profile/password`)**: Tách nút lưu riêng, bắt buộc nhập đúng mật khẩu hiện tại (`current_password`) + mật khẩu mới tối thiểu 6 ký tự + xác nhận.
   * **Mã Bảo Mật 6 Chữ Số (`PUT /profile/recovery-pin`)**: Nếu khi đăng ký đã bỏ qua (hoặc muốn đổi mã mới), sau khi đăng nhập chỉ cần nhập **mật khẩu hiện tại** và **mã 6 chữ số** để xác nhận thiết lập tính năng Quên mật khẩu.
2. **Trang Hỏi Đáp (FAQ), Gửi Hỗ Trợ & Đọc Phản Hồi (`/faq`, `POST /faq/contact`)** — [`FaqController`](app/Http/Controllers/FaqController.php):
   * Hiển thị dưới dạng **tab góc phải thanh điều hướng** (cùng hàng với tab `Ban tổ chức`, **chỉ dành cho Khách hàng và Ban tổ chức**; ẩn với Khách vãng lai và Admin).
   * Đọc câu hỏi thường gặp, gửi tin nhắn hỗ trợ tới Admin, theo dõi lịch sử với **2 trạng thái rõ ràng (`Chờ xử lý` / `Đã phản hồi`)** và **đọc câu trả lời trực tiếp từ Admin** ngay bên dưới (tự động báo số lượng phản hồi mới trên thanh điều hướng).
3. **Đăng xuất (`POST /logout`)**: Hủy session và làm mới CSRF token.

---

## 3. Luồng Khách Hàng (Customer)

1. **Ví Nội Bộ & Nạp Tiền Sandbox (`/wallet`, `POST /wallet/deposit`)** — [`WalletController`](app/Http/Controllers/WalletController.php):
   * Xem số dư hiện tại và lịch sử biến động số dư (`deposit`, `payment`, `refund`).
   * Nạp tiền giả lập từ `50.000 đ` đến `50.000.000 đ`/lần (có nút chọn nhanh mệnh giá).
2. **Đặt Vé & Thanh Toán Chống Trùng (`POST /booking/checkout`)** — [`BookingController@checkout`](app/Http/Controllers/BookingController.php):
   * **Concert Vé Đứng (`standing`)**: Chọn hạng vé $\rightarrow$ Chọn số lượng (`1`–`10` vé/lượt).
   * **Concert Vé Ngồi (`seated`)**: Tải động qua AJAX các API (`/api/ticket-types/...`) theo luồng **Khu/Hạng $\rightarrow$ Hàng ghế trống $\rightarrow$ Ghế ngồi cụ thể** (`A-1-05`). **Hỗ trợ chọn gộp ghế từ nhiều Khu/Hạng ghế & nhiều Hàng ghế khác nhau** trong cùng 1 đơn thanh toán.
   * **Áp dụng & Kiểm tra Mã giảm giá**: Nhập mã voucher và bấm nút **"Kiểm tra"** kế bên (`POST /api/booking/check-discount`) để test điều kiện (`first_time`, `min_tickets` từ 2 vé, `sponsor`, 1 lượt/tài khoản) và xem **dòng giảm giá + tổng tiền sau giảm trực tiếp** trước khi thanh toán.
   * **An toàn giao dịch**: Chạy trong `DB::transaction()` với **Pessimistic Lock (`lockForUpdate`)** cho số dư ví, ghế ngồi và số lượng vé còn lại; tự động trừ ví, ghi log giao dịch và cấp mã vé điện tử 8 ký tự dạng `ABCD-1234`.
3. **Quản Lý "Vé Của Tôi" & Đánh Giá (`/my-tickets`, `POST /reviews`)** — [`TicketController`](app/Http/Controllers/TicketController.php), [`ReviewController`](app/Http/Controllers/ReviewController.php):
   * Xem danh sách vé điện tử đã mua kèm mã vé 8 ký tự, chủ vé (`shown_name`), vị trí ghế/đứng, trạng thái (`Hợp lệ` / `Đã hoàn tiền`), nút sao chép mã vé.
   * Gửi đánh giá trải nghiệm mua vé từ `1.0` đến `5.0` sao (bước nhảy `0.5`) kèm nhận xét cho đơn hàng `paid` (mỗi đơn chỉ đánh giá `1` lần) $\rightarrow$ tự động cập nhật điểm trung bình & mục đánh giá trên Trang chủ.
4. **Đăng Ký Trở Thành Ban Tổ Chức (`/become-organizer`, `POST /become-organizer`)** — [`OrganizerRequestController`](app/Http/Controllers/OrganizerRequestController.php):
   * Gửi hồ sơ gồm Tên đơn vị/Công ty, SĐT, ghi chú để chờ Admin duyệt nâng cấp quyền lên `organizer`.

---

## 4. Luồng Ban Tổ Chức (Organizer)

*(Lưu ý: Tương tự Admin, Ban tổ chức **không mua vé**, không có mục **Vé của tôi** hay **Ví nạp tiền** cá nhân — toàn bộ tiền mua vé của khách hàng chảy trực tiếp vào **Doanh thu sự kiện (100%, 0% phí sàn)** để đối soát rút về ngân hàng. Nếu Organizer truy cập thẳng `/wallet`, `/my-tickets`, `/booking/checkout` hoặc `/reviews` sẽ bị chặn `403`.)*

1. **Dashboard Quản Lý Concert & Lọc Doanh Thu (`/organizer/dashboard`)** — [`Organizer\DashboardController`](app/Http/Controllers/Organizer/DashboardController.php):
   * Xem tổng số concert (đã duyệt / chờ duyệt), tổng vé đã bán, tổng doanh thu (nhận **100%**, **0% phí sàn**), doanh thu khả dụng để rút.
   * Lọc & tìm kiếm trực tiếp ngay tại danh sách concert theo **Tên sự kiện**, **Mã `#ID`**, **Trạng thái** (`Đang mở bán`, `Đang bảo trì`, `Đã kết thúc`, `Chờ duyệt`, `Bị từ chối`, `Đã hủy`) và sắp xếp theo **Doanh thu (`Top -> Bottom`, `Bottom -> Top`, `Mới nhất`)** kèm cột doanh thu và số vé đã bán từng show.
   * Các concert **Đã kết thúc** bị khóa toàn bộ thao tác chỉnh sửa / bảo trì / hủy.
2. **Tạo, Sửa, Bảo Trì & Hủy Concert (`/organizer/events/create`, `edit`, `POST /organizer/events/{id}/cancel`, `POST /organizer/events/{id}/maintenance`)** — [`Organizer\EventController`](app/Http/Controllers/Organizer/EventController.php):
   * Tạo mới với upload Poster ảnh + **Live Mockup Preview** thời gian thực.
   * Cấu hình hạng vé Đứng hoặc Khu ghế Ngồi (tự động bulk insert ghế theo mã `[Khu]-[Hàng]-[Ghế]`).
   * Tùy chọn tạo kèm **Mã giảm giá khởi tạo** ngay trong lúc tạo sự kiện.
   * Chỉ hiển thị các **Thể loại / Địa điểm / Nghệ sĩ** chưa bị Admin xóa khi tạo sự kiện mới.
   * Sự kiện tạo xong ở trạng thái `pending` chờ Admin duyệt.
   * **Trang Sửa & Chế Độ Bảo Trì**: Cho cập nhật Tên, Poster, Mô tả. Khi **sự kiện chưa có người mua vé**, Ban tổ chức được phép **chỉnh sửa toàn bộ sơ đồ khu ghế / hạng vé & giá vé**; show đang mở bán vẫn nhận đặt vé bình thường khi chỉ mở trang Sửa, và chỉ chuyển sang **Đang bảo trì** khi Ban tổ chức chủ động bấm nút **Bảo trì / Bật Bảo Trì** (trên Dashboard hoặc trang Sửa) cho tới khi bấm **Cập Nhật Sự Kiện** hoặc **Mở bán lại**. Ngay khi có khách mua vé đầu tiên, sơ đồ ghế & bảo trì sẽ bị khóa bảo vệ.
   * **Tự Hủy Sự Kiện**: Ban tổ chức có thể nhấn nút **Hủy** ngay trên Dashboard hoặc trang Sửa nếu **chưa có người mua vé** và sự kiện chưa kết thúc.
3. **Quản Lý Mã Giảm Giá (`/organizer/discounts`)** — [`Organizer\DiscountController`](app/Http/Controllers/Organizer/DiscountController.php):
   * Tạo mã giảm giá (`first_time`, `min_tickets`, `sponsor`, giảm `1%`–`100%`) áp dụng cho toàn bộ sự kiện hoặc 1 sự kiện đã duyệt cụ thể.
   * Theo dõi số lượt đã sử dụng và bật/tắt kích hoạt (`POST /organizer/discounts/{id}/toggle`).
4. **Rút Tiền Về Ngân Hàng (`/organizer/finance`, `POST /organizer/withdraw`)** — [`Organizer\FinanceController`](app/Http/Controllers/Organizer/FinanceController.php):
   * Xem doanh thu khả dụng, tạo yêu cầu rút tiền về tài khoản ngân hàng (tối thiểu `100.000 đ`, kiểm tra không vượt quá số dư khả dụng) và theo dõi lịch sử giải ngân.

---

## 5. Luồng Quản Trị Viên (Super Admin)

1. **Chế Độ Giao Diện Riêng & Chặn Bảo Vệ Admin**:
   * **Ẩn toàn bộ UI người mua**: Ẩn *"Vé của tôi"*, *"Ví nạp tiền"*, *"Số dư ví"*, nút mua vé trên Trang chủ & Trang chi tiết; thẻ concert đổi thành *"Xem chi tiết"*.
   * **Chặn truy cập URL trực tiếp**: Nếu Admin nhập thẳng `/wallet`, `/my-tickets`, hoặc gửi request mua vé/nạp ví $\rightarrow$ trả `403` với thông báo *"Anh tính làm gì? 😉..."* ([`Controller@forbidNonCustomerAction`](app/Http/Controllers/Controller.php)).
2. **Đổi Sự Kiện Nổi Bật Trên Trang Chủ (`POST /admin/featured-event`)** — [`EventModerationController@setFeatured`](app/Http/Controllers/Admin/EventModerationController.php):
   * Ngay tại Hero Banner Trang chủ, Admin thấy nút **"Đổi sự kiện nổi bật"** thay cho nút mua vé.
   * Bấm nút mở Popup Dropdown liệt kê các sự kiện đang mở bán (`approved` & chưa qua giờ diễn) $\rightarrow$ chọn 1 show để ghim (tự động bỏ ghim show cũ trong `DB::transaction`).
   * Nếu chưa có show nào được ghim hoặc show đã ghim hết hạn/bị hủy $\rightarrow$ hệ thống tự động chọn ngẫu nhiên theo ID trong tập sự kiện hợp lệ.
3. **Admin Dashboard (`/admin/dashboard`)** — [`Admin\DashboardController`](app/Http/Controllers/Admin/DashboardController.php):
   * Thống kê tổng người dùng, đối tác, concert chờ duyệt/đang mở bán, tổng doanh số toàn sàn, tổng tiền nạp ví, lệnh rút tiền chờ xử lý và danh sách việc cần duyệt nhanh.
4. **Quản Lý Người Dùng (`/admin/users`)** — [`Admin\UserController`](app/Http/Controllers/Admin/UserController.php):
   * Tìm kiếm theo tên đăng nhập, tên hiển thị, email; lọc theo vai trò (`customer` / `organizer` / `admin`) và trạng thái (`active` / `locked`).
   * Xem trực tiếp **mật khẩu hiện tại** của các tài khoản đã đồng bộ (mặc định ẩn `••••••••`, bấm biểu tượng con mắt từng dòng hoặc **Hiện tất cả mật khẩu** để xem và sao chép).
   * Đổi vai trò trực tiếp (tự động tạo/duyệt `OrganizerProfile` khi nâng lên `organizer`), tạm khóa / mở khóa đăng nhập (`is_active`), hoặc xóa an toàn các tài khoản chưa phát sinh đơn hàng/sự kiện (tự bảo vệ không cho sửa/khóa/xóa chính mình).
5. **Kiểm Duyệt Đối Tác (`/admin/organizers`)** — [`OrganizerModerationController`](app/Http/Controllers/Admin/OrganizerModerationController.php):
   * Duyệt nâng cấp quyền tài khoản từ `customer` lên `organizer` hoặc Từ chối kèm ghi chú.
6. **Kiểm Duyệt, Xem Trước & Hủy Hoàn Tiền Sự Kiện (`/admin/events`)** — [`EventModerationController`](app/Http/Controllers/Admin/EventModerationController.php):
   * Tìm kiếm nhanh theo **Tên concert** hoặc **Tên Ban tổ chức / Tên công ty** (`organizer1`–`organizer5`), kết hợp lọc theo **Thể loại concert** (bao gồm thể loại đã xóa mềm nếu vẫn còn show tồn tại) và tab/bộ lọc **Trạng thái** (`Tất cả`, `Chờ duyệt`, `Đang mở bán`, `Đang bảo trì`, `Đã kết thúc`, `Bị từ chối`, `Đã hủy`).
   * Các sự kiện **Đã kết thúc** được khóa toàn bộ nút duyệt / từ chối / hủy hoàn tiền (cả trên danh sách lẫn trang xem trước).
   * **Xem trước (`/admin/events/{id}/preview`)**, **Phê duyệt (`approved`)**, hoặc **Từ chối (`rejected` kèm lý do)**.
   * **Hủy sự kiện & Tự động hoàn tiền 100%**: Chuyển concert sang `cancelled`, hoàn trả `100%` `total_amount` về ví nội bộ tất cả khách đã mua đơn `paid`, ghi `WalletTransaction` loại `refund`, đánh dấu vé `refunded` và nhả toàn bộ ghế về `available`.
7. **Kiểm Duyệt Rút Tiền (`/admin/withdrawals`)** — [`WithdrawalModerationController`](app/Http/Controllers/Admin/WithdrawalModerationController.php):
   * Xác nhận *"Đã chuyển khoản"* (`approved`) hoặc Từ chối (`rejected`) yêu cầu rút tiền của Ban tổ chức.
8. **Quản Lý & Xóa Danh Mục Hệ Thống (`/admin/taxonomies`)** — [`TaxonomyController`](app/Http/Controllers/Admin/TaxonomyController.php):
   * Xem và thêm mới **Thể loại**, **Địa điểm**, **Nghệ sĩ** (kèm upload ảnh đại diện).
   * Cho phép **Xóa mềm (Soft Delete) cả Thể loại, Địa điểm và Nghệ sĩ**: Không ảnh hưởng tới các concert đang bán, chỉ ẩn khỏi danh sách chọn và chặn dùng lại khi tạo sự kiện mới.
9. **Hộp Thư Hỗ Trợ Khách Hàng (`/admin/contacts`)** — [`Admin\ContactController`](app/Http/Controllers/Admin/ContactController.php):
   * Truy cập trực tiếp qua **tab `Hộp thư hỗ trợ`** trên thanh điều hướng của Admin (bên cạnh `Admin Panel`); Admin không còn hiển thị mục gửi hỗ trợ cho chính mình.
   * Tin nhắn gửi từ trang FAQ chỉ có **2 trạng thái rõ ràng (`Chờ xử lý` / `Đã phản hồi`)** — Admin **bắt buộc phải nhập nội dung phản hồi cụ thể (`admin_reply`)** để trả lời cho user đọc trực tiếp trong Hỏi đáp & Hỗ trợ mới được chuyển sang `Đã phản hồi`, kèm ghi chú nội bộ Admin (tùy chọn).

---

## 📌 Lịch Sử Cập Nhật Tài Liệu
* **2026-12-15**: Bổ sung bộ lọc **Trạng thái mở bán** (`Đang mở bán` / `Đã đóng cổng`) trên thanh tìm kiếm trang chủ (`/`).
* **2026-12-15**: Tinh gọn trạng thái Hộp thư hỗ trợ còn **2 trạng thái (`Chờ xử lý` / `Đã phản hồi`)**, bỏ `Đã đọc` / `Đang xử lý` và bắt buộc Admin nhập nội dung trả lời (`admin_reply`) để người dùng đọc rõ hướng xử lý.
* **2026-12-14**: Chuyển `Hỏi đáp & Hỗ trợ` khỏi cạnh Logo sang dạng tab bên phải (cùng kiểu với `Admin Panel` / `Ban tổ chức`), bỏ gửi hỗ trợ bên Admin (thay bằng tab `Hộp thư hỗ trợ`), và bổ sung luồng **Admin trả lời trực tiếp & User đọc được phản hồi**.
* **2026-12-14**: Tách bạch tab `Đang mở bán` và `Đã kết thúc` trong Admin/Organizer và khóa mọi thao tác với sự kiện đã kết thúc; bổ sung chế độ **Đang bảo trì** tự động khi Ban tổ chức sửa sơ đồ ghế của concert chưa bán được vé; đồng bộ đơn hàng/vé thật đa dạng mức bán (nhiều vé, ít vé, chưa bán vé nào).
* **2026-12-14**: Cho phép Ban tổ chức sửa sơ đồ ghế / hạng vé và tự hủy sự kiện khi **chưa có người mua vé**; làm sạch tên sự kiện mẫu khỏi các hậu tố trạng thái gắn cứng.
* **2026-12-14**: Bổ sung phân quyền chặn Ban tổ chức mua vé & bỏ ví/Vé của tôi cho BTC; bổ sung trang Admin Quản lý Người dùng (`/admin/users`); cho phép Admin xóa mềm Thể loại mà không ảnh hưởng concert đang bán; đưa bộ lọc sự kiện theo tên, mã `#ID` và doanh thu ra thẳng `/organizer/dashboard`.
* **2026-12-14**: Bổ sung mã giảm giá toàn sàn `TEST` (giảm `20%`, áp dụng cho mọi concert của mọi Ban tổ chức) và hiển thị tên Ban tổ chức trên trang chi tiết sự kiện.
* **2026-12-14**: Bổ sung nút **"Kiểm tra"** cạnh ô mã giảm giá trong Modal đặt vé để test điều kiện voucher và hiển thị dòng giảm giá + tổng tiền sau giảm ngay lập tức.
* **2026-12-14**: Nâng cấp luồng đặt vé ngồi cho phép chọn **gộp nhiều khu/hàng ghế khác nhau trong cùng 1 đơn**, và làm đa dạng các khu & hàng ghế (từ 2 đến 6 hàng/khu) cho các concert ngồi.
* **2026-12-14**: Tạo thêm 4 Ban tổ chức (`organizer2`–`organizer5`), phân bổ sự kiện giữa các BTC và bổ sung tìm kiếm theo tên concert/tên BTC trong `/admin/events`.
* **2026-12-14**: Ẩn mục **Hỏi đáp & Hỗ trợ** đối với khách vãng lai (chỉ mở cho tài khoản đã đăng nhập).
* **2026-12-14**: Bổ sung bộ tài khoản khách hàng & đánh giá mẫu (`customer2`–`customer6`, mật khẩu `password123`) kèm đơn hàng và vé điện tử thực tế.
* **2026-12-14**: Tổng hợp đầy đủ luồng Guest, Chung (Profile), Customer, Organizer, và Super Admin để phục vụ demo ngày 15/12/2026.
