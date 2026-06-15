-- 测试用独立数据库 / dedicated database for the test suite
-- MySQL 镜像首次初始化时自动执行 /docker-entrypoint-initdb.d 下的脚本
-- Scripts in /docker-entrypoint-initdb.d run on first container init.
CREATE DATABASE IF NOT EXISTS inventory_testing;
GRANT ALL PRIVILEGES ON inventory_testing.* TO 'laravel'@'%';
FLUSH PRIVILEGES;
