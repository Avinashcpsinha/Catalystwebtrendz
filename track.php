<?php
header('Content-Type: application/json');

try {
    $db = new PDO('sqlite:leads.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Update schema with referrer and region
    $db->exec("CREATE TABLE IF NOT EXISTS traffic (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    page_url TEXT,
                    user_agent TEXT,
                    ip_address TEXT,
                    referrer TEXT,
                    region TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");

    $page_url = $_GET['url'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $referrer = $_SERVER['HTTP_REFERER'] ?? 'Direct';
    
    // Simple Geolocation check (free API)
    $region = "Unknown";
    if ($ip_address !== '127.0.0.1' && $ip_address !== '::1') {
        $geo = @file_get_contents("http://ip-api.com/json/$ip_address?fields=city,regionName,country");
        if ($geo) {
            $geo_data = json_decode($geo, true);
            if (isset($geo_data['city'])) {
                $region = $geo_data['city'] . ", " . $geo_data['country'];
            }
        }
    } else {
        $region = "Localhost";
    }

    $stmt = $db->prepare("INSERT INTO traffic (page_url, user_agent, ip_address, referrer, region) 
                          VALUES (:url, :ua, :ip, :ref, :reg)");
    $stmt->bindParam(':url', $page_url);
    $stmt->bindParam(':ua', $user_agent);
    $stmt->bindParam(':ip', $ip_address);
    $stmt->bindParam(':ref', $referrer);
    $stmt->bindParam(':reg', $region);
    $stmt->execute();

    echo json_encode(["status" => "success"]);
} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
