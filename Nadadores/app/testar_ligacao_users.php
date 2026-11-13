<?php
require 'include/session.php';
require 'include/ligacao_users.php';

$resultado = $bd_users->query(
    'SELECT u.id FROM users u
     LEFT JOIN permission_role pr ON pr.role_id = u.role_id
     LIMIT 1'
);
echo $resultado ? 'Ligação à BD estabelecida.' : 'Falha no teste.';