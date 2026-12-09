<?php
declare(strict_types=1);

// Isolated HTTP smoke tests for the Admin / HR permission split.
// Run after starting XAMPP MySQL: php tests/run_hr_role_smoke.php
$root = dirname(__DIR__);
$config = require $root . '/includes/config.php';
$dbName = 'ems_hr_test_' . gmdate('ymdHis') . '_' . bin2hex(random_bytes(2));
$port = random_int(18000, 24000);
$dsn = "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4";
$pdo = new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server = null;
$passed = 0;

function check(bool $ok, string $label): void {
    global $passed;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    $passed++;
    echo "PASS: $label\n";
}

function http_request(string $method, string $path, array $data = []): array {
    global $port;
    static $cookie = '';
    $headers = "Connection: close\r\n";
    if ($cookie !== '') $headers .= "Cookie: $cookie\r\n";
    $content = '';
    if ($method === 'POST') {
        $content = http_build_query($data);
        $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
    }
    $ctx = stream_context_create(['http' => [
        'method' => $method,
        'header' => $headers,
        'content' => $content,
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 5,
    ]]);
    $body = file_get_contents("http://127.0.0.1:$port$path", false, $ctx);
    $responseHeaders = $http_response_header ?? [];
    $status = 0;
    foreach ($responseHeaders as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $header, $m)) $status = (int)$m[1];
        if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/PHPSESSID=[^;]+/', $header, $m)) $cookie = $m[0];
    }
    return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders];
}

