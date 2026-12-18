<?php
$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );
if(!defined('dev_data')) define('dev_data', $dev_data);

// Dynamic Base URL detection with BASE_URL environment variable override
if(!defined('base_url')){
    $env_base_url = getenv('BASE_URL');
    if(!empty($env_base_url)){
        define('base_url', rtrim($env_base_url, '/').'/');
    } else {
        $proto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                 (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        
        $host = !empty($_SERVER['HTTP_X_FORWARDED_HOST']) ? $_SERVER['HTTP_X_FORWARDED_HOST'] : 
               (!empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
        
        // Handle comma-separated host list if chained proxies
        if (strpos($host, ',') !== false) {
            $host = trim(explode(',', $host)[0]);
        }

        // Strip internal port 10000 if leaked into HTTP_HOST behind reverse proxy
        if (strpos($host, ':10000') !== false) {
            $host = str_replace(':10000', '', $host);
        }

        $doc_root = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '';
        $app_dir  = str_replace('\\', '/', __DIR__);
        $sub_dir  = '';
        if(!empty($doc_root) && strpos($app_dir, $doc_root) === 0){
            $sub_dir = trim(substr($app_dir, strlen($doc_root)), '/');
        }
        $base_path = empty($sub_dir) ? '/' : '/' . $sub_dir . '/';
        define('base_url', $proto . '://' . $host . $base_path);
    }
}

// Cloudflare D1 Configuration (Primary Cloud Database if configured)
$cf_api_token      = trim((string)(getenv('CF_API_TOKEN') ?: ''));
$cf_account_id     = trim((string)(getenv('CF_ACCOUNT_ID') ?: ''));
$cf_d1_database_id = trim((string)(getenv('CF_D1_DATABASE_ID') ?: (getenv('CF_DATABASE_ID') ?: '')));
$use_cf_d1         = (!empty($cf_api_token) && !empty($cf_account_id) && !empty($cf_d1_database_id));

if(!defined('CF_API_TOKEN'))      define('CF_API_TOKEN', $cf_api_token);
if(!defined('CF_ACCOUNT_ID'))     define('CF_ACCOUNT_ID', $cf_account_id);
if(!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', $cf_d1_database_id);
if(!defined('USE_CF_D1'))         define('USE_CF_D1', $use_cf_d1);

// Legacy MySQL Configuration (Fallback if Cloudflare D1 env vars are not set)
$db_server   = getenv('DB_SERVER') ?: (getenv('DB_HOST') ?: 'localhost');
$db_port     = getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306;
$db_username = getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: 'root');
$db_password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
$db_name     = getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: 'cdsms_db');

// SSL detection: default enabled for Aiven / non-default ports, or explicitly via DB_SSL env
$db_ssl_env = getenv('DB_SSL');
if ($db_ssl_env !== false) {
    $db_ssl = filter_var($db_ssl_env, FILTER_VALIDATE_BOOLEAN);
} else {
    $db_ssl = ($db_port !== 3306 || strpos($db_server, 'aivencloud.com') !== false);
}

if(!defined('DB_SERVER'))   define('DB_SERVER', $db_server);
if(!defined('DB_PORT'))     define('DB_PORT', $db_port);
if(!defined('DB_USERNAME')) define('DB_USERNAME', $db_username);
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', $db_password);
if(!defined('DB_NAME'))     define('DB_NAME', $db_name);
if(!defined('DB_SSL'))      define('DB_SSL', $db_ssl);
?>