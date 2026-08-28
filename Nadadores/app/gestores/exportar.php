<?php
// Dados de exemplo
$dados = [
    ['Nome', 'Email', 'Cidade'],
    ['João Silva', 'joao@email.com', 'Lisboa'],
    ['Maria Santos', 'maria@email.com', 'Porto'],
    ['Pedro Costa', 'pedro@email.com', 'Braga'],
    ['Ana Oliveira', 'ana@email.com', 'Covilhã'],
];

// Headers para download
header('Content-Type: application/vnd.ms-excel; charset=ISO-8859-1');
header('Content-Disposition: attachment; filename="contactos.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Enviar dados como CSV
$output = fopen('php://output', 'w');

foreach ($dados as $linha) {
    // Converter cada valor para ISO-8859-1
    $linha_convertida = array_map(function($valor) {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $valor);
    }, $linha);
    
    fputcsv($output, $linha_convertida, ';');
}

fclose($output);
exit;
?>