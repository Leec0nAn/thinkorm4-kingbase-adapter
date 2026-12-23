<?php
namespace KingbaseTestSuite\Support;

class Bootstrap
{
    private static $loaded;
    private static $logStream;
    public static function sourceVariant()
    {
        return 'adapted';
    }
    public static function root() { return dirname(dirname(__DIR__)); }
    public static function localConfig()
    {
        $file = self::root() . '/config/local.jsonc';
        if (!is_readable($file)) throw new EnvironmentException('Cannot read test database configuration: ' . $file);
        // Treat quoted JSON strings as single tokens so comment markers inside a value stay intact.
        $json = preg_replace_callback('~"(?:[^"\\\\]++|\\\\.)*"|//[^\r\n]*|/\*.*?\*/~s', function ($token) {
            return $token[0][0] === '/' ? ' ' : $token[0];
        }, file_get_contents($file));
        $config = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($config) || !isset($config['targets']) || !is_array($config['targets'])) throw new EnvironmentException('Invalid test database configuration: ' . $file);
        // Blank entries are unconfigured; a checkout must not try to connect using placeholders.
        foreach ($config['targets'] as $key => $target) {
            if (!in_array($key, array('kingbase_mysql', 'kingbase_oracle', 'kingbase_sqlserver', 'kingbase_pg'), true)) {
                throw new EnvironmentException('Unsupported Kingbase test target: ' . $key);
            }
            if (!is_array($target)) throw new EnvironmentException('Invalid test target: ' . $key);
            if (empty($target['dsn'])) {
                foreach (array('hostname', 'database', 'username') as $field) {
                    if (!isset($target[$field]) || !is_string($target[$field]) || trim($target[$field]) === '') {
                        unset($config['targets'][$key]);
                        break;
                    }
                }
                if (!isset($target['hostport']) || filter_var($target['hostport'], FILTER_VALIDATE_INT, array(
                    'options' => array('min_range' => 1, 'max_range' => 65535),
                )) === false) {
                    unset($config['targets'][$key]);
                }
            }
        }
        if (!$config['targets']) throw new EnvironmentException('Configure a dedicated test database in ' . $file);
        return $config;
    }
    public static function sanitize($value)
    {
        if (is_array($value)) { foreach ($value as $key => $item) $value[$key] = self::sanitize($item); return $value; }
        if (is_resource($value)) return 'resource:' . get_resource_type($value);
        if (!is_string($value)) return $value;
        try {
            $targets = self::localConfig()['targets'];
        } catch (EnvironmentException $error) {
            // 无可用私有配置时仍可报告运行时或配置阻塞。
            return $value;
        }
        foreach ($targets as $target) {
            if (!empty($target['password'])) $value = str_replace($target['password'], '***', $value);
        }
        return $value;
    }
    public static function log($tag, $value)
    {
        $line = '[' . $tag . '] ' . json_encode(self::sanitize($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) . PHP_EOL;
        if (self::$logStream) {
            fwrite(self::$logStream, $line);
        } else {
            echo $line;
        }
    }
    public static function logTo($stream)
    {
        // 用例超时被终止时，已取得的 SQL 和存值证据不随 PHPUnit 输出缓冲丢失。
        self::$logStream = $stream;
    }
    public static function driverGuard()
    {
        $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $expected = array(
            'pdo_kdb.so' => 'ff3fcc51bb3f28e4ca63a9064b87aa237e5a954e8e8556d5defe3b1b4f55b255',
            'libkci.so.5' => '0a242ddc4fe55728ddd5966d3d158aa9b1bc5db4d36a9ca651d13177e503a3ff',
        );
        if ($version !== '8.0' || PHP_ZTS || !extension_loaded('pdo_kdb')) throw new EnvironmentException('Expected PHP8.0 NTS with the supplied current PDO_KDB');
        $mapped = array();
        foreach (file('/proc/self/maps') as $line) {
            // maps 前五列为固定字段，第六列为完整路径，不能按路径中的空格截断。
            $fields = preg_split('/\s+/', rtrim($line, "\n"), 6, PREG_SPLIT_NO_EMPTY);
            if (!isset($fields[5]) || $fields[5][0] !== '/') continue;
            $path = $fields[5];
            if (substr($path, -10) === ' (deleted)' && isset($expected[basename(substr($path, 0, -10))])) {
                throw new EnvironmentException('Mapped driver/library file has been deleted: ' . $path);
            }
            $name = basename($path);
            if (!isset($expected[$name])) continue;
            if (isset($mapped[$name]) && $mapped[$name] !== $path) {
                throw new EnvironmentException('Multiple driver/library copies mapped: ' . $name);
            }
            $mapped[$name] = $path;
        }
        $result = array();
        foreach ($mapped as $name => $path) {
            $hash = hash_file('sha256', $path);
            if ($hash !== $expected[$name]) throw new EnvironmentException('Wrong driver/library fingerprint: ' . $path);
            $result[$path] = $hash;
        }
        if (count($result) !== count($expected)) throw new EnvironmentException('Current driver/library pair is not fully mapped');
        return $result;
    }
    private static function installedOrmVersion($vendor)
    {
        $file = $vendor . '/composer/installed.json';
        if (!is_readable($file)) return null;
        $installed = json_decode(file_get_contents($file), true);
        foreach ($installed['packages'] ?? array() as $package) {
            if (($package['name'] ?? null) === 'topthink/think-orm' && is_string($package['version'] ?? null)) {
                return ltrim($package['version'], 'vV');
            }
        }
        return null;
    }

    private static function loadParentThinkOrm($parentVendor, $testVendor)
    {
        if (self::installedOrmVersion($parentVendor) !== '4.0.51') {
            throw new EnvironmentException('The parent project must use ThinkORM 4.0.51');
        }
        $orm = $parentVendor . '/topthink/think-orm';
        $helpers = array(
            $parentVendor . '/topthink/think-helper/src/helper.php',
            $parentVendor . '/topthink/think-validate/src/helper.php',
            $orm . '/src/helper.php',
            $orm . '/stubs/load_stubs.php',
        );
        foreach (array_merge(array($orm . '/src/Model.php'), $helpers) as $file) {
            if (!is_readable($file)) throw new EnvironmentException('Incomplete parent ThinkORM dependencies: ' . $file);
        }

        // Use the existing project's ORM without booting the application itself.
        // Kingbase classes are loaded only from the test package's adapter.
        $testVendor = realpath($testVendor);
        $adapterRoot = $testVendor . '/kingbase/thinkorm4-kingbase/src/';
        $classMap = require $testVendor . '/composer/autoload_classmap.php';
        $adapterClasses = array_filter($classMap, function ($file) use ($adapterRoot) {
            return strpos($file, $adapterRoot) === 0;
        });
        if (!isset($adapterClasses['think\\db\\connector\\Kingbase'])) {
            throw new EnvironmentException('The test adapter is missing from the Composer class map');
        }
        $maps = array(
            'think\\' => array($orm . '/src', $parentVendor . '/topthink/think-helper/src',
                $parentVendor . '/topthink/think-validate/src', $parentVendor . '/topthink/think-container/src'),
            'Psr\\Log\\' => array($parentVendor . '/psr/log/src'),
            'Psr\\SimpleCache\\' => array($parentVendor . '/psr/simple-cache/src'),
            'Psr\\Container\\' => array($parentVendor . '/psr/container/src'),
        );
        spl_autoload_register(function ($class) use ($maps, $adapterClasses) {
            if (isset($adapterClasses[$class])) {
                require_once $adapterClasses[$class];
                return;
            }
            foreach ($maps as $prefix => $dirs) {
                if (strpos($class, $prefix) !== 0) continue;
                foreach ($dirs as $dir) {
                    $file = $dir . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                    if (is_file($file)) { require_once $file; return; }
                }
            }
        }, true, true);
        foreach ($helpers as $file) require_once $file;
    }

    public static function loadFramework($framework)
    {
        if ($framework !== 'thinkorm4') throw new \InvalidArgumentException('Unknown framework: ' . $framework);
        if (self::$loaded) return;
        if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 0) throw new EnvironmentException('ThinkORM 4 requires the PHP8.0 test runtime');
        $testVendor = dirname(self::root()) . '/vendor';
        $autoload = $testVendor . '/autoload.php';
        if (!is_readable($autoload)) {
            throw new EnvironmentException('Run composer install in the test project to load ThinkORM and the Kingbase adapter');
        }
        $parentVendor = dirname(dirname(self::root())) . '/vendor';
        if (is_dir($parentVendor . '/topthink/think-orm')) {
            self::loadParentThinkOrm($parentVendor, $testVendor);
        } else {
            require_once $autoload;
        }
        require_once __DIR__ . '/OrmFixtureModel.php';
        self::$loaded = $framework;
    }
}
