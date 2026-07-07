<?php
require '../include/session.php';
verificar_tipo(3);
require '../include/db_connect.php';
$resultado = $conn->query("SELECT * FROM gestores_utilizadores where Cargo = 2");
?>
<h2>Lista de Gestores</h2>
<table border="1" cellpadding="5">
<tr>
<th>ID</th>
<th>Nome</th>
<th>Pass</th>
</tr>
<?php while($row = $resultado->fetch_assoc()) { ?>
<tr>
<td><?= $row["UtilizadorID"] ?></td>
<td><?= $row["Nome"] ?></td>
<td><?= $row["Pass"] ?></td>

</tr>
<?php } ?>
</table>
<a href="../include/logout.php">Voltar</a>