<?php
// Dados de exemplo
$dados = [
    ['Nome', 'Email', 'Cidade'],
    ['João Silva', 'joao@email.com', 'Lisboa'],
    ['Maria Santos', 'maria@email.com', 'Porto'],
    ['Pedro Costa', 'pedro@email.com', 'Braga'],
    ['Ana Oliveira', 'ana@email.com', 'Covilhã'],
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exportar para CSV</title>
    <style>
        body {
            font-family: "Manrope", Arial, Helvetica, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
        }
        
        h1 {
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        table thead {
            background-color: #4CAF50;
            color: white;
        }
        
        table th, table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        table tbody tr:hover {
            background-color: #f5f5f5;
        }
        
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        
        button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <h1>Lista de Contactos</h1>
    
    <table>
        <thead>
            <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Cidade</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Mostrar dados na tabela (sem o header)
            for ($i = 1; $i < count($dados); $i++) {
                echo "<tr>";
                echo "<td>" . $dados[$i][0] . "</td>";
                echo "<td>" . $dados[$i][1] . "</td>";
                echo "<td>" . $dados[$i][2] . "</td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
    
    <button onclick="exportarCSV()">📥 Exportar para Excel</button>
    
    <script>
        function exportarCSV() {
            window.location.href = 'exportar.php';
        }
    </script>
</body>
</html>