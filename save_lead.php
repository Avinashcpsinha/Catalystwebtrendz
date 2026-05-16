<?php
header('Content-Type: application/json');

// Get POST data
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

if (!$input) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid Input"]);
    exit;
}

$name = $input['name'] ?? 'Unknown';
$email = $input['email'] ?? 'Unknown';
$phone = $input['phone'] ?? 'Unknown';
$requirement = $input['requirement'] ?? 'Unknown';
$source = $input['source'] ?? 'Chatbot'; // Distinguish between Chatbot and Contact Form

try {
    // Create (connect to) SQLite database in file
    $db = new PDO('sqlite:leads.sqlite');
    // Set errormode to exceptions
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create tables if they don't exist
    $db->exec("CREATE TABLE IF NOT EXISTS leads (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT,
                    email TEXT,
                    phone TEXT,
                    requirement TEXT,
                    source TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");

    // Prepare INSERT statement
    $stmt = $db->prepare("INSERT INTO leads (name, email, phone, requirement, source) 
                          VALUES (:name, :email, :phone, :req, :source)");

    // Bind parameters
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':req', $requirement);
    $stmt->bindParam(':source', $source);

    // Execute statement
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Lead saved successfully"]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
