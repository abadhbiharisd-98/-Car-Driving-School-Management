<?php
if(!defined('DB_SERVER')){
    require_once(__DIR__ . "/../initialize.php");
}

// Disable mysqli exception mode in PHP 8.1+ so failed queries return false instead of throwing fatal uncaught exceptions
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

/**
 * Result wrapper mimicking mysqli_result for Cloudflare D1 REST responses
 */
class D1Result {
    public $num_rows = 0;
    private $rows = array();
    private $cursor = 0;

    public function __construct($rows = array()) {
        $this->rows = is_array($rows) ? array_values($rows) : array();
        $this->num_rows = count($this->rows);
        $this->cursor = 0;
    }

    public function fetch_assoc() {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetch_row() {
        $assoc = $this->fetch_assoc();
        return $assoc !== null ? array_values($assoc) : null;
    }

    public function fetch_array($mode = 3) {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === 1) { // MYSQLI_ASSOC
            return $assoc;
        }
        if ($mode === 2) { // MYSQLI_NUM
            return array_values($assoc);
        }
        // MYSQLI_BOTH
        $both = $assoc;
        $i = 0;
        foreach ($assoc as $v) {
            $both[$i++] = $v;
        }
        return $both;
    }

    public function data_seek($offset = 0) {
        $offset = (int)$offset;
        if ($offset >= 0 && $offset <= $this->num_rows) {
            $this->cursor = $offset;
            return true;
        }
        return false;
    }

    public function free() {
        $this->rows = array();
        $this->num_rows = 0;
        $this->cursor = 0;
    }

    public function free_result() {
        $this->free();
    }
}

/**
 * Connection wrapper mimicking mysqli for Cloudflare D1 REST API
 */
class D1Connection {
    public $connect_errno = 0;
    public $connect_error = null;
    public $error = '';
    public $errno = 0;
    public $insert_id = 0;
    public $affected_rows = 0;

    private $account_id;
    private $database_id;
    private $api_token;
    private $endpoint;

    public function __construct($account_id, $database_id, $api_token) {
        $this->account_id  = trim((string)$account_id);
        $this->database_id = trim((string)$database_id);
        $this->api_token   = trim((string)$api_token);

        if (empty($this->account_id) || empty($this->database_id) || empty($this->api_token)) {
            $this->connect_errno = 1045;
            $this->connect_error = 'Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN) are incomplete.';
            return;
        }

        $this->endpoint = "https://api.cloudflare.com/client/v4/accounts/{$this->account_id}/d1/database/{$this->database_id}/query";
    }

    public function real_escape_string($str) {
        if ($str === null) {
            return '';
        }
        $str = str_replace("\0", '', (string)$str);
        return str_replace("'", "''", $str);
    }

    public function escape_string($str) {
        return $this->real_escape_string($str);
    }

    public function set_charset($charset) {
        return true;
    }

    public function options($option, $value) {
        return true;
    }

    public function close() {
        return true;
    }

    private function splitTopLevelArgs($str) {
        $args = array();
        $cur = '';
        $in_quote = false;
        $quote_char = '';
        $depth = 0;
        $len = strlen($str);

        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($in_quote) {
                $cur .= $ch;
                if ($ch === $quote_char) {
                    if ($i + 1 < $len && $str[$i + 1] === $quote_char) {
                        $cur .= $str[$i + 1];
                        $i++;
                    } elseif ($i > 0 && $str[$i - 1] !== '\\') {
                        $in_quote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $in_quote = true;
                    $quote_char = $ch;
                    $cur .= $ch;
                } elseif ($ch === '(') {
                    $depth++;
                    $cur .= $ch;
                } elseif ($ch === ')') {
                    $depth--;
                    $cur .= $ch;
                } elseif ($ch === ',' && $depth === 0) {
                    $args[] = trim($cur);
                    $cur = '';
                    continue;
                } else {
                    $cur .= $ch;
                }
            }
        }
        if (trim($cur) !== '') {
            $args[] = trim($cur);
        }
        return $args;
    }

