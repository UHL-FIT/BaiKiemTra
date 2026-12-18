# PhòngTrọ · Nhóm 04

Website PHP 8.2 và MariaDB dành cho sinh viên và chủ trọ. Không cần thư viện bên ngoài.

## Cài mới

1. Đặt thư mục BaiKiemTra vào htdocs của XAMPP. Khởi động Apache và MariaDB.
2. Khi chưa có cơ sở dữ liệu, nhập database/phongtro.sql bằng phpMyAdmin. Tệp tạo cơ sở dữ liệu phongtro và năm bảng rỗng. Không nhập đè lên bản đang sử dụng.
3. Kiểm tra config/database.php. Nếu cần thông số riêng, tạo local-only/database.php để gán biến $host, $user, $password, $db theo máy và chặn truy cập thư mục này trên web. Không đưa thông tin kết nối riêng vào Git.
4. Mở http://localhost/BaiKiemTra/ và đăng ký một chủ trọ, một sinh viên bằng giao diện. Mỗi tin cần từ một tới sáu ảnh. Apache cần quyền ghi vào uploads/rooms. PHP cần mysqli, mbstring và thư mục tạm có quyền ghi.
5. Nếu dùng tên thư mục khác, sửa BASE_URL trong config/auth.php.

## Nâng cấp bản cũ

Sao lưu trước khi nâng cấp. Chọn đúng cơ sở dữ liệu có users, rooms, room_photos, photo_captions và rental_requests. Chạy database/upgrade_13.sql một lần bằng người có quyền ALTER. Cột deleted_at giúp giữ lịch sử khi xóa tin. Những bảng cũ ngoài phạm vi không được ứng dụng truy vấn. Không xóa dữ liệu để cài lại.

## Kiểm tra nhanh

| Mã | Cách kiểm tra |
| --- | --- |
| UC01–03 | Tạo tài khoản, đăng nhập, nhấn tên cá nhân và sửa họ tên hoặc điện thoại. |
| UC04–06 | Mở danh sách khi chưa đăng nhập, kết hợp khoảng giá, diện tích, địa điểm và mở tin. |
| UC07–10 | Chủ trọ đăng tin, cập nhật, kiểm tra Phòng của tôi và xóa một tin thử. |
| UC11–13 | Hai sinh viên gửi yêu cầu cho cùng một phòng. Chủ trọ xác nhận một yêu cầu. Kiểm tra hai kết quả khác nhau ở Yêu cầu của tôi. Với phòng khác, từ chối riêng một yêu cầu và kiểm tra phòng vẫn trống. |

Đăng xuất ở thanh điều hướng để đổi tài khoản. Yêu cầu không giữ chỗ. Mỗi lượt xác nhận chỉ dành cho một yêu cầu. Chuyển phòng sang Đã thuê hoặc xóa tin cũng kết thúc các yêu cầu đang chờ của phòng đó. Khi cho thuê lại, chủ trọ cập nhật phòng thành Còn trống. Lịch sử cũ vẫn giữ kết quả tại thời điểm xét duyệt.

## Quản trị tài khoản (UC14–UC16)

Với bản 13 chức năng, chạy database/upgrade_admin.sql trên đúng cơ sở dữ liệu bằng tài khoản có quyền ALTER. Đăng nhập bằng Admin hiện có. Các phiên cũ cần đăng nhập lại.

Cài mới bằng phongtro.sql đã có cấu trúc cần thiết. Đăng ký một tài khoản sinh viên riêng chưa gửi yêu cầu, rồi chạy lệnh sau trong thư mục dự án, thay EMAIL bằng email vừa đăng ký.

    G:\xampp\php\php.exe database/first_admin.php EMAIL

Lệnh chỉ hoạt động khi chưa có Admin. Mở pages/admin.php sau khi đăng nhập để xem danh sách, khóa hoặc mở khóa và đổi vai trò. Việc cấp quyền Admin cần được cân nhắc vì giao diện bảo vệ mọi tài khoản Admin khỏi khóa hoặc hạ quyền. Tài khoản đang có tin chưa xóa hoặc yêu cầu chờ phải xử lý xong trước khi chuyển vai trò. Khóa tài khoản không tự gỡ tin.
