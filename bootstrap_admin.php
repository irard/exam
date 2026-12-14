<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/db.php';

if (
    !function_exists('stream_isatty')
    || !stream_isatty(STDIN)
    || (PHP_OS_FAMILY === 'Windows' && !function_exists('proc_open'))
    || (PHP_OS_FAMILY !== 'Windows' && !function_exists('exec'))
) {
    fwrite(STDERR, "Run this script from an interactive terminal.\n");
    exit(1);
}

$admins = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if ($admins->num_rows > 0) {
    fwrite(STDERR, "An admin account already exists; bootstrap is disabled.\n");
    exit(1);
}

fwrite(STDOUT, 'Admin username [admin]: ');
$username = fgets(STDIN);
if ($username === false) {
    fwrite(STDERR, "Unable to read username input.\n");
    exit(1);
}
$username = trim($username);
if ($username === '') {
    $username = 'admin';
}
if (strlen($username) > 60) {
    fwrite(STDERR, "Username must be 60 characters or fewer.\n");
    exit(1);
}

function read_hidden_password($prompt) {
    if (PHP_OS_FAMILY === 'Windows') {
        $ps_prompt = "'" . str_replace("'", "''", $prompt) . "'";
        $script = '$secure = Read-Host ' . $ps_prompt . ' -AsSecureString; '
            . '$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); '
            . 'try { $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr); '
            . '[Console]::Out.Write([Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($plain))) } '
            . 'finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }';
        $process = proc_open(
            ['powershell.exe', '-NoProfile', '-Command', $script],
            [
                0 => ['file', 'php://stdin', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w']
            ],
            $pipes
        );
        if (!is_resource($process)) {
            fwrite(STDERR, "Unable to start PowerShell for hidden password input.\n");
            exit(1);
        }

        $encoded = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        $password = base64_decode(trim($encoded), true);
        if ($status !== 0 || $password === false) {
            fwrite(STDERR, "Unable to read hidden password input: " . trim($error) . "\n");
            exit(1);
        }
        return $password;
    }

    fwrite(STDOUT, $prompt);
    exec('stty -echo', $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, "Unable to disable terminal echo; password was not read.\n");
        exit(1);
    }

    try {
        $password = fgets(STDIN);
    } finally {
        exec('stty echo', $output, $status);
        fwrite(STDOUT, PHP_EOL);
    }

    if ($password === false) {
        fwrite(STDERR, "Unable to read password input.\n");
        exit(1);
    }
    return rtrim($password, "\r\n");
}

$password = read_hidden_password('Password (minimum 12 characters): ');
$confirmation = read_hidden_password('Confirm password: ');
if (strlen($password) < 12) {
    fwrite(STDERR, "Password must be at least 12 characters.\n");
    exit(1);
}
if (!hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'admin')");
$stmt->bind_param('ss', $username, $password_hash);
$stmt->execute();
$stmt->close();

fwrite(STDOUT, "Admin account created. Remove or restrict this script after setup.\n");
