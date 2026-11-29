<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/sesion.php';

cerrarSesionWeb(true);

header('Location: login.php?cerrada=1', true, 303);
exit;
