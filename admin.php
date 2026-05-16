<?php
session_start();

$password = "admin123"; // CHANGE THIS

if (isset($_POST['login'])) {
    if ($_POST['password'] === $password) {
        $_SESSION['admin'] = true;
    } else {
        $error = "Invalid password";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Admin Login - Catalyst Web Trendz</title>
        <link rel="stylesheet" href="assets/css/style.css">
        <style>
            body { background: var(--c-bg-alt); display: grid; place-items: center; height: 100vh; margin: 0; }
            .login-card { background: #fff; padding: 2.5rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-xl); width: 100%; max-width: 400px; text-align: center; }
            .login-card h2 { margin-bottom: 1.5rem; }
            .login-card input { width: 100%; margin-bottom: 1rem; }
            .error { color: var(--c-danger); margin-bottom: 1rem; font-size: 0.9rem; }
        </style>
    </head>
    <body>
        <div class="login-card">
            <h2>Admin Login</h2>
            <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Enter Password" required class="field">
                <button type="submit" name="login" class="btn btn-primary" style="width:100%">Login →</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

try {
    $db = new PDO('sqlite:leads.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ensure tables exist before querying
    $db->exec("CREATE TABLE IF NOT EXISTS leads (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT,
                    email TEXT,
                    phone TEXT,
                    requirement TEXT,
                    source TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");

    $db->exec("CREATE TABLE IF NOT EXISTS traffic (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    page_url TEXT,
                    user_agent TEXT,
                    ip_address TEXT,
                    referrer TEXT,
                    region TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");

    // Migration: Add missing columns if they don't exist
    $cols = $db->query("PRAGMA table_info(traffic)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('referrer', $cols)) $db->exec("ALTER TABLE traffic ADD COLUMN referrer TEXT");
    if (!in_array('region', $cols)) $db->exec("ALTER TABLE traffic ADD COLUMN region TEXT");

    // Get Stats
    $total_enquiries = $db->query("SELECT COUNT(*) FROM leads")->fetchColumn();
    $chat_enquiries = $db->query("SELECT COUNT(*) FROM leads WHERE source='AI Chatbot'")->fetchColumn();
    $form_enquiries = $db->query("SELECT COUNT(*) FROM leads WHERE source='Contact Form'")->fetchColumn();
    $total_traffic = $db->query("SELECT COUNT(*) FROM traffic")->fetchColumn();

    // Get Recent Enquiries
    $enquiries = $db->query("SELECT * FROM leads ORDER BY created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

    // Get Detailed Traffic Logs
    $traffic_logs = $db->query("SELECT * FROM traffic ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Catalyst Web Trendz</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root { --sidebar-w: 240px; }
        body { background: #f8fafc; display: flex; min-height: 100vh; }
        .sidebar { width: var(--sidebar-w); background: #0f172a; color: #fff; padding: 2rem 1.5rem; position: fixed; height: 100vh; }
        .sidebar h3 { color: #fff; margin-bottom: 2rem; font-size: 1.2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; display: block; padding: 0.75rem 0; transition: .2s; }
        .sidebar a:hover { color: #fff; }
        .main-content { flex: 1; margin-left: var(--sidebar-w); padding: 2rem 3rem; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2.5rem; }
        .stat-card { background: #fff; padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; }
        .stat-card small { color: #64748b; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; }
        .stat-card h2 { margin: 0.5rem 0 0; color: #1e293b; font-size: 1.75rem; }

        .data-section { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; margin-bottom: 2rem; }
        .data-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .data-header h4 { margin: 0; }
        
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f1f5f9; padding: 1rem 1.5rem; font-size: 0.8rem; color: #64748b; font-weight: 600; }
        td { padding: 1rem 1.5rem; border-top: 1px solid #e2e8f0; font-size: 0.85rem; vertical-align: top; }
        .tag { padding: 0.25rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .tag-chat { background: #f0f9ff; color: #0369a1; }
        .tag-form { background: #f0fdf4; color: #15803d; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>Catalyst Admin</h3>
    <a href="#">Dashboard</a>
    <a href="#">Enquiries</a>
    <a href="#">Traffic Stats</a>
    <a href="?logout=1" style="margin-top: auto; color: #ef4444;">Logout</a>
</div>

<div class="main-content">
    <div class="header">
        <h1>Dashboard Overview</h1>
        <div class="btn btn-ghost" onclick="location.reload()">Refresh Data</div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <small>Total Enquiries</small>
            <h2><?php echo $total_enquiries; ?></h2>
        </div>
        <div class="stat-card">
            <small>Via AI Chat</small>
            <h2><?php echo $chat_enquiries; ?></h2>
        </div>
        <div class="stat-card">
            <small>Via Forms</small>
            <h2><?php echo $form_enquiries; ?></h2>
        </div>
        <div class="stat-card">
            <small>Total Page Views</small>
            <h2><?php echo $total_traffic; ?></h2>
        </div>
    </div>

    <div class="data-section">
        <div class="data-header">
            <h4>Recent Enquiries</h4>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Name</th>
                    <th>Email / Phone</th>
                    <th>Source</th>
                    <th>Requirement</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enquiries as $row): ?>
                <tr>
                    <td style="white-space:nowrap;"><?php echo date('M d, H:i', strtotime($row['created_at'])); ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($row['name']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($row['email']); ?><br>
                        <small style="color:#64748b"><?php echo htmlspecialchars($row['phone']); ?></small>
                    </td>
                    <td>
                        <span class="tag <?php echo ($row['source'] == 'AI Chatbot') ? 'tag-chat' : 'tag-form'; ?>">
                            <?php echo $row['source']; ?>
                        </span>
                    </td>
                    <td style="font-size: 0.85rem; color: #334155; max-width: 300px;">
                        <?php echo nl2br(htmlspecialchars($row['requirement'])); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="data-section">
        <div class="data-header">
            <h4>Detailed Visitor Logs</h4>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>IP Address</th>
                    <th>Region</th>
                    <th>Source (Referrer)</th>
                    <th>Page Visited</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($traffic_logs as $log): ?>
                <tr>
                    <td style="white-space:nowrap;"><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></td>
                    <td style="font-weight:600; color: #0369a1;"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    <td><?php echo htmlspecialchars($log['region'] ?? 'Localhost'); ?></td>
                    <td style="color: #64748b;"><?php echo htmlspecialchars($log['referrer'] ?? 'Direct'); ?></td>
                    <td><small><?php echo htmlspecialchars($log['page_url'] ?? 'Unknown'); ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
