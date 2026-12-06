<?php
// F1 — Déconnexion
require_once 'includes/functions.php';

$_SESSION = [];
session_destroy();
session_start();
flash('info', 'Tu es déconnecté. À bientôt !');
rediriger('index.php');
