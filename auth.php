<?php
require_once 'config.php';

// Verifica autenticação
if (!isset($_SESSION['usuario_autenticado'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

// Verifica inatividade (30 minutos)
$inatividade = 1800; // 30 minutos em segundos
if (isset($_SESSION['ultima_atividade']) && (time() - $_SESSION['ultima_atividade'] > $inatividade)) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}
$_SESSION['ultima_atividade'] = time();

// Verifica user agent para prevenir session hijacking
if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== md5($_SERVER['HTTP_USER_AGENT'])) {
    session_unset();
    session_destroy();
    header('Location: login.php?security=1');
    exit;
} elseif (!isset($_SESSION['user_agent'])) {
    $_SESSION['user_agent'] = md5($_SERVER['HTTP_USER_AGENT']);
}