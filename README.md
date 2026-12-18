# ThinkORM 4 的 KingbaseES 方言包

适用于已使用原版 ThinkORM 4 的项目，包括 ThinkPHP 8 项目。本包通过 Composer 安装，提供金仓连接器和 SQL 方言，不替换现有框架或 ORM。

## 准备 PHP 和金仓驱动

使用 PHP 8.0 或更高版本。选择与 PHP 版本、TS/NTS、操作系统及架构匹配的 PDO_KDB 驱动包。以 Linux 为例，解压后按驱动说明安装客户端库（如 `libkci.so.5`），将 `pdo_kdb.so` 放入 PHP 扩展目录。

运行 `php --ini` 找到命令行 PHP 的配置文件，在其中启用扩展：

```ini
extension=pdo_kdb.so
```

检查输出是否包含 `kdb`：

```bash
php -r 'print_r(PDO::getAvailableDrivers());'
```

如果应用由 PHP-FPM 或 Apache 运行，也在应用实际使用的 PHP 配置中启用 PDO_KDB，并重启对应服务。

## 安装

在已有项目根目录执行以下命令，Composer 将安装与当前项目兼容的最新稳定版本：

```bash
composer config repositories.kingbase-adapter vcs https://github.com/Leec0nAn/thinkorm4-kingbase-adapter.git
composer require kingbase/thinkorm4-kingbase
```

已安装的项目可执行 `composer update kingbase/thinkorm4-kingbase` 更新适配包。

如果项目已使用带金仓连接器的 ThinkORM 适配分支，不要同时安装此包。

## 新增金仓连接

在 ThinkPHP 8 的 `config/database.php` 中，把下面这一项加入 `connections`，保留现有的 `default` 和原数据库连接：

```php
'kingbase' => [
    'type'     => 'kingbase',
    'hostname' => '金仓主机',
    'hostport' => '金仓端口',
    'database' => '数据库名',
    'username' => '数据库账号',
    'password' => getenv('KES_PASSWORD') ?: '',
    'kingbase_mode' => 'auto',
],
```

在应用运行环境中设置 `KES_PASSWORD`，也可以沿用项目现有的密钥配置方式。

三种兼容模式都使用 `type => 'kingbase'`。省略 `kingbase_mode` 或设为 `auto` 时自动识别。需要校验目标实例模式时，填 `mysql`、`oracle` 或 `sqlserver`，例如连接 Oracle 兼容实例时填写 `'kingbase_mode' => 'oracle'`。这项配置不会切换数据库模式；与实例实际模式不符时，连接会报错。

## 增删改查

在应用代码中用 `Db::connect('kingbase')` 显式选用金仓连接。示例使用测试库中已有的 `kes_demo_user` 表（普通整数主键 `id`、字符列 `name`），编号应尚未使用。表名和字段名按实际定义填写。

```php
use think\facade\Db;

$connection = Db::connect('kingbase');
$connection->table('kes_demo_user')->insert(['id' => 123, 'name' => '张三']);
$user = $connection->table('kes_demo_user')->where('id', 123)->find();
$connection->table('kes_demo_user')->where('id', 123)->update(['name' => '李四']);
$connection->table('kes_demo_user')->where('id', 123)->delete();
```

## 事务

事务内使用同一连接。回调正常结束时提交，抛出异常时回滚。

```php
$connection->transaction(static function () use ($connection) {
    $connection->table('kes_demo_user')->insert(['id' => 124, 'name' => '张三']);
    $connection->table('kes_demo_user')->where('id', 124)->update(['name' => '李四']);
});
```

## 版本验证与来源

`v1.0.2` 修复批量写入字段对齐、空条件更新与删除、NULL 参数处理、乐观锁冲突、SQL 生成与分页及查询缓存问题，已通过三种兼容模式的回归测试。

`v1.0.1` 同步[适配分支的六项修复](https://github.com/Leec0nAn/think-orm-kingbase/commit/db12ac6694f1f77f6c022d369f7043808a3248ef)：表定位和字段元数据、位串绑定、BLOB SQL 预览、连接初始化校验，以及 Oracle 批量写入的列名对齐。

`v1.0.0` 的 12 个金仓适配文件来自 [适配分支提交 c936ba1](https://github.com/Leec0nAn/think-orm-kingbase/commit/c936ba10dac760aac0e2707d7b30dff4107736e8)，与 `v0.1.0` 的适配源码一致。已在 PHP 8.0.30、ThinkPHP 8.1.4、原版 ThinkORM 4.0.51 的组合中验证独立安装和三种兼容模式的基本读写；应用原有连接无需改动。

## 卸载

先撤销新加的连接配置和使用它的调用，再执行 `composer remove kingbase/thinkorm4-kingbase`。如果之前添加过 VCS 来源，也可以执行 `composer config --unset repositories.kingbase-adapter` 移除它。
