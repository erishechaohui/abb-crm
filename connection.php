<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Local MAMP defaults. Adjust these values or set the CRM_DB_* variables.
$dbHost = getenv('CRM_DB_HOST') ?: '127.0.0.1';
$dbPort = (int) (getenv('CRM_DB_PORT') ?: 8889);
$dbName = getenv('CRM_DB_NAME') ?: 'abb_crm';
$dbUser = getenv('CRM_DB_USER') ?: 'root';
$dbPassword = getenv('CRM_DB_PASSWORD');

if ($dbPassword === false) {
    $dbPassword = 'root';
}

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('ABB CRM database connection failed. MySQL error code: ' . $exception->getCode());
    http_response_code(503);
    exit('Database unavailable. Start MySQL and check the CRM settings in connection.php.');
}
