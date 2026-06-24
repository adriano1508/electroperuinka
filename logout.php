<?php
require_once __DIR__ . '/includes/funciones.php';
session_destroy();
redirect('/index.php');
