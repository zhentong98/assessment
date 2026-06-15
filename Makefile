# ============================================================
# Q2 产品库存 API —— 一键自动化 / One-command automation
# 用法 / Usage:  make <目标>   例如 / e.g.  make setup
# 查看全部命令 / list all:      make help
# ============================================================

# 在 app 容器里执行的前缀 / prefix to run inside the app container
DC      = docker compose
EXEC    = $(DC) exec app
ARTISAN = $(EXEC) php artisan

.DEFAULT_GOAL := help

## help: 显示所有可用命令 / show all commands
help:
	@echo ""
	@echo "  Q2 产品库存 API —— 可用命令 / Available commands:"
	@echo ""
	@grep -E '^## ' $(MAKEFILE_LIST) | sed 's/## /  make /'
	@echo ""

## setup: 全新 clone 后一键初始化(首次用这个)/ first-time full setup
setup:
	@echo "==> 1/6 复制 .env / creating .env"
	@test -f .env || cp .env.example .env
	@echo "==> 2/6 构建并启动容器 / building & starting containers"
	$(DC) up -d --build
	@echo "==> 3/6 安装依赖 / installing composer dependencies"
	$(EXEC) composer install --no-interaction
	@echo "==> 4/6 生成应用密钥 / generating app key"
	$(ARTISAN) key:generate
	@echo "==> 5/6 修复 storage 权限 / fixing storage permissions"
	$(EXEC) chmod -R 777 storage bootstrap/cache
	@echo "==> 6/6 迁移 + 填充数据 / migrating + seeding"
	$(ARTISAN) migrate --seed --force
	@echo ""
	@echo "✅ 完成!访问 / done! open http://localhost:8000"

## up: 启动容器 / start containers
up:
	$(DC) up -d

## down: 停止容器 / stop containers
down:
	$(DC) down

## restart: 重启容器 / restart containers
restart:
	$(DC) restart

## build: 重新构建镜像 / rebuild images
build:
	$(DC) up -d --build

## ps: 查看容器状态 / show container status
ps:
	$(DC) ps

## logs: 查看日志(Ctrl+C 退出)/ tail logs
logs:
	$(DC) logs -f

## shell: 进入 app 容器 / open a shell in the app container
shell:
	$(EXEC) bash

## migrate: 跑迁移 / run migrations
migrate:
	$(ARTISAN) migrate

## fresh: 重建数据库 + 填充数据 / drop all, migrate fresh + seed
fresh:
	$(ARTISAN) migrate:fresh --seed

## seed: 仅填充数据 / run seeders only
seed:
	$(ARTISAN) db:seed

## test: 运行测试 / run the test suite
test:
	$(EXEC) php artisan test

## key: 生成应用密钥 / generate app key
key:
	$(ARTISAN) key:generate

## perms: 修复 storage 权限 / fix storage permissions
perms:
	$(EXEC) chmod -R 777 storage bootstrap/cache

.PHONY: help setup up down restart build ps logs shell migrate fresh seed test key perms
