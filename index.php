<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Lab 5 — Web Security</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 860px; margin: 30px auto; padding: 0 20px; }
    h1 { border-bottom: 2px solid #333; padding-bottom: 6px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th { background: #eee; text-align: left; padding: 8px; border: 1px solid #ccc; }
    td { padding: 8px; border: 1px solid #ccc; vertical-align: top; }
    a { color: #0066cc; }
    ul { margin: 0; padding-left: 16px; }
    li { margin: 3px 0; }
    p { color: #555; margin: 8px 0 20px; }
  </style>
</head>
<body>

<h1>Lab 5 — Web Security Vulnerabilities</h1>
<p>Demonstrations of XSS, SQL Injection, and CSRF in PHP — each with a vulnerable version, secure version, theory, and best practices.</p>

<table>
  <thead>
    <tr>
      <th>Vulnerability</th>
      <th>How it Works</th>
      <th>Impact</th>
      <th>Fix</th>
      <th>Links</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>XSS</strong><br>Cross-Site Scripting</td>
      <td>User input echoed into HTML without escaping; browser executes injected script</td>
      <td>Session hijacking, cookie theft, keylogging</td>
      <td>
        <ul>
          <li>htmlspecialchars()</li>
          <li>CSP header</li>
          <li>HttpOnly cookies</li>
        </ul>
      </td>
      <td>
        <a href="xss.php?tab=vulnerable">Vulnerable</a><br>
        <a href="xss.php?tab=secure">Secure</a><br>
        <a href="xss.php?tab=theory">Theory</a><br>
        <a href="xss.php?tab=practices">Best Practices</a>
      </td>
    </tr>
    <tr>
      <td><strong>SQLi</strong><br>SQL Injection</td>
      <td>User input concatenated into SQL query; database executes attacker's SQL</td>
      <td>Auth bypass, data theft, data deletion</td>
      <td>
        <ul>
          <li>PDO prepared statements</li>
          <li>password_hash()</li>
          <li>Least-privilege DB user</li>
        </ul>
      </td>
      <td>
        <a href="sqli.php?tab=vulnerable">Vulnerable</a><br>
        <a href="sqli.php?tab=secure">Secure</a><br>
        <a href="sqli.php?tab=theory">Theory</a><br>
        <a href="sqli.php?tab=practices">Best Practices</a>
      </td>
    </tr>
    <tr>
      <td><strong>CSRF</strong><br>Cross-Site Request Forgery</td>
      <td>Malicious page silently submits a form using the victim's active session cookie</td>
      <td>Unauthorized transfers, account changes</td>
      <td>
        <ul>
          <li>CSRF token (hash_equals)</li>
          <li>SameSite=Strict cookies</li>
          <li>Origin header check</li>
        </ul>
      </td>
      <td>
        <a href="csrf.php?tab=vulnerable">Vulnerable</a><br>
        <a href="csrf.php?tab=attacker">Attacker Page</a><br>
        <a href="csrf.php?tab=secure">Secure</a><br>
        <a href="csrf.php?tab=practices">Best Practices</a>
      </td>
    </tr>
  </tbody>
</table>

</body>
</html>