    private function translateSql($sql, &$synthetic_result = null) {
        $trimmed = trim($sql);
        if ($trimmed === '') {
            $synthetic_result = true;
            return null;
        }

        // Ignore MySQL-only session directives & conditional comments
        if (preg_match('/^\/\*!.*\*\/;?$/s', $trimmed) ||
            preg_match('/^SET\s+(SESSION|FOREIGN_KEY_CHECKS|SQL_MODE|AUTOCOMMIT|time_zone|NAMES)\b/i', $trimmed)) {
            $synthetic_result = true;
            return null;
        }

        // Emulate SHOW STATUS LIKE 'Ssl_cipher'
        if (preg_match('/^SHOW\s+STATUS\s+LIKE\s+[\'"]Ssl_cipher[\'"]\s*;?$/i', $trimmed)) {
            $synthetic_result = new D1Result(array(
                array('Variable_name' => 'Ssl_cipher', 'Value' => 'TLSv1.3 (Cloudflare D1 HTTPS)')
            ));
            return null;
        }

        // Translate SHOW TABLES LIKE 'table_name'
        if (preg_match('/^SHOW\s+TABLES\s+LIKE\s+[\'"]([^\'"]+)[\'"]\s*;?$/i', $trimmed, $m)) {
            $tbl = $this->real_escape_string($m[1]);
            return "SELECT name FROM sqlite_master WHERE type='table' AND name='{$tbl}'";
        }

        // Translate SHOW TABLES
        if (preg_match('/^SHOW\s+TABLES\s*;?$/i', $trimmed)) {
            return "SELECT name FROM sqlite_master WHERE type='table'";
        }

        // Translate MySQL `INSERT [INTO] tbl SET col='val', ...` to standard `INSERT INTO tbl (cols) VALUES (vals)`
        if (preg_match('/^INSERT\s+(?:INTO\s+)?(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+?)\s*;?$/is', $trimmed, $m)) {
            $table = $m[1];
            $pairs = $this->splitTopLevelArgs($m[2]);
            $cols = array();
            $vals = array();
            foreach ($pairs as $pair) {
                $eqPos = strpos($pair, '=');
                if ($eqPos !== false) {
                    $col = trim(substr($pair, 0, $eqPos));
                    $val = trim(substr($pair, $eqPos + 1));
                    $cols[] = $col;
                    $vals[] = $val;
                }
            }
            if (!empty($cols)) {
                $trimmed = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
            }
        }

        // Translate unix_timestamp(...)
        $trimmed = preg_replace('/\bunix_timestamp\s*\(\s*CURRENT_TIMESTAMP\s*\)/i', "CAST(strftime('%s', 'now') AS INTEGER)", $trimmed);
        $trimmed = preg_replace('/\bunix_timestamp\s*\(\s*([^)]+)\s*\)/i', "CAST(strftime('%s', $1) AS INTEGER)", $trimmed);

        // Translate ORDER BY RAND()
        $trimmed = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $trimmed);

        // Translate CONCAT(a, b, ...) -> (COALESCE(a,'') || COALESCE(b,'') || ...)
        $offset = 0;
        while (preg_match('/\bCONCAT\s*\(/i', $trimmed, $cm, PREG_OFFSET_CAPTURE, $offset)) {
            $start = $cm[0][1];
            $openParen = strpos($trimmed, '(', $start);
            $len = strlen($trimmed);
            $depth = 0;
            $in_quote = false;
            $quote_char = '';
            $closeParen = -1;

            for ($i = $openParen; $i < $len; $i++) {
                $ch = $trimmed[$i];
                if ($in_quote) {
                    if ($ch === $quote_char) {
                        if ($i + 1 < $len && $trimmed[$i + 1] === $quote_char) {
                            $i++;
                        } elseif ($i > 0 && $trimmed[$i - 1] !== '\\') {
                            $in_quote = false;
                        }
                    }
                } else {
                    if ($ch === "'" || $ch === '"') {
                        $in_quote = true;
                        $quote_char = $ch;
                    } elseif ($ch === '(') {
                        $depth++;
                    } elseif ($ch === ')') {
                        $depth--;
                        if ($depth === 0) {
                            $closeParen = $i;
                            break;
                        }
                    }
                }
            }

            if ($closeParen === -1) {
                break;
            }

            $inner = substr($trimmed, $openParen + 1, $closeParen - $openParen - 1);
            $parts = $this->splitTopLevelArgs($inner);
            $coalesced = array();
            foreach ($parts as $p) {
                $coalesced[] = "COALESCE({$p}, '')";
            }
            $replacement = '(' . implode(' || ', $coalesced) . ')';
            $trimmed = substr($trimmed, 0, $start) . $replacement . substr($trimmed, $closeParen + 1);
            $offset = $start + strlen($replacement);
        }

