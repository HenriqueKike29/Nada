<?php
function renderizarTabelaAlternativaGrafico(string $titulo, array $cabecalhos, array $linhas, bool $usarDialogo = false): void {
    $escapar = static function ($valor): string {
        return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
    };
    $renderizarTabela = static function () use ($escapar, $titulo, $cabecalhos, $linhas): void {
        ?>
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
        <?php
    };

    if ($usarDialogo) {
        static $contadorDialogos = 0;
        $contadorDialogos++;
        $dialogoId = 'grafico-tabela-' . $contadorDialogos;
        $tituloDialogoId = $dialogoId . '-titulo';
        ?>
        <button
            class="grafico-dados-abrir"
            type="button"
            aria-haspopup="dialog"
            aria-controls="<?= $escapar($dialogoId) ?>"
            aria-label="Abrir tabela: <?= $escapar($titulo) ?>"
            data-grafico-tabela="<?= $escapar($dialogoId) ?>"
        >Ver tabela</button>
        <dialog class="grafico-tabela-dialog" id="<?= $escapar($dialogoId) ?>" aria-labelledby="<?= $escapar($tituloDialogoId) ?>">
            <header class="grafico-tabela-dialog-cabecalho">
                <h2 id="<?= $escapar($tituloDialogoId) ?>">Dados do gráfico</h2>
                <form method="dialog">
                    <button class="grafico-tabela-dialog-fechar" type="submit" aria-label="Fechar tabela">Fechar</button>
                </form>
            </header>
            <?php $renderizarTabela(); ?>
        </dialog>
        <noscript>
            <details class="grafico-dados">
                <summary>Consultar dados em tabela</summary>
                <?php $renderizarTabela(); ?>
            </details>
        </noscript>
        <?php
        return;
    }
    ?>
    <details class="grafico-dados">
        <summary>Consultar dados em tabela</summary>
        <?php $renderizarTabela(); ?>
    </details>
    <?php
}
?>
