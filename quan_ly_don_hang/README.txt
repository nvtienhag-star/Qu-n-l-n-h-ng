ORDERLY - QUẢN LÝ ĐƠN HÀNG

CHẠY TRÊN MÁY WINDOWS MỚI
1. Tải hoặc clone dự án về máy.
2. Chạy start-server.bat. Nếu máy chưa có PHP phù hợp, file tự tải PHP 8.3 portable.
   Máy cần kết nối Internet lần đầu để tải PHP; không cần WinGet hay quyền admin.
3. File bat tự mở trang đăng nhập ở một cổng còn trống và in địa chỉ đó ra cửa sổ lệnh.

ỨNG DỤNG DÙNG SQLITE
- Không cần cài MySQL hay tạo database thủ công.
- start-server.bat tự tạo database SQLite và dữ liệu ban đầu ở data/qldonhang.sqlite.
- PHP portable được tải vào .runtime/php nếu máy chưa có PHP phù hợp.
- Dữ liệu được lưu trên máy trong thư mục data và không đẩy lên GitHub.
- Chạy lại start-server.bat không xóa đơn hàng hay dữ liệu đã sửa.
- PHP cần có extension pdo_sqlite và sqlite3; file bat sẽ kiểm tra trước khi chạy.

ĐĂNG NHẬP MẶC ĐỊNH
- Admin: admin / admin12345.
- Khách thử nghiệm: KH01 / 1.

Chức năng: quản lý đơn hàng, khách hàng, sản phẩm, tồn kho, báo cáo và xuất CSV.
