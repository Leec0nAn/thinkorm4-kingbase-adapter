# ThinkORM 4 金仓测试工程

## 准备环境

启动 MySQL、Oracle、SQL Server 三种兼容模式的金仓专用测试库。测试账号需能创建、读写和清理测试对象。MySQL 模式的测试账号还需能创建和删除隔离测试库。

以下以 Ubuntu 22.04 和 PHP 8.0 NTS 为例。若软件源没有所需 PHP 版本，参考 [Ubuntu PHP 软件源说明](https://launchpad.net/~ondrej/+archive/ubuntu/php)配置后再安装。

```bash
sudo apt update
sudo apt install php8.0-cli php8.0-xml php8.0-mbstring coreutils curl unzip
```

## 创建测试工程

在已安装 ThinkORM 4.0.51 的原项目根目录创建 `kingbase-driver/`。解压 `KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar`，将 `pdo_kdb.so` 和 `libkci.so.5` 放入该目录。以下命令在原项目根目录执行：

```bash
curl -fL https://getcomposer.org/download/2.11.3/composer.phar \
  -o /tmp/kingbase-composer-2.11.3.phar

php8.0 -d "extension=./kingbase-driver/pdo_kdb.so" \
  /tmp/kingbase-composer-2.11.3.phar create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/thinkorm4-kingbase-adapter/refs/heads/test/kingbase-integration/packages.json \
  kingbase/thinkorm4-kingbase-test
```

## 配置测试工程

在新建的 `thinkorm4-kingbase-test/` 目录打开终端，下载 PHPUnit。测试工程使用原项目 `kingbase-driver/` 中的驱动。

```bash
curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o kingbase-test-suite/runtime/installed/phpunit/phpunit-9.6.34.phar
```

编辑 `kingbase-test-suite/config/local.jsonc`，为 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver` 填写主机、端口、数据库名、账号和密码。

## 运行测试

在测试工程根目录执行以下命令。MySQL 原框架测试复用测试工程根目录的 `tests/orm/` 中的官方用例。

### 运行全部交付用例

```bash
kingbase-test-suite/runners/php80 /tmp/kingbase-composer-2.11.3.phar test
```

### 运行指定用例

在 `kingbase-test-suite/PLAN-INDEX.md` 中查找模式和测试类。例如，运行 MySQL 的数据库管理测试类：

```bash
kingbase-test-suite/runners/php80 kingbase-test-suite/runners/run_phpunit.php --run --delivery \
  --framework thinkorm4 --mode mysql --class DbManagerTest \
  --auto-isolated-database
```

结果保存在 `kingbase-test-suite/results/`。MySQL 原框架测试使用本轮新建的隔离库，测试结束后自动清理。