function csrf_token(string $html): string {
    if (!preg_match('/name="csrf" value="([^"]+)"/', $html, $m)) throw new RuntimeException('CSRF token not found.');
    return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function login_as(string $username, string $password, string $expectedPath): string {
    $page = http_request('GET', '/login.php');
    check($page['status'] === 200, "$username can open login page");
    $result = http_request('POST', '/login.php', ['csrf' => csrf_token($page['body']), 'username' => $username, 'password' => $password]);
    $location = '';
    foreach ($result['headers'] as $header) if (stripos($header, 'Location:') === 0) $location = trim(substr($header, 9));
    if ($result['status'] !== 303 || $location !== $expectedPath) {
        echo "Login response status={$result['status']} location=" . json_encode($location) . " headers=" . json_encode($result['headers']) . " body=" . substr(strip_tags($result['body']), 0, 220) . "\n";
    }
    check($result['status'] === 303 && $location === $expectedPath, "$username is routed to $expectedPath");
    return csrf_token(http_request('GET', $expectedPath)['body']);
}

function get_page(string $path, int $expectedStatus = 200): array {
    $r = http_request('GET', $path);
    check($r['status'] === $expectedStatus, "GET $path returns $expectedStatus");
    return $r;
}

try {
    $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");
    $schema = file_get_contents($root . '/database/schema.sql');
    if (!is_string($schema)) throw new RuntimeException('Unable to read schema.sql');
    $schema = str_replace('ems_portal', $dbName, $schema);
    $schema = preg_replace('/^\s*--.*$/m', '', $schema);
    foreach (explode(';', $schema) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') $pdo->exec($statement);
    }

    $insert = $pdo->prepare("INSERT INTO users (role,account_status,employee_code,full_name,email,department,designation,username,password_hash) VALUES (?,?,?,?,?,?,?,?,?)");
    $hash = password_hash('TestRole@123', PASSWORD_DEFAULT);
    $insert->execute(['hr','Active','HRT001','Test HR','test.hr@example.test','HR','HR Manager','test.hr@example.test',$hash]);
    $hrId = (int)$pdo->lastInsertId();
    $insert->execute(['employee','Active','EPT001','Test Employee','test.employee@example.test','Engineering','Analyst','test.employee@example.test',$hash]);
    $employeeId = (int)$pdo->lastInsertId();
    $insert->execute(['employee','Active','EPT002','Second Employee','second.employee@example.test','Engineering','Analyst','second.employee@example.test',$hash]);
    $secondEmployeeId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO leave_requests (employee_id,leave_type,start_date,end_date,leave_days,reason,status) VALUES (?,?,?,?,?,?,?)")
        ->execute([$hrId,'Casual','2026-12-10','2026-12-10',1,'Test HR own request','Pending']);
    $ownLeaveId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO leave_requests (employee_id,leave_type,start_date,end_date,leave_days,reason,status) VALUES (?,?,?,?,?,?,?)")
        ->execute([$employeeId,'Casual','2026-12-11','2026-12-11',1,'Test employee request','Pending']);

    $pdo->prepare("INSERT INTO salaries (employee_id,salary_month,basic,allowances,monthly_basic,monthly_allowances,other_deductions,deductions,net_salary,pf_applicable,pf_wages,employee_pf,employer_pf,payment_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$hrId,'2026-10-01',1000,0,1000,0,0,0,1000,0,0,0,0,'Pending']);
    $ownSalaryId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO salaries (employee_id,salary_month,basic,allowances,monthly_basic,monthly_allowances,other_deductions,deductions,net_salary,pf_applicable,pf_wages,employee_pf,employer_pf,payment_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$employeeId,'2026-10-01',1000,0,1000,0,0,0,1000,0,0,0,0,'Pending']);

    putenv('EMS_DB_NAME=' . $dbName);
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root, $root . '/tools/dev-router.php'], [0 => ['file', 'NUL', 'r'], 1 => ['file', 'NUL', 'a'], 2 => ['file', 'NUL', 'a']], $pipes, $root, null, ['bypass_shell' => true]);
    if (!is_resource($server)) throw new RuntimeException('Unable to start the isolated PHP test server.');
    $ready = false;
    for ($i = 0; $i < 40; $i++) {
        usleep(100000);
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
        if (is_resource($socket)) { fclose($socket); $ready = true; break; }
    }
    if (!$ready) throw new RuntimeException('Isolated PHP test server did not start.');

    $hrCsrf = login_as('test.hr@example.test','TestRole@123','/hr/dashboard.php');
    $dashboard = http_request('GET','/hr/dashboard.php');
    foreach (['Employees','Team Attendance','Leave Requests','Leave Balances','Holiday Calendar','Monthly Reports','Payroll','Feedback','Notices'] as $label)
        check(str_contains($dashboard['body'],$label), "HR dashboard includes $label");
    foreach (['/admin/employees.php','/admin/attendance.php','/admin/leave.php','/admin/leave-balances.php','/admin/holidays.php','/admin/reports.php','/admin/salary.php','/admin/feedback.php','/admin/notices.php'] as $path)
        get_page($path);
    get_page('/admin/departments.php',403);

    $leavePage = get_page('/admin/leave.php');
    check(str_contains($leavePage['body'],'Test Employee') && !str_contains($leavePage['body'],'Test HR own request'), 'HR sees others’ requests but not their own request in review queue');
    $decision = http_request('POST','/admin/leave.php',['csrf'=>$hrCsrf,'action'=>'review','id'=>$ownLeaveId,'status'=>'Approved','admin_note'=>'not allowed']);
    check($decision['status']===404, 'HR cannot decide their own leave request');
    $state = $pdo->prepare('SELECT status FROM leave_requests WHERE id=?'); $state->execute([$ownLeaveId]);
    check($state->fetchColumn()==='Pending', 'HR own leave status remains unchanged');

    $balancePage = get_page('/admin/leave-balances.php?year=2026');
    $before = $pdo->prepare("SELECT accrued_days FROM leave_balances WHERE employee_id=? AND leave_year=2026 AND leave_type='Casual'"); $before->execute([$hrId]); $balanceBefore=$before->fetchColumn();
    $balancePost = http_request('POST','/admin/leave-balances.php',['csrf'=>csrf_token($balancePage['body']),'action'=>'save_balances','year'=>2026,'employee_id'=>$hrId]);
    check($balancePost['status']===200 && str_contains($balancePost['body'],'Select an employee first.'), 'HR cannot select their own leave balance');
    $before->execute([$hrId]); check((string)$before->fetchColumn()===(string)$balanceBefore, 'HR own leave balance remains unchanged');

    $salaryPage = get_page('/admin/salary.php');
    check(str_contains($salaryPage['body'],'Test Employee') && str_contains($salaryPage['body'],'Self record'), 'HR can manage staff payroll while own salary is read-only');
    get_page('/admin/salary.php?edit='.$ownSalaryId,404);
    $deleteSalary = http_request('POST','/admin/salary.php',['csrf'=>csrf_token($salaryPage['body']),'action'=>'delete','id'=>$ownSalaryId]);
    check($deleteSalary['status']===404, 'HR cannot delete their own salary record');
    $state=$pdo->prepare('SELECT COUNT(*) FROM salaries WHERE id=?'); $state->execute([$ownSalaryId]); check((int)$state->fetchColumn()===1, 'HR own salary record remains unchanged');
    $saveOwnSalary=http_request('POST','/admin/salary.php',['csrf'=>csrf_token($salaryPage['body']),'action'=>'save','employee_id'=>$hrId,'month'=>'2026-11','basic'=>'2000','allowances'=>'0','other_deductions'=>'0','payment_status'=>'Pending']);
    check($saveOwnSalary['status']===200&&str_contains($saveOwnSalary['body'],'HR cannot manage their own salary record.'),'HR cannot create or update their own salary record');
    $state=$pdo->prepare('SELECT COUNT(*) FROM salaries WHERE employee_id=? AND salary_month=?');$state->execute([$hrId,'2026-11-01']);check((int)$state->fetchColumn()===0,'Rejected HR self-payroll save creates no salary record');

    $employeePage = get_page('/admin/employees.php');
    $deleteEmployee = http_request('POST','/admin/employees.php',['csrf'=>csrf_token($employeePage['body']),'action'=>'delete','id'=>$employeeId]);
    check($deleteEmployee['status']===200 && str_contains($deleteEmployee['body'],'Only an administrator can delete employees.'), 'HR cannot delete employee accounts');
    $state=$pdo->prepare('SELECT COUNT(*) FROM users WHERE id=?');$state->execute([$employeeId]);check((int)$state->fetchColumn()===1,'HR employee deletion attempt leaves account unchanged');

    http_request('POST','/logout.php',['csrf'=>$hrCsrf]);
    $employeeCsrf = login_as('test.employee@example.test','TestRole@123','/employee/dashboard.php');
    foreach(['/admin/employees.php','/admin/attendance.php','/admin/leave.php','/admin/leave-balances.php','/admin/holidays.php','/admin/reports.php','/admin/salary.php','/admin/feedback.php','/admin/notices.php','/admin/departments.php'] as $path)
        get_page($path,403);
    get_page('/employee/profile.php');

    http_request('POST','/logout.php',['csrf'=>$employeeCsrf]);
    login_as('admin@gmail.com','Admin@123','/admin/dashboard.php');
    get_page('/admin/departments.php');
    get_page('/admin/leave.php');
    get_page('/admin/leave-balances.php?year=2026');
    get_page('/admin/salary.php');
    echo "\nCompleted $passed isolated HR role checks.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
}
