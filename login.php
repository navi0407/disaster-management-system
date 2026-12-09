<?php
require_once 'config/db.php';
require_once 'includes/crud.php';
require_once 'includes/audit.php';
authStartSession();

if ((int) ($_SESSION['user_id'] ?? 0) > 0) {
    header('Location: index.php');
    exit;
}

$next = authSafeNext($_GET['next'] ?? $_POST['next'] ?? '');
$errors = [];
$username = trim($_POST['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if (!authCsrfOk()) {
        $errors[] = 'The page expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $errors[] = 'Please enter your username and password.';
    } else {
        // too many wrong passwords for this username in the last few minutes? (counted from audit_logs)
        $fails = authQuery(
            $conn,
            "SELECT COUNT(*) AS n FROM audit_logs
             WHERE activity = 'Failed login' AND new_value = ? AND log_datetime > DATE_SUB(NOW(), INTERVAL " . AUTH_LOCK_MINUTES . " MINUTE)",
            's',
            [$username]
        )[0]['n'];
        if ((int) $fails >= AUTH_MAX_FAILS) {
            $errors[] = 'Too many wrong passwords. Please wait ' . AUTH_LOCK_MINUTES . ' minutes and try again.';
        } else {
            $rows = authQuery(
                $conn,
                "SELECT u.user_id, u.password_hash, u.status, r.role_name
                 FROM users u LEFT JOIN roles r ON r.role_id = u.role_id WHERE u.username = ? LIMIT 1",
                's',
                [$username]
            );
            $user = $rows[0] ?? null;
            // always run password_verify, even for an unknown username, so the timing does not reveal who exists
            $ok = password_verify($password, $user['password_hash'] ?? AUTH_DUMMY_HASH) && $user;
            if ($ok && strtolower((string) $user['status']) !== 'active') {
                $errors[] = 'This account is inactive. Please ask an administrator.';
            } elseif ($ok && authRoleKey($user['role_name']) === '') {
                $errors[] = 'This account has no role yet. Please ask an administrator.';
            } elseif ($ok) {
                session_regenerate_id(true);               // new session id after login stops session fixation
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['last_seen'] = time();
                unset($_SESSION['csrf']);
                logAudit($conn, (int) $user['user_id'], 'Logged in', 'users', null, null, null);
                header('Location: ' . $next);
                exit;
            } else {
                logAudit($conn, $user ? (int) $user['user_id'] : null, 'Failed login', 'users', null, $username, null);
                $errors[] = 'Wrong username or password.';
            }
        }
    }
}
$notes = [
    'out' => 'You have been logged out.',
    'expired' => 'You were logged out because you were away for a while.',
    'inactive' => 'Your account is not active. Please ask an administrator.'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in | Disaster Management System</title>
    <link rel="icon" type="image/png" href="logo.png">
    <style>
        /* This page carries its own styles so it looks the same on the laptop and the hosted site. */
        @font-face {
            font-family: "Montserrat";
            src: url("fonts/Montserrat-Bold.woff") format("woff");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: "Poppins";
            src: url("fonts/Poppins-Regular.woff") format("woff");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: "Poppins";
            src: url("fonts/Poppins-Medium.woff") format("woff");
            font-weight: 500;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: "Poppins";
            src: url("fonts/Poppins-Bold.woff") format("woff");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: #2f3032;
            background: #f6f4f4;
        }

        .split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
        }

        /* Left: the brand side */
        .brand-panel {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px 56px;
            color: #2f3032;
            border-right: 5px solid #a93239;
            background: linear-gradient(160deg, #faf8f8 0%, #ece8e8 100%);
        }

        .brand-panel::before,
        .brand-panel::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(47, 48, 50, .06);
        }

        .brand-panel::before {
            width: 420px;
            height: 420px;
            right: -140px;
            top: -140px;
        }

        .brand-panel::after {
            width: 300px;
            height: 300px;
            left: -100px;
            bottom: -110px;
        }

        .brand-inner {
            position: relative;
            z-index: 1;
            max-width: 460px;
        }

        .brand-logo {
            display: block;
            width: 110px;
            height: auto;
            margin-bottom: 22px;
        }

        .brand-title {
            margin: 0 0 10px;
            font-family: "Montserrat", "Segoe UI", Arial, sans-serif;
            font-weight: 700;
            font-size: 32px;
            line-height: 1.15;
        }

        .brand-tag {
            margin: 0 0 28px;
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
            font-weight: 500;
            font-size: 16px;
            color: #5c5e62;
        }

        .brand-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .brand-list li {
            position: relative;
            padding: 6px 0 6px 28px;
            font-size: 14px;
        }

        .brand-list li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 13px;
            width: 12px;
            height: 12px;
            border-radius: 3px;
            background: #a93239;
        }

        .brand-foot {
            position: relative;
            z-index: 1;
            margin-top: 40px;
            font-size: 13px;
            color: #7e8085;
        }

        /* Right: the form side */
        .form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
            background: #f6f4f4;
        }

        /* same off-white as the website pages */
        .form-card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border: 1px solid #d9dadc;
            border-radius: 10px;
            padding: 32px 30px;
        }

        .form-card h2 {
            margin: 0 0 4px;
            font-family: "Montserrat", "Segoe UI", Arial, sans-serif;
            font-weight: 700;
            font-size: 28px;
        }

        .form-sub {
            margin: 0 0 22px;
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
            font-weight: 500;
            font-size: 14px;
            color: #666;
        }

        .notice,
        .error {
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .notice {
            background: #e6f6ee;
            border: 1px solid #b9e3cf;
            /*border-left: 4px solid #1d9e75;*/
            color: #146b50;
        }

        .error {
            background: #f7e9ea;
            border: 1px solid #e6c3c6;
            /*border-left: 4px solid #a93239;*/
            color: #8c1d2a;
        }

        .field {
            display: block;
            margin-bottom: 16px;
            font-weight: 600;
            font-size: 14px;
        }

        .field input[type=text],
        .field input[type=password] {
            display: block;
            width: 100%;
            margin-top: 6px;
            padding: 11px 12px;
            font: inherit;
            font-weight: 400;
            border: 1px solid #c9d1d9;
            border-radius: 6px;
            background: #fff;
        }

        .field input:focus {
            outline: none;
            border-color: #a93239;
            box-shadow: 0 0 0 3px rgba(169, 50, 57, .18);
        }

        .show-pw {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: -4px 0 20px;
            font-size: 14px;
            color: #444;
            cursor: pointer;
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 6px;
            background: #a93239;
            color: #fff;
            font: inherit;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
        }

        .btn:hover {
            background: #8c1d2a;
        }

        .form-note {
            margin: 18px 0 0;
            font-size: 13px;
            color: #777;
            text-align: center;
        }

        .test-account {
            margin-top: 16px;
            font-size: 13px;
        }

        .test-account summary {
            cursor: pointer;
            font-weight: 500;
            color: #a93239;
        }

        .test-account table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        .test-account th,
        .test-account td {
            border: 1px solid #e6e1e1;
            padding: 6px 8px;
            text-align: left;
        }

        .test-account th {
            background: #f6f4f4;
            color: #2f3032;
        }

        @media (max-width: 800px) {
            .split {
                grid-template-columns: 1fr;
                min-height: 0;
            }

            .brand-panel {
                padding: 26px 24px;
                border-right: 0;
                border-bottom: 5px solid #a93239;
            }

            .brand-inner {
                display: flex;
                align-items: center;
                gap: 16px;
                max-width: none;
            }

            .brand-logo {
                width: 56px;
                margin: 0;
            }

            .brand-title {
                font-size: 21px;
                margin: 0;
            }

            .brand-tag,
            .brand-list,
            .brand-foot {
                display: none;
            }

            .form-panel {
                padding: 28px 20px 40px;
            }
        }
    </style>
</head>

<body>
    <div class="split">
        <section class="brand-panel">
            <div class="brand-inner">
                <img class="brand-logo" src="logo.png" alt="DMS logo">
                <div>
                    <h1 class="brand-title">Disaster Management System</h1>
                    <p class="brand-tag">One place to coordinate disaster response, evacuation and relief.</p>
                    <ul class="brand-list">
                        <li>Disasters and affected residents</li>
                        <li>Evacuation centers and evacuees</li>
                        <li>Resources, relief stock and distribution</li>
                        <li>Reports and a live dashboard</li>
                    </ul>
                </div>
            </div>
            <div class="brand-foot">Ivan John M. Gawayen <br> Final Project, Software Engineering</div>
        </section>

        <main class="form-panel">
            <div class="form-card">
                <h2>Welcome back</h2>
                <p class="form-sub">Log in to continue.</p>

                <?php if (isset($_GET['msg'], $notes[$_GET['msg']])): ?><div class="notice"><?= authEsc($notes[$_GET['msg']]) ?></div><?php endif; ?>
                <?php foreach ($errors as $err): ?><div class="error"><?= authEsc($err) ?></div><?php endforeach; ?>

                <form method="post" autocomplete="off">
                    <?= authCsrfField() ?>
                    <input type="hidden" name="next" value="<?= authEsc($next) ?>">
                    <label class="field">Username
                        <input type="text" name="username" maxlength="50" value="<?= authEsc($username) ?>" autofocus>
                    </label>
                    <label class="field">Password
                        <input type="password" id="pw" name="password" maxlength="100">
                    </label>
                    <label class="show-pw"><input type="checkbox" onclick="document.getElementById('pw').type = this.checked ? 'text' : 'password'"> Show password</label>
                    <button type="submit" class="btn">Log in</button>
                </form>
                <p class="form-note">Test accounts only. Logins are recorded in the audit trail.</p>

                <details class = "test-account">
                    <summary>Test Accounts</summary>
                    <table>
                        <tr>
                            <th>Username</th>
                            <th>Password</th>
                            <th>Role</th>
                        </tr>
                        <tr>
                            <td>admin</td>
                            <td>Admin@2026</td>
                            <td>Administrator</td>
                        </tr>
                        <tr>
                            <td>disaster</td>
                            <td>Disaster@2026</td>
                            <td>Disaster Officer</td>
                        </tr>
                        <tr>
                            <td>resident</td>
                            <td>Resident@2026</td>
                            <td>Resident</td>
                        </tr>
                        <tr>
                            <td>evacuation</td>
                            <td>Evac@2026</td>
                            <td>Evacuation Officer</td>
                        </tr>
                        <tr>
                            <td>resource</td>
                            <td>Resource@2026</td>
                            <td>Resource Officer</td>
                        </tr>
                        <tr>
                            <td>relief</td>
                            <td>Relief@2026</td>
                            <td>Relief Officer</td>
                        </tr>
                        <tr>
                            <td>distribution</td>
                            <td>Distrib@2026</td>
                            <td>Distribution Officer</td>
                        </tr>
                        <tr>
                            <td>management</td>
                            <td>Mgmt@2026</td>
                            <td>Management</td>
                        </tr>
                    </table>
                </details>
            </div>
        </main>
    </div>
</body>

</html>