# PhòngTrọ · CNTT K1B

Website PHP quản lý phòng trọ, yêu cầu thuê theo nhóm và thanh toán mô phỏng trong học phần Lập trình Web, Trường Đại học Hạ Long.

![Trang tìm trọ](docs/trang-chu.jpg)

## Chạy trên XAMPP

Dùng PHP 8.2 có MySQLi, Fileinfo và mbstring, cùng Apache và MariaDB. Đặt thư mục tại `htdocs/BaiKiemTra` để khớp với `BASE_URL` trong `config/auth.php`. Bật Apache và MariaDB, kiểm tra `config/database.php` và mở [trang chủ](http://localhost/BaiKiemTra/pages/home.php).

**Máy đã cấu hình MariaDB riêng.** Nếu có tệp `local-only\Mo-PhongTro.cmd`, hãy bật Apache trong XAMPP rồi nhấp đúp vào tệp này sau mỗi lần khởi động máy. Tệp sẽ kiểm tra MariaDB trên cổng 18309, khởi động nếu cần và mở trang chủ. Nút MySQL trong XAMPP điều khiển máy chủ khác trên cổng 3306. Nếu gặp lỗi 503, hãy thử mở lại tệp trên và kiểm tra `local-only\server.log` trước khi thay đổi dữ liệu.

- **Cài mới trong môi trường trống** – nhập `database/phongtro.sql`. Tệp này **xóa và tạo lại** cơ sở dữ liệu phongtro. Bộ cài có 13 phòng, bao gồm 10 tin minh họa có ảnh do AI tạo.
- **Nâng cấp dữ liệu đang dùng** – sao lưu trước. Nếu chưa có bảng thanh toán và trò chuyện, chạy `database/migration_payment_chat.sql` trước. Trong cơ sở dữ liệu phongtro, chạy `database/migration_room_sharing.sql`, sau đó chạy `database/seed_demo_rooms.sql` nếu muốn bổ sung 10 tin của chủ trọ mẫu. Tệp bổ sung bỏ qua mã đã có, cần tài khoản chủ trọ mẫu.
- **Chuyển máy** – sao lưu cả cơ sở dữ liệu và thư mục `uploads`. Mỗi tin cần 1–6 ảnh, tối đa 5 MB mỗi tệp. Máy chủ cần có quyền ghi vào thư mục ảnh.
- **Thiết lập riêng** – khi có `local-only/database.php`, tệp đó đặt lại các biến kết nối cho máy hiện tại. Không đưa thư mục này vào Git hoặc triển khai lên máy chủ công cộng. Khi thử bằng PHP CLI, chỉ chạy trong bản sao không có dữ liệu riêng.

## Thực hành

Với bản cài cũ đã có trò chuyện, chạy `database/migration_support.sql` một lần trong cơ sở dữ liệu `phongtro`. Bản cài mới đã có bảng này. Mục Hỗ trợ dùng từ khóa tiếng Việt có dấu hoặc không dấu. Khi có sự cố, quản trị viên vào Quản trị → Hỗ trợ chờ phản hồi, chọn Trả lời. Tin trả lời đưa hội thoại khỏi hàng chờ và không thay đổi giao dịch.

1. Mở trang chủ, chọn ba người, chọn **Còn trống**. Xem mô tả, ảnh và dự toán theo nhóm tại HL304.
2. Đăng nhập bằng tài khoản sinh viên mẫu trong tệp cài đặt. Nhập thêm hai tên, gửi một yêu cầu chung. Người đại diện có thể đổi số lượng trước khi báo chuyển.
3. Mở từng phần trên phiếu. Tổng tiền bằng một tháng cọc và tháng đầu. Chênh lệch giữa các phần tối đa một đồng. Dùng chức năng báo chuyển mô phỏng cho từng thành viên. **Không chuyển tiền thật.**
4. Nhân viên kiểm tra khi nhóm báo đủ. Nếu một phần chưa khớp, yêu cầu báo lại đúng phần đó. Sau khi xác nhận giữ tiền, chủ trọ có thể duyệt để tạo hồ sơ cho từng người và cập nhật phòng.
5. Xem [báo cáo Word](docs/Bao_cao_PhongTro_CNTT_K1B.docx) hoặc [bản PDF](docs/Bao_cao_PhongTro_CNTT_K1B.pdf) để đối chiếu sơ đồ, 24 ca thử và hướng dẫn theo vai trò.

## Kiểm tra nhanh

Từ thư mục gốc, chạy `php tests/room_sharing.php`. Lệnh kiểm tra 140 tổ hợp chia tiền, mã thành viên, số tiền đã báo và giới hạn chỗ. Lệnh không ghi dữ liệu vào hệ thống.

Các địa chỉ, tài khoản, giá và hình trong bộ cài chỉ dùng minh họa. Danh sách phòng đã lưu nằm trên trình duyệt. Website không kết nối hệ thống đối soát ngân hàng.
