# Luna - Hệ thống quản lý tài liệu

Luna là một hệ thống quản lý tài liệu được phát triển bằng PHP, hỗ trợ quản lý tài liệu đến và đi, tích hợp với Zalo chatbot.

## Tính năng chính

- 📄 **Quản lý tài liệu**: Quản lý tài liệu đến và đi
- 🏢 **Quản lý công ty**: Quản lý thông tin các công ty đối tác
- 📂 **Phân loại tài liệu**: Hệ thống phân loại tài liệu theo danh mục
- 🤖 **Tích hợp Zalo**: Chatbot Zalo để tương tác với người dùng
- 📊 **Dashboard**: Giao diện quản lý tổng quan
- 🔐 **Xác thực người dùng**: Hệ thống đăng nhập bảo mật

## Công nghệ sử dụng

- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **PDF Viewer**: PDF.js
- **Chatbot**: Zalo Bot API

## Yêu cầu hệ thống

- PHP 7.4 hoặc cao hơn
- MySQL 5.7 hoặc MariaDB 10.2+
- Apache/Nginx web server
- XAMPP (khuyến nghị cho development)

## Cài đặt

1. **Clone repository**
   ```bash
   git clone https://github.com/yourusername/luna.git
   cd luna
   ```

2. **Cấu hình database**
   - Import file `install/db.sql` vào MySQL
   - Cập nhật thông tin database trong `config/database.php`

3. **Cấu hình Zalo (tùy chọn)**
   - Cập nhật token Zalo trong `modules/zalo/config.php`

4. **Cấu hình web server**
   - Đặt thư mục gốc vào web root
   - Đảm bảo quyền ghi cho thư mục `data/`

## Cấu trúc thư mục

```
luna/
├── assets/                 # Tài nguyên tĩnh (CSS, JS, hình ảnh)
├── config/                 # File cấu hình
├── control_*.php          # File điều khiển chính
├── data/                  # Thư mục lưu trữ tài liệu
├── install/               # Script cài đặt database
├── lang/                  # File ngôn ngữ
├── modules/               # Các module chức năng
│   ├── auth/              # Xác thực người dùng
│   ├── category/          # Quản lý danh mục
│   ├── company/           # Quản lý công ty
│   ├── incoming/          # Tài liệu đến
│   ├── outgoing/          # Tài liệu đi
│   └── zalo/              # Tích hợp Zalo
├── profile_*.php          # Trang hồ sơ
└── *.php                  # File chính
```

## Sử dụng

1. **Truy cập hệ thống**
   - Mở trình duyệt và truy cập `http://localhost/luna`
   - Đăng nhập với tài khoản admin

2. **Quản lý tài liệu**
   - Upload tài liệu mới
   - Phân loại theo danh mục
   - Gán cho công ty tương ứng

3. **Tích hợp Zalo**
   - Cấu hình webhook Zalo
   - Sử dụng chatbot để tìm kiếm tài liệu

## API Endpoints

- `POST /modules/incoming/upload_handler.php` - Upload tài liệu đến
- `POST /modules/outgoing_service.php` - Xử lý tài liệu đi
- `POST /zalo_webhook.php` - Webhook Zalo chatbot

## Đóng góp

1. Fork repository
2. Tạo branch mới (`git checkout -b feature/AmazingFeature`)
3. Commit thay đổi (`git commit -m 'Add some AmazingFeature'`)
4. Push lên branch (`git push origin feature/AmazingFeature`)
5. Tạo Pull Request

## License

Dự án này được phân phối dưới MIT License. Xem file `LICENSE` để biết thêm thông tin.

## Liên hệ

- Tác giả: [Tên của bạn]
- Email: [email@example.com]
- GitHub: [@yourusername](https://github.com/yourusername)

## Changelog

### v1.0.0
- Phiên bản đầu tiên
- Quản lý tài liệu cơ bản
- Tích hợp Zalo chatbot
- Giao diện quản lý