        return $trimmed;
    }

    private function executeHttp($payloadJson) {
        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $this->api_token,
                    'Content-Type: application/json'
                ),
                CURLOPT_POSTFIELDS => $payloadJson,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 10
            ));
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                return array(null, 0, 'cURL error: ' . $curl_err);
            }
            return array($response, $http_code, null);
        }

        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => "Authorization: Bearer {$this->api_token}\r\nContent-Type: application/json\r\n",
                'content' => $payloadJson,
                'timeout' => 20,
                'ignore_errors' => true
            )
        ));
        $response = @file_get_contents($this->endpoint, false, $ctx);
        if ($response === false) {
            return array(null, 0, 'HTTP request to Cloudflare D1 failed.');
        }
        $http_code = 200;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('/^HTTP\/\S+\s+(\d+)/', $hdr, $hm)) {
                    $http_code = (int)$hm[1];
                }
            }
        }
        return array($response, $http_code, null);
    }

    public function query($sql) {
        $this->error = '';
        $this->errno = 0;
        $this->insert_id = 0;
        $this->affected_rows = 0;

        if ($this->connect_errno) {
            $this->error = $this->connect_error;
            return false;
        }

        $synthetic = null;
        $translated = $this->translateSql($sql, $synthetic);
        if ($translated === null) {
            return $synthetic;
        }

        $payload = json_encode(array('sql' => $translated));
        list($raw, $http_code, $net_err) = $this->executeHttp($payload);

        if ($net_err !== null) {
            $this->error = $net_err;
            $this->connect_error = $net_err;
            error_log('Cloudflare D1 Network Error: ' . $net_err);
            return false;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['success'])) {
            $err_msg = 'Cloudflare D1 query failed';
            if (!empty($decoded['errors'][0]['message'])) {
                $err_msg = $decoded['errors'][0]['message'];
            } elseif ($http_code >= 400) {
                $err_msg = "HTTP {$http_code} from Cloudflare D1";
            }
            $this->error = $err_msg;
            if ($http_code === 401 || $http_code === 403) {
                $this->connect_errno = $http_code;
                $this->connect_error = $err_msg;
            }
            error_log("Cloudflare D1 SQL Error ({$err_msg}): " . $translated);
            return false;
        }

        $first = isset($decoded['result'][0]) ? $decoded['result'][0] : null;
        if (!$first || empty($first['success'])) {
            $this->error = $first['error'] ?? 'D1 execution failed';
            error_log("Cloudflare D1 Statement Error ({$this->error}): " . $translated);
            return false;
        }

        $meta = isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : array();
        $this->insert_id = isset($meta['last_row_id']) ? (int)$meta['last_row_id'] : 0;
        $this->affected_rows = isset($meta['changes']) ? (int)$meta['changes'] : 0;

        $is_read = (bool)preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $translated);
        if ($is_read) {
            $rows = isset($first['results']) && is_array($first['results']) ? $first['results'] : array();
            return new D1Result($rows);
        }

        return true;
    }

    public function ping() {
        $res = $this->query('SELECT 1 AS ok');
        return ($res instanceof D1Result);
    }
}

if (!function_exists('db_is_connected')) {
    function db_is_connected($conn) {
        return ($conn && (($conn instanceof mysqli) || ($conn instanceof D1Connection)) && empty($conn->connect_error) && !@$conn->connect_errno);
    }
}

if (!function_exists('db_is_result')) {
    function db_is_result($res) {
        return ($res && (($res instanceof mysqli_result) || ($res instanceof D1Result)));
    }
}

class DBConnection{
    private $host;
    private $username;
    private $password;
    private $database;
    private $port;
    private $ssl;
    
    public $conn;
    public $connect_error = null;
    
    public function __construct(){
        if (function_exists('mysqli_report')) {
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        // Primary: Cloudflare D1 Edge Database
        if (defined('USE_CF_D1') && USE_CF_D1) {
            $this->conn = new D1Connection(CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN);
            if ($this->conn->connect_errno) {
                $this->connect_error = $this->conn->connect_error;
            }
            return;
        }

        // Fallback: MySQL / Aiven Cloud MySQL
        $this->host     = defined('DB_SERVER') ? DB_SERVER : 'localhost';
        $this->username = defined('DB_USERNAME') ? DB_USERNAME : 'root';
        $this->password = defined('DB_PASSWORD') ? DB_PASSWORD : '';
        $this->database = defined('DB_NAME') ? DB_NAME : 'cdsms_db';
        $this->port     = defined('DB_PORT') ? (int)DB_PORT : 3306;
        $this->ssl      = defined('DB_SSL') ? (bool)DB_SSL : false;

        if (!isset($this->conn) || !$this->conn) {
            $this->conn = mysqli_init();
            if (!$this->conn) {
                $this->connect_error = "mysqli_init initialization failed";
                error_log($this->connect_error);
                return;
            }

            // Set connection timeout
            $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);

            $flags = 0;
            // Aiven Cloud enforces SSL (require_secure_transport=ON)
            if ($this->ssl || $this->port !== 3306 || strpos($this->host, 'aivencloud.com') !== false) {
                if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                    $this->conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                }
                $this->conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
                $flags |= MYSQLI_CLIENT_SSL;
            }

            try {
                $connected = @$this->conn->real_connect(
                    $this->host,
                    $this->username,
                    $this->password,
                    $this->database,
                    $this->port,
                    NULL,
                    $flags
                );

                if (!$connected) {
                    // Fallback attempt without SSL just in case local localhost
                    if ($flags & MYSQLI_CLIENT_SSL) {
                        $this->conn = mysqli_init();
                        $connected = @$this->conn->real_connect(
                            $this->host,
                            $this->username,
                            $this->password,
                            $this->database,
                            $this->port
                        );
                    }
                }

                if (!$connected) {
                    $this->connect_error = mysqli_connect_error();
                    error_log("Aiven/MySQL Connection error: " . $this->connect_error);
                } else {
                    $this->conn->set_charset("utf8mb4");
                }
            } catch (Throwable $e) {
                $this->connect_error = $e->getMessage();
                error_log("Aiven/MySQL Exception during real_connect: " . $this->connect_error);
            }
        }
    }

    public function isConnected(){
        return db_is_connected($this->conn) && empty($this->connect_error);
    }

    public function __destruct(){
        if ($this->conn instanceof mysqli && !@$this->conn->connect_errno) {
            @$this->conn->close();
        }
    }
}
?>