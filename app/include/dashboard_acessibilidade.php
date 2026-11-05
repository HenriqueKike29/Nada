<?php
function renderizarTabelaAlternativaGrafico(string $titulo, array $cabecalhos, array $linhas): void {
    $escapar = static function ($valor): string {
        return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
    };
    ?>
    <details class="grafico-dados">
        <summary>Consultar dados em tabela</summary>
        <div class="grafico-tabela-scroll">
            <table class="grafico-tabela">
                <caption><?= $escapar($titulo) ?></caption>
                <thead>
                    <tr>
                        <?php foreach ($cabecalhos as $cabecalho): ?>
                            <th scope="col"><?= $escapar($cabecalho) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$linhas): ?>
                        <tr>
                            <td colspan="<?= count($cabecalhos) ?>">Sem dados para apresentar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($linhas as $linha): ?>
                            <tr>
                                <?php foreach (array_values($linha) as $indice => $valor): ?>
                                    <?php if ($indice === 0): ?>
                                        <th scope="row"><?= $escapar($valor) ?></th>
                                    <?php else: ?>
                                        <td><?= $escapar($valor) ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </details>
    <?php
}
?>
