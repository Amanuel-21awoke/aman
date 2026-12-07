<?php
mysqli_report(MYSQLI_REPORT_OFF);

function get_env_var($key, $default = null) {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    return $default;
}

$host   = get_env_var('DB_HOST', 'localhost');
$user   = get_env_var('DB_USER', 'root');
$pass   = get_env_var('DB_PASS', '');
$dbname = get_env_var('DB_NAME', 'injibara_training_hub');
$port   = (int) get_env_var('DB_PORT', 3306);

$conn = mysqli_init();
if (!$conn) {
    die("Database initialization failed.");
}

$sslCa = get_env_var('DB_SSL_CA');
$sslEnabled = strtolower((string) get_env_var('DB_SSL', 'false'));

if ($sslCa && file_exists($sslCa)) {
    $conn->ssl_set(null, null, $sslCa, null, null);
    $connected = @$conn->real_connect($host, $user, $pass, $dbname, $port, null, MYSQLI_CLIENT_SSL);
} elseif ($sslEnabled === 'true' || $sslEnabled === '1' || $sslEnabled === 'required') {
    $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
    $connected = @$conn->real_connect($host, $user, $pass, $dbname, $port, null, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
} else {
    $connected = @$conn->real_connect($host, $user, $pass, $dbname, $port);
}

if (!$connected || $conn->connect_error) {
    die("Database connection failed (Host: " . htmlspecialchars($host) . ", Port: " . (int)$port . "): " . htmlspecialchars($conn->connect_error));
}

$conn->set_charset("utf8mb4");

// Auto-ensure categories table exists for existing installations
$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$conn->query("INSERT IGNORE INTO categories (name, description) VALUES
    ('ICT & Data Analytics', 'Practical computing, data literacy, and digital tools'),
    ('Pedagogy & Digital Teaching', 'Modern classroom & digital assessment methodologies'),
    ('Entrepreneurship & Agribusiness', 'Enterprise creation, cooperatives, and value chains'),
    ('Green Economy & Environment', 'Sustainable resource management and climate resilience')");

// Auto-ensure training_programs has fee_etb and category columns for compatibility
$col_chk = $conn->query("SHOW COLUMNS FROM training_programs LIKE 'fee_etb'");
if ($col_chk && $col_chk->num_rows === 0) {
    $birr_chk = $conn->query("SHOW COLUMNS FROM training_programs LIKE 'fee_birr'");
    if ($birr_chk && $birr_chk->num_rows > 0) {
        $conn->query("ALTER TABLE training_programs ADD COLUMN fee_etb DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        $conn->query("UPDATE training_programs SET fee_etb = COALESCE(fee_birr, 0.00)");
    } else {
        $conn->query("ALTER TABLE training_programs ADD COLUMN fee_etb DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    }
}

$cat_col_chk = $conn->query("SHOW COLUMNS FROM training_programs LIKE 'category'");
if ($cat_col_chk && $cat_col_chk->num_rows === 0) {
    $conn->query("ALTER TABLE training_programs ADD COLUMN category VARCHAR(120) DEFAULT 'ICT & Data Analytics'");
}
?>
