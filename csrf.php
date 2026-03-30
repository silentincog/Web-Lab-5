<?php
session_start();

if (!isset($_SESSION['balance'])) {
    $_SESSION['balance']  = 1000.00;
    $_SESSION['username'] = 'alice';
    $_SESSION['log']      = [];
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tab     = $_GET['tab'] ?? 'vulnerable';
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vuln_transfer'])) {
    $amount    = (float) $_POST['amount_vuln'];
    $recipient = htmlspecialchars($_POST['recipient_vuln'], ENT_QUOTES, 'UTF-8');
    if ($amount > 0 && $amount <= $_SESSION['balance']) {
        $_SESSION['balance'] -= $amount;
        $_SESSION['log'][]    = ['type' => 'VULNERABLE', 'amount' => $amount, 'recipient' => $recipient, 'time' => date('H:i:s'), 'status' => 'SUCCESS (no CSRF check)'];
        $message = ['type' => 'danger', 'text' => "Transferred $$amount to $recipient — no CSRF check."];
    } else {
        $message = ['type' => 'danger', 'text' => "Transfer failed: insufficient balance."];
    }
    $tab = 'vulnerable';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['secure_transfer'])) {
    $amount    = (float) $_POST['amount_secure'];
    $recipient = htmlspecialchars($_POST['recipient_secure'], ENT_QUOTES, 'UTF-8');
    $token     = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = ['type' => 'danger', 'text' => "CSRF token mismatch — request rejected."];
        $_SESSION['log'][] = ['type' => 'SECURE', 'amount' => $amount, 'recipient' => $recipient, 'time' => date('H:i:s'), 'status' => 'BLOCKED — invalid token'];
    } elseif ($amount > 0 && $amount <= $_SESSION['balance']) {
        $_SESSION['balance'] -= $amount;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['log'][]      = ['type' => 'SECURE', 'amount' => $amount, 'recipient' => $recipient, 'time' => date('H:i:s'), 'status' => 'SUCCESS (token verified)'];
        $message = ['type' => 'success', 'text' => "Transferred $$amount to $recipient — CSRF token verified."];
    } else {
        $message = ['type' => 'danger', 'text' => "Transfer failed: insufficient balance."];
    }
    $tab = 'secure';
}

