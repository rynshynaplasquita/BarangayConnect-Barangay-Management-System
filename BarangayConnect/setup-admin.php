<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/includes/db.php';
if(db()->query("SELECT COUNT(*) FROM users WHERE role='administrator'")->fetchColumn()>0){exit("Administrator already exists. No changes made.\n");}
echo "New administrator username: ";$u=trim(fgets(STDIN));echo "New password (visible in terminal): ";$pw=trim(fgets(STDIN));if(!preg_match('/^[A-Za-z0-9._-]{3,50}$/',$u)||strlen($pw)<12)exit("Invalid username or password (minimum 12 characters).\n");
db()->prepare("INSERT INTO users(username,password_hash,role,full_name) VALUES(?,?,'administrator','System Administrator')")->execute([$u,password_hash($pw,PASSWORD_DEFAULT)]);echo "Administrator created.\n";
