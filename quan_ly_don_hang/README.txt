ORDERLY - QUẢN LÝ ĐƠN HÀNG

CÀI ĐẶT
1. Đảm bảo dịch vụ MySQL đang chạy.
2. Cập nhật tài khoản MySQL trong config.php và install.php nếu cần.
3. Chạy start-server.bat.
4. Mở http://localhost:8000/install.php một lần để tạo/cập nhật database và dữ liệu mẫu.
5. Khách đăng nhập tại http://localhost:8000/login.php để đặt hàng, theo dõi hoặc hủy đơn trong khu vực khách hàng.
6. Cả hai vai đăng nhập tại http://localhost:8000/login.php; hệ thống tự chuyển theo vai trò.
7. Admin mở tab Sản phẩm để nhập số lượng tồn kho ban đầu; đơn đặt hàng sẽ trừ kho và đơn bị hủy sẽ nhập lại kho.

TÀI KHOẢN ADMIN MẶC ĐỊNH
Tên đăng nhập: admin
Mật khẩu: admin12345

TÀI KHOẢN KHÁCH THỬ NGHIỆM
Tên đăng nhập: KH01
Mật khẩu: 1

CẤU TRÚC DATABASE (5 BẢNG)
- don_hang: thông tin và trạng thái đơn.
- khach_hang: hồ sơ liên hệ được liên kết với tài khoản khách.
- san_pham: sản phẩm khách có thể đặt.
- chi_tiet_don_hang: sản phẩm, số lượng và giá tại thời điểm đặt.
- nguoi_dung: tài khoản admin/khách, phân quyền bằng vai_tro, mật khẩu lưu dạng hash.

CHỨC NĂNG
- Khách đăng nhập để đặt hàng, theo dõi đơn và hủy đơn đang chờ xử lý.
- Admin quản lý đơn và sản phẩm; tìm kiếm, cập nhật tồn kho, giá, trạng thái bán bằng Ajax.
- Dashboard, khách hàng, báo cáo và xuất CSV dành cho admin.
- Giao diện dùng font Arial (sans-serif).

CƠ SỞ DỮ LIỆU CŨ
Chạy lại install.php để bổ sung các bảng mới và chuyển thông tin đơn/khách/sản phẩm hiện có. Các đơn hàng cũ được giữ lại.