if (isset($_GET['reset'])) {
    $_SESSION['balance']    = 1000.00;
    $_SESSION['log']        = [];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: csrf.php?tab=' . $tab);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>CSRF Demo</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 860px; margin: 30px auto; padding: 0 20px; }
    nav { margin: 10px 0 20px; }
    nav a { margin-right: 12px; }
    nav a.active { font-weight: bold; text-decoration: none; }
    h1 { border-bottom: 2px solid #333; padding-bottom: 6px; }
    .alert-danger  { background: #fdd; border: 1px solid red;   padding: 10px; margin: 10px 0; }
    .alert-success { background: #dfd; border: 1px solid green; padding: 10px; margin: 10px 0; }
    input[type=text], input[type=number] { width: 100%; padding: 6px; margin: 4px 0; box-sizing: border-box; }
    button { padding: 6px 18px; margin-top: 6px; }
    pre { background: #f4f4f4; border: 1px solid #ccc; padding: 12px; overflow-x: auto; }
    .output { background: #f9f9f9; border: 1px solid #ccc; padding: 10px; margin-top: 10px; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 6px 12px; text-align: left; }
    th { background: #eee; }
    ul { padding-left: 20px; }
    li { margin: 6px 0; }
  </style>
</head>
<body>

<h1>Cross-Site Request Forgery (CSRF)</h1>

<nav>
  <a href="?tab=vulnerable" <?= $tab==='vulnerable' ? 'class="active"' : '' ?>>Vulnerable</a>
  <a href="?tab=secure"     <?= $tab==='secure'     ? 'class="active"' : '' ?>>Secure</a>
  <a href="?tab=attacker"   <?= $tab==='attacker'   ? 'class="active"' : '' ?>>Attacker's Page</a>
  <a href="?tab=practices"  <?= $tab==='practices'  ? 'class="active"' : '' ?>>Best Practices</a>
</nav>

<p>
  Logged in as: <strong><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></strong> &nbsp;|&nbsp;
  Balance: <strong>$<?= number_format($_SESSION['balance'], 2) ?></strong> &nbsp;|&nbsp;
  <a href="?tab=<?= $tab ?>&reset=1">Reset Balance</a>
</p>

<?php if ($message): ?>
  <div class="alert-<?= $message['type'] ?>"><?= $message['text'] ?></div>
<?php endif; ?>

<?php if ($tab === 'vulnerable'): ?>

  <div class="alert-danger">
    <strong>WARNING:</strong> This form has no CSRF protection. Any site can POST to it using your session.
  </div>

  <h2>Vulnerable Transfer Form</h2>
  <p>There is no CSRF token. An attacker's page can forge this POST request silently.</p>

  <form method="POST" action="csrf.php">
    <input type="number" name="amount_vuln"    placeholder="Amount ($)" min="1" step="0.01">
    <input type="text"   name="recipient_vuln" placeholder="Recipient">
    <button type="submit" name="vuln_transfer">Transfer (Vulnerable)</button>
  </form>

  <h3>Vulnerable Code</h3>
  <pre>session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount    = (float) $_POST['amount'];
    $recipient = $_POST['recipient'];

    transferFunds($_SESSION['user_id'], $recipient, $amount);
    echo "Transfer complete.";
}</pre>

<?php elseif ($tab === 'secure'): ?>

  <div class="alert-success">
    <strong>SECURE:</strong> A CSRF token is embedded in the form and validated server-side.
  </div>

  <h2>Secure Transfer Form</h2>
  <p>CSRF Token: <code><?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?></code></p>

  <form method="POST" action="csrf.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="number" name="amount_secure"    placeholder="Amount ($)" min="1" step="0.01">
    <input type="text"   name="recipient_secure" placeholder="Recipient">
    <button type="submit" name="secure_transfer">Transfer (Secure)</button>
  </form>

  <?php if (!empty($_SESSION['log'])): ?>
    <h3>Transaction Log</h3>
    <table>
      <tr><th>Time</th><th>Type</th><th>Recipient</th><th>Amount</th><th>Status</th></tr>
      <?php foreach (array_reverse($_SESSION['log']) as $entry): ?>
      <tr>
        <td><?= $entry['time'] ?></td>
        <td><?= $entry['type'] ?></td>
        <td><?= htmlspecialchars($entry['recipient'], ENT_QUOTES, 'UTF-8') ?></td>
        <td>$<?= number_format($entry['amount'], 2) ?></td>
        <td><?= $entry['status'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <h3>Secure Code</h3>
  <pre>session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Forbidden: Invalid CSRF token.');
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $amount    = (float) $_POST['amount'];
    $recipient = htmlspecialchars($_POST['recipient'], ENT_QUOTES, 'UTF-8');
    transferFunds($_SESSION['user_id'], $recipient, $amount);
}

ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure',   '1');
ini_set('session.cookie_httponly', '1');</pre>

<?php elseif ($tab === 'attacker'): ?>

  <div class="alert-danger">
    <strong>ATTACKER SIMULATION:</strong> This simulates a malicious page on another origin.
  </div>

  <h2>Forged Request — targets vulnerable endpoint</h2>
  <p>Clicking the button simulates a CSRF attack. The amount and recipient are pre-filled by the attacker. Watch the balance drop.</p>

  <form method="POST" action="csrf.php">
    <input type="hidden" name="amount_vuln"    value="250">
    <input type="hidden" name="recipient_vuln" value="attacker_account">
    <input type="hidden" name="vuln_transfer"  value="1">
    <button type="submit">Click to Claim Prize (CSRF Attack)</button>
  </form>

  <h2>Forged Request — targets secure endpoint</h2>
  <p>The attacker uses a fake token. The server will reject it.</p>

  <form method="POST" action="csrf.php">
    <input type="hidden" name="amount_secure"    value="250">
    <input type="hidden" name="recipient_secure" value="attacker_account">
    <input type="hidden" name="csrf_token"       value="fake_token_12345">
    <input type="hidden" name="secure_transfer"  value="1">
    <button type="submit">Try Attack on Secure Endpoint (will be blocked)</button>
  </form>

  <?php if (!empty($_SESSION['log'])): ?>
    <h3>Transaction Log</h3>
    <table>
      <tr><th>Time</th><th>Type</th><th>Recipient</th><th>Amount</th><th>Status</th></tr>
      <?php foreach (array_reverse($_SESSION['log']) as $entry): ?>
      <tr>
        <td><?= $entry['time'] ?></td>
        <td><?= $entry['type'] ?></td>
        <td><?= htmlspecialchars($entry['recipient'], ENT_QUOTES, 'UTF-8') ?></td>
        <td>$<?= number_format($entry['amount'], 2) ?></td>
        <td><?= $entry['status'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <h3>Attacker's Page Code</h3>
  <pre>&lt;body onload="document.forms[0].submit()"&gt;
  &lt;h1&gt;You won a free iPhone!&lt;/h1&gt;
  &lt;form method="POST" action="https://bank.com/transfer" style="display:none"&gt;
    &lt;input type="hidden" name="amount"    value="5000"&gt;
    &lt;input type="hidden" name="recipient" value="attacker"&gt;
  &lt;/form&gt;
&lt;/body&gt;</pre>

<?php elseif ($tab === 'practices'): ?>

  <h2>CSRF Best Practices</h2>
  <ul>
    <li><strong>Synchronizer Token</strong> — Generate a random token with <code>bin2hex(random_bytes(32))</code>, embed it in every form, and validate with <code>hash_equals()</code>.</li>
    <li><strong>Rotate Tokens</strong> — Regenerate the token after each successful use to prevent replay.</li>
    <li><strong>SameSite Cookies</strong> — Set <code>SameSite=Strict</code> on session cookies to block cross-site requests at the browser level.</li>
    <li><strong>Origin / Referer Check</strong> — Verify the <code>Origin</code> or <code>Referer</code> header matches your domain.</li>
    <li><strong>Avoid GET for State Changes</strong> — Never use GET for actions that modify data.</li>
    <li><strong>Re-authentication</strong> — Require password confirmation before high-risk actions like transfers.</li>
  </ul>

<?php endif; ?>

</body>
</html>
