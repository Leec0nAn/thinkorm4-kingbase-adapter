# ThinkORM 4 金仓测试工程

## 准备环境

启动 MySQL、Oracle、SQL Server 三种兼容模式的金仓专用测试库。测试账号需能创建、读写和清理测试对象。MySQL 模式的测试账号还需能创建和删除隔离测试库。

在 Ubuntu 22.04 上安装 PHP 8.0 NTS 和测试工具。软件源未提供该版本时，先按 [PHP 软件源配置说明](https://packages.sury.org/php/README.txt) 添加软件源。

```bash
sudo apt update
sudo apt install php8.0-cli php8.0-xml php8.0-mbstring coreutils curl unzip
```

## 创建并配置测试工程

在已安装 ThinkORM 4.0.51 的项目根目录创建 `kingbase-driver/`。解压 `KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar`，将 `pdo_kdb.so` 和 `libkci.so.5` 放入该目录。

在原项目根目录打开终端，创建测试工程：

```bash
curl -fL https://getcomposer.org/download/2.11.3/composer.phar \
  -o /tmp/kingbase-composer-2.11.3.phar

php8.0 -d "extension=./kingbase-driver/pdo_kdb.so" \
  /tmp/kingbase-composer-2.11.3.phar create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/thinkorm4-kingbase-adapter/test-v1.0.4/packages.json \
  kingbase/thinkorm4-kingbase-test thinkorm4-kingbase-test 1.0.4

```

在新建的 `thinkorm4-kingbase-test/` 目录打开终端，下载 PHPUnit：

```bash
curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o kingbase-test-suite/runtime/installed/phpunit/phpunit-9.6.34.phar
```

编辑 `kingbase-test-suite/config/local.jsonc`，在 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver` 中填写对应的主机、端口、数据库名、账号和密码。

## 运行测试

在测试工程根目录运行全部用例。启动器直接使用原项目 `kingbase-driver/` 中的驱动：

```bash
kingbase-test-suite/runners/php80 /tmp/kingbase-composer-2.11.3.phar test
```

运行指定用例，例如验证 MySQL 模式的连接。兼容模式和用例编号见[用例索引](kingbase-test-suite/PLAN-INDEX.md)。

```bash
php8.0 kingbase-test-suite/runners/run_phpunit.php --run --delivery \
  --framework thinkorm4 --mode mysql --case '2.2.1@thinkorm4'
```

结果保存在 `kingbase-test-suite/results/`。
