<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
$email=trim($argv[1]??'');
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Provide the email of a newly registered account.
");
$conn->begin_transaction();
if ($conn->query("SELECT id FROM users WHERE role='admin' FOR UPDATE")->num_rows) exit("An admin already exists.
");
$q=$conn->prepare("UPDATE users SET role='admin',auth_version=auth_version+1 WHERE email=? AND role='student' AND is_locked=0 AND NOT EXISTS (SELECT 1 FROM rental_requests WHERE student_id=users.id)");
$q->execute([$email]);
if ($q->affected_rows!==1) exit("Account not eligible.
");
$conn->commit();
echo "OK
";
