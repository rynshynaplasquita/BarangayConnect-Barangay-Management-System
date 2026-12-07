<?php
function bc_session(string $portal): void {
 if(session_status()===PHP_SESSION_ACTIVE) return;
 session_name($portal==='login'?'BC_LOGIN':($portal==='citizen'?'BC_CITIZEN':'BC_ADMIN'));
 // Explicitly select the cookie for this portal, including after switching sessions.
 $cookie = $_COOKIE[session_name()] ?? '';
 session_id(is_string($cookie) && preg_match('/^[a-zA-Z0-9,-]{1,256}$/D', $cookie) ? $cookie : '');
 session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
 ini_set('session.use_strict_mode','1'); session_start();
}
