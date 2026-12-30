<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbConfigFile = getenv('TALENTSPREAD_DB_CONFIG');

if ($dbConfigFile === false || $dbConfigFile === '') {
    $dbConfigFile = dirname(__DIR__, 3)
        . DIRECTORY_SEPARATOR . 'talentspread_secrets'
        . DIRECTORY_SEPARATOR . 'db_credentials.php';
}

if (!is_file($dbConfigFile) || !is_readable($dbConfigFile)) {
    error_log('TalentSpread database configuration file is missing or unreadable.');
    http_response_code(500);
    die('Database configuration unavailable. Please try again later.');
}

$dbConfig = require $dbConfigFile;

if (
    !is_array($dbConfig)
    || !isset($dbConfig['host'], $dbConfig['port'], $dbConfig['database'], $dbConfig['username'], $dbConfig['password'])
) {
    error_log('TalentSpread database configuration file is invalid.');
    http_response_code(500);
    die('Database configuration unavailable. Please try again later.');
}

try {

    $conn = new mysqli(
        $dbConfig['host'],
        $dbConfig['username'],
        $dbConfig['password'],
        $dbConfig['database'],
        (int) $dbConfig['port']
    );

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    die("Database connection unavailable. Please try again later.");

}

unset($dbConfig, $dbConfigFile);
