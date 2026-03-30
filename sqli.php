<?php
$db_file = __DIR__ . '/demo_sqli.sqlite';

try {
    $pdo = new PDO('sqlite:' . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id       INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role     TEXT DEFAULT 'user'
    )");
    $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("INSERT INTO users (username, password, role) VALUES
            ('admin', 'supersecret123', 'admin'),
            ('alice', 'alicepass', 'user'),
            ('bob',   'bobpass',   'user')
        ");
    }
} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}

$tab           = $_GET['tab'] ?? 'vulnerable';
$vuln_result   = null;
$secure_result = null;
$vuln_query    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vuln_login'])) {
    $username   = $_POST['username_vuln'];
    $password   = $_POST['password_vuln'];
    $vuln_query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    try {
        $result      = $pdo->query($vuln_query);
        $user        = $result ? $result->fetch(PDO::FETCH_ASSOC) : null;
        $vuln_result = $user ? ['success' => true, 'user' => $user] : ['success' => false];
    } catch (Exception $e) {
        $vuln_result = ['success' => false, 'error' => $e->getMessage()];
    }
    $tab = 'vulnerable';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['secure_login'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND password = :password");
    $stmt->execute([':username' => $_POST['username_secure'], ':password' => $_POST['password_secure']]);
    $user          = $stmt->fetch(PDO::FETCH_ASSOC);
    $secure_result = $user ? ['success' => true, 'user' => $user] : ['success' => false];
    $tab = 'secure';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>SQL Injection Demo</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 860px; margin: 30px auto; padding: 0 20px; }
    nav { margin: 10px 0 20px; }
    nav a { margin-right: 12px; }
    nav a.active { font-weight: bold; text-decoration: none; }
    h1 { border-bottom: 2px solid #333; padding-bottom: 6px; }
    .alert-danger  { background: #fdd; border: 1px solid red;   padding: 10px; margin: 10px 0; }
    .alert-success { background: #dfd; border: 1px solid green; padding: 10px; margin: 10px 0; }
    input[type=text], input[type=password] { width: 100%; padding: 6px; margin: 4px 0; box-sizing: border-box; }
    button { padding: 6px 18px; margin-top: 6px; }
    pre { background: #f4f4f4; border: 1px solid #ccc; padding: 12px; overflow-x: auto; }
    .output { background: #f9f9f9; border: 1px solid #ccc; padding: 10px; margin-top: 10px; }
    table { border-collapse: collapse; margin: 10px 0; }
    th, td { border: 1px solid #ccc; padding: 6px 12px; text-align: left; }
    th { background: #eee; }
    ul { padding-left: 20px; }
    li { margin: 6px 0; }
  </style>
</head>
<body>

<h1>SQL Injection</h1>

<nav>
  <a href="?tab=vulnerable" <?= $tab==='vulnerable' ? 'class="active"' : '' ?>>Vulnerable</a>
  <a href="?tab=secure"     <?= $tab==='secure'     ? 'class="active"' : '' ?>>Secure</a>
  <a href="?tab=practices"  <?= $tab==='practices'  ? 'class="active"' : '' ?>>Best Practices</a>
</nav>

<?php if ($tab === 'vulnerable'): ?>

  <div class="alert-danger">
    <strong>WARNING:</strong> This page is intentionally vulnerable. For education only.
  </div>

  <h2>Demo Users</h2>
  <table>
    <tr><th>Username</th><th>Password</th><th>Role</th></tr>
    <tr><td>admin</td><td>supersecret123</td><td>admin</td></tr>
    <tr><td>alice</td><td>alicepass</td><td>user</td></tr>
    <tr><td>bob</td><td>bobpass</td><td>user</td></tr>
  </table>

  <h2>Vulnerable Login Form</h2>
  <p>Try in the username field: <code>admin' --</code> &nbsp;or&nbsp; <code>' OR '1'='1' --</code></p>

  <form method="POST" action="?tab=vulnerable">
    <input type="text" name="username_vuln" placeholder="Username" value="<?= htmlspecialchars($_POST['username_vuln'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <input type="text" name="password_vuln" placeholder="Password">
    <button type="submit" name="vuln_login">Login (Vulnerable)</button>
  </form>

  <?php if ($vuln_result !== null): ?>
    <div class="output">
      <?php if (!empty($vuln_result['error'])): ?>
        <p style="color:red">DB Error: <?= htmlspecialchars($vuln_result['error'], ENT_QUOTES, 'UTF-8') ?></p>
      <?php elseif ($vuln_result['success']): ?>
        <p style="color:green"><strong>LOGIN SUCCESS</strong> — logged in as: <?= htmlspecialchars($vuln_result['user']['username'], ENT_QUOTES, 'UTF-8') ?> (role: <?= htmlspecialchars($vuln_result['user']['role'], ENT_QUOTES, 'UTF-8') ?>)</p>
      <?php else: ?>
        <p style="color:red">Login failed.</p>
      <?php endif; ?>
      <?php if ($vuln_query): ?>
        <p><strong>Executed SQL:</strong><br><code><?= htmlspecialchars($vuln_query, ENT_QUOTES, 'UTF-8') ?></code></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <h3>Vulnerable Code</h3>
  <pre>$username = $_POST['username'];
$password = $_POST['password'];

$query = "SELECT * FROM users
          WHERE username = '$username'
          AND password = '$password'";

$result = $pdo->query($query);
$user   = $result->fetch();</pre>

<?php elseif ($tab === 'secure'): ?>

  <div class="alert-success">
    <strong>SECURE:</strong> PDO prepared statements are used. Injection is not possible.
  </div>

  <h2>Secure Login Form</h2>
  <p>Try the same payloads — they will be treated as plain strings.</p>

  <form method="POST" action="?tab=secure">
    <input type="text"     name="username_secure" placeholder="Username">
    <input type="password" name="password_secure" placeholder="Password">
    <button type="submit" name="secure_login">Login (Secure)</button>
  </form>

  <?php if ($secure_result !== null): ?>
    <div class="output">
      <?php if ($secure_result['success']): ?>
        <p style="color:green"><strong>LOGIN SUCCESS</strong> — logged in as: <?= htmlspecialchars($secure_result['user']['username'], ENT_QUOTES, 'UTF-8') ?> (role: <?= htmlspecialchars($secure_result['user']['role'], ENT_QUOTES, 'UTF-8') ?>)</p>
      <?php else: ?>
        <p style="color:red">Login failed (SQLi payloads also fail here).</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <h3>Secure Code</h3>
  <pre>$pdo = new PDO('sqlite:app.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

$stmt = $pdo->prepare(
    "SELECT * FROM users
     WHERE username = :username
     AND password = :password"
);

$stmt->execute([
    ':username' => $_POST['username'],
    ':password' => $_POST['password']
]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

$hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
$ok   = password_verify($_POST['password'], $hash);</pre>

<?php elseif ($tab === 'practices'): ?>

  <h2>SQL Injection Best Practices</h2>
  <ul>
    <li><strong>Prepared Statements</strong> — Always use PDO or MySQLi with parameterized queries. Never concatenate user input into SQL.</li>
    <li><strong>Hash Passwords</strong> — Use <code>password_hash($pass, PASSWORD_BCRYPT)</code> to store passwords. Never store plain text.</li>
    <li><strong>Least Privilege</strong> — The DB user should only have SELECT/INSERT/UPDATE on needed tables — never DROP or FILE.</li>
    <li><strong>Input Validation</strong> — Cast integers with <code>(int)</code>, validate emails with <code>filter_var()</code>.</li>
    <li><strong>Error Handling</strong> — Never show raw SQL errors to users. Log them server-side only.</li>
    <li><strong>ORM Usage</strong> — ORMs like Eloquent use prepared statements by default.</li>
  </ul>

<?php endif; ?>

</body>
</html>
