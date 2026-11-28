FROM php:8.3-fpm-alpine

# 1. Cài đặt các thư viện mở rộng bắt buộc cho code PHP
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions mysqli pdo_mysql gd zip opcache

# 2. Đặt thư mục làm việc và chép mã nguồn PHP vào
WORKDIR /var/www/html
COPY . .

# 3. Nạp luôn cấu hình php.ini (upload 2024M) vào thẳng PHP-FPM
COPY php.ini /usr/local/etc/php/conf.d/custom.ini

# 4. Tạo các thư mục lưu dữ liệu động và trao quyền cho user www-data
RUN mkdir -p cache upload xhr/logs && chown -R www-data:www-data cache upload xhr/logs

EXPOSE 9000
CMD ["php-fpm"]