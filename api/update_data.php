<?php

require_once '/opt/mywebsite-private/api_config.php';
require_once '/var/www/mywebsite/setup.php';

header('Content-Type: application/json');

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (
    !$authHeader || !hash_equals(
        'Bearer ' . $update_api_token,
        $authHeader
    )
) {
    http_response_code(401);
    echo json_encode([
        'error' => 'Unauthorised'
    ]);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'status') {
    $result = $conn->query(
        "SELECT MAX(date) AS latest_date FROM runs WHERE runner = '10632350'"
    );

    $row = $result->fetch_assoc();

    echo json_encode([
        'latest_date' => $row['latest_date']
    ]);

    exit;
}
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['data']) || !is_array($input['data'])) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Invalid data'
    ]);
    exit;
}

$data = $input['data'];

if (count($data) === 0) {
    echo json_encode([
        'success' => true,
        'count' => 0
    ]);
    exit;
}

$conn->begin_transaction();

try {
    $existing_parks = [];
    $new_parks = [];
    $result = $conn->query("SELECT full_name, name FROM parks");
    while ($row = $result->fetch_assoc()) {
        $existing_parks[$row['full_name']] = $row['name'];
    }

    foreach ($data as $row) {
        if (!is_array($row) || count($row) === 0) {
            continue;
        }

        $columns = array_keys($row);

        foreach ($columns as $column) {
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $column)) {
                throw new Exception('Invalid column name');
            }
        }

        if (array_key_exists($row['park'], $existing_parks)) {
            $row['park'] = $existing_parks[$row['park']];
        } else if (!in_array($row['park'], $new_parks) ) {
            $new_parks[$row['park']] = true;
        }

        $columnList = '`' . implode('`, `', $columns) . '`';
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = "INSERT INTO `runs` ($columnList)
            VALUES ($placeholders)";

        $stmt = $conn->prepare($sql);

        $types = '';

        foreach ($row as $value) {
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        $values = array_values($row);
        $stmt->bind_param($types, ...$values);

        $stmt->execute();
        $stmt->close();
    }

    $sql = "INSERT INTO parks (full_name, name) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    foreach(array_keys($new_parks) as $new_park) {
        $stmt->bind_param("ss", $new_park, $new_park);
        $stmt->execute();
    }
    $stmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'count' => count($data)
    ]);

} catch (Throwable $e) {
    $conn->rollback();

    error_log('Update API failed: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'error' => 'Database update failed'
    ]);
}