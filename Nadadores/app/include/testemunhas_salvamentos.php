<?php

function indicativosPaises(): array
{
    $paises = [
        '+351' => 'Portugal (+351)',
        '+34' => 'Espanha (+34)',
        '+33' => 'França (+33)',
        '+44' => 'Reino Unido (+44)',
        '+49' => 'Alemanha (+49)',
        '+39' => 'Itália (+39)',
        '+31' => 'Países Baixos (+31)',
        '+32' => 'Bélgica (+32)',
        '+41' => 'Suíça (+41)',
        '+352' => 'Luxemburgo (+352)',
        '+353' => 'Irlanda (+353)',
        '+55' => 'Brasil (+55)',
        '+244' => 'Angola (+244)',
        '+258' => 'Moçambique (+258)',
        '+238' => 'Cabo Verde (+238)',
        '+245' => 'Guiné-Bissau (+245)',
        '+239' => 'São Tomé e Príncipe (+239)',
        '+27' => 'África do Sul (+27)',
        '+1' => 'Estados Unidos, Canadá e Caraíbas (+1)',
        '+1473' => 'Granada (+1 473)',
        '+1758' => 'Santa Lúcia (+1 758)',
        '+1784' => 'São Vicente e Granadinas (+1 784)',
        '+1246' => 'Barbados (+1 246)',
        '+1268' => 'Antígua e Barbuda (+1 268)',
        '+58' => 'Venezuela (+58)',
        '+40' => 'Roménia (+40)',
        '+48' => 'Polónia (+48)',
        '+380' => 'Ucrânia (+380)',
        '+30' => 'Grécia (+30)',
        '+36' => 'Hungria (+36)',
        '+43' => 'Áustria (+43)',
        '+45' => 'Dinamarca (+45)',
        '+46' => 'Suécia (+46)',
        '+47' => 'Noruega (+47)',
        '+350' => 'Gibraltar (+350)',
        '+354' => 'Islândia (+354)',
        '+355' => 'Albânia (+355)',
        '+356' => 'Malta (+356)',
        '+357' => 'Chipre (+357)',
        '+358' => 'Finlândia (+358)',
        '+359' => 'Bulgária (+359)',
        '+370' => 'Lituânia (+370)',
        '+371' => 'Letónia (+371)',
        '+372' => 'Estónia (+372)',
        '+373' => 'Moldávia (+373)',
        '+374' => 'Arménia (+374)',
        '+375' => 'Bielorrússia (+375)',
        '+376' => 'Andorra (+376)',
        '+377' => 'Mónaco (+377)',
        '+378' => 'San Marino (+378)',
        '+381' => 'Sérvia (+381)',
        '+382' => 'Montenegro (+382)',
        '+383' => 'Kosovo (+383)',
        '+385' => 'Croácia (+385)',
        '+386' => 'Eslovénia (+386)',
        '+387' => 'Bósnia e Herzegovina (+387)',
        '+389' => 'Macedónia do Norte (+389)',
        '+420' => 'Chéquia (+420)',
        '+421' => 'Eslováquia (+421)',
        '+423' => 'Liechtenstein (+423)',
        '+7' => 'Rússia / Cazaquistão (+7)',
        '+20' => 'Egito (+20)',
        '+212' => 'Marrocos (+212)',
        '+213' => 'Argélia (+213)',
        '+216' => 'Tunísia (+216)',
        '+218' => 'Líbia (+218)',
        '+220' => 'Gâmbia (+220)',
        '+221' => 'Senegal (+221)',
        '+222' => 'Mauritânia (+222)',
        '+223' => 'Mali (+223)',
        '+224' => 'Guiné (+224)',
        '+225' => 'Costa do Marfim (+225)',
        '+226' => 'Burkina Faso (+226)',
        '+227' => 'Níger (+227)',
        '+228' => 'Togo (+228)',
        '+229' => 'Benim (+229)',
        '+230' => 'Maurícia (+230)',
        '+231' => 'Libéria (+231)',
        '+232' => 'Serra Leoa (+232)',
        '+233' => 'Gana (+233)',
        '+234' => 'Nigéria (+234)',
        '+235' => 'Chade (+235)',
        '+236' => 'República Centro-Africana (+236)',
        '+237' => 'Camarões (+237)',
        '+240' => 'Guiné Equatorial (+240)',
        '+241' => 'Gabão (+241)',
        '+242' => 'República do Congo (+242)',
        '+243' => 'República Democrática do Congo (+243)',
        '+248' => 'Seicheles (+248)',
        '+249' => 'Sudão (+249)',
        '+250' => 'Ruanda (+250)',
        '+251' => 'Etiópia (+251)',
        '+252' => 'Somália (+252)',
        '+253' => 'Djibouti (+253)',
        '+254' => 'Quénia (+254)',
        '+255' => 'Tanzânia (+255)',
        '+256' => 'Uganda (+256)',
        '+257' => 'Burundi (+257)',
        '+260' => 'Zâmbia (+260)',
        '+261' => 'Madagáscar (+261)',
        '+262' => 'Reunião / Mayotte (+262)',
        '+263' => 'Zimbabué (+263)',
        '+264' => 'Namíbia (+264)',
        '+265' => 'Malawi (+265)',
        '+266' => 'Lesoto (+266)',
        '+267' => 'Botsuana (+267)',
        '+268' => 'Essuatíni / Eswatini (+268)',
        '+269' => 'Comores (+269)',
        '+290' => 'Santa Helena (+290)',
        '+291' => 'Eritreia (+291)',
        '+297' => 'Aruba (+297)',
        '+298' => 'Ilhas Faroé (+298)',
        '+299' => 'Gronelândia (+299)',
        '+500' => 'Ilhas Malvinas (+500)',
        '+501' => 'Belize (+501)',
        '+502' => 'Guatemala (+502)',
        '+503' => 'El Salvador (+503)',
        '+504' => 'Honduras (+504)',
        '+505' => 'Nicarágua (+505)',
        '+506' => 'Costa Rica (+506)',
        '+507' => 'Panamá (+507)',
        '+508' => 'São Pedro e Miquelão (+508)',
        '+509' => 'Haiti (+509)',
        '+51' => 'Peru (+51)',
        '+52' => 'México (+52)',
        '+53' => 'Cuba (+53)',
        '+54' => 'Argentina (+54)',
        '+56' => 'Chile (+56)',
        '+57' => 'Colômbia (+57)',
        '+591' => 'Bolívia (+591)',
        '+592' => 'Guiana (+592)',
        '+593' => 'Equador (+593)',
        '+594' => 'Guiana Francesa (+594)',
        '+595' => 'Paraguai (+595)',
        '+596' => 'Martinica (+596)',
        '+597' => 'Suriname (+597)',
        '+598' => 'Uruguai (+598)',
        '+599' => 'Curaçau / Caraíbas Neerlandesas (+599)',
        '+60' => 'Malásia (+60)',
        '+61' => 'Austrália (+61)',
        '+62' => 'Indonésia (+62)',
        '+63' => 'Filipinas (+63)',
        '+64' => 'Nova Zelândia (+64)',
        '+65' => 'Singapura (+65)',
        '+66' => 'Tailândia (+66)',
        '+673' => 'Brunei (+673)',
        '+674' => 'Nauru (+674)',
        '+675' => 'Papua-Nova Guiné (+675)',
        '+676' => 'Tonga (+676)',
        '+677' => 'Ilhas Salomão (+677)',
        '+678' => 'Vanuatu (+678)',
        '+679' => 'Fiji (+679)',
        '+680' => 'Palau (+680)',
        '+681' => 'Wallis e Futuna (+681)',
        '+682' => 'Ilhas Cook (+682)',
        '+683' => 'Niue (+683)',
        '+685' => 'Samoa (+685)',
        '+686' => 'Quiribáti (+686)',
        '+687' => 'Nova Caledónia (+687)',
        '+688' => 'Tuvalu (+688)',
        '+689' => 'Polinésia Francesa (+689)',
        '+690' => 'Tokelau (+690)',
        '+691' => 'Micronésia (+691)',
        '+692' => 'Ilhas Marshall (+692)',
        '+81' => 'Japão (+81)',
        '+82' => 'Coreia do Sul (+82)',
        '+84' => 'Vietname (+84)',
        '+86' => 'China (+86)',
        '+850' => 'Coreia do Norte (+850)',
        '+852' => 'Hong Kong (+852)',
        '+853' => 'Macau (+853)',
        '+855' => 'Camboja (+855)',
        '+856' => 'Laos (+856)',
        '+880' => 'Bangladesh (+880)',
        '+886' => 'Taiwan (+886)',
        '+90' => 'Turquia (+90)',
        '+91' => 'Índia (+91)',
        '+92' => 'Paquistão (+92)',
        '+93' => 'Afeganistão (+93)',
        '+94' => 'Sri Lanka (+94)',
        '+95' => 'Myanmar (+95)',
        '+960' => 'Maldivas (+960)',
        '+961' => 'Líbano (+961)',
        '+962' => 'Jordânia (+962)',
        '+963' => 'Síria (+963)',
        '+964' => 'Iraque (+964)',
        '+965' => 'Kuwait (+965)',
        '+966' => 'Arábia Saudita (+966)',
        '+967' => 'Iémen (+967)',
        '+968' => 'Omã (+968)',
        '+970' => 'Palestina (+970)',
        '+971' => 'Emirados Árabes Unidos (+971)',
        '+972' => 'Israel (+972)',
        '+973' => 'Barém (+973)',
        '+974' => 'Catar (+974)',
        '+975' => 'Butão (+975)',
        '+976' => 'Mongólia (+976)',
        '+977' => 'Nepal (+977)',
        '+98' => 'Irão (+98)',
        '+992' => 'Tajiquistão (+992)',
        '+993' => 'Turquemenistão (+993)',
        '+994' => 'Azerbaijão (+994)',
        '+995' => 'Geórgia (+995)',
        '+996' => 'Quirguistão (+996)',
        '+998' => 'Uzbequistão (+998)'
    ];

    $normalizar = static function (string $pais): string {
        $pais = strtolower(strtr($pais, [
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A',
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'Ç' => 'C', 'ç' => 'c',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ñ' => 'N', 'ñ' => 'n'
        ]));
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $pais));
    };

    uasort($paises, static function (string $a, string $b) use ($normalizar): int {
        return strcmp($normalizar($a), $normalizar($b));
    });

    return $paises;
}

function opcoesIndicativo(?string $selecionado = '+351'): string
{
    $opcoes = '';
    foreach (indicativosPaises() as $indicativo => $pais) {
        $selected = $selecionado === $indicativo ? ' selected' : '';
        $opcoes .= '<option value="' . htmlspecialchars($indicativo, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>'
            . htmlspecialchars($pais, ENT_QUOTES, 'UTF-8') . '</option>';
    }

    return $opcoes;
}

function rotuloIndicativo(?string $selecionado = '+351'): string
{
    $indicativos = indicativosPaises();
    return $indicativos[$selecionado ?? ''] ?? $indicativos['+351'];
}

function lerTestemunhasSalvamento(array $dados, ?string &$erro): ?array
{
    $nomes = $dados['testemunha_nome'] ?? [];
    $contactos = $dados['testemunha_contacto'] ?? [];
    $indicativos = $dados['testemunha_indicativo'] ?? [];
    if (!is_array($nomes) || !is_array($contactos) || !is_array($indicativos)
        || count($nomes) !== count($contactos) || count($nomes) !== count($indicativos)) {
        $erro = 'Os dados das testemunhas são inválidos.';
        return null;
    }

    $testemunhas = [];
    $paresTestemunhas = [];
    $indicativosPermitidos = indicativosPaises();
    foreach ($nomes as $indice => $nomeRecebido) {
        $contactoRecebido = $contactos[$indice] ?? null;
        $indicativoRecebido = $indicativos[$indice] ?? null;
        if (!is_string($nomeRecebido) || !is_string($contactoRecebido) || !is_string($indicativoRecebido)) {
            $erro = 'Os dados das testemunhas são inválidos.';
            return null;
        }

        $nome = trim($nomeRecebido);
        $contacto = trim($contactoRecebido);
        $indicativo = trim($indicativoRecebido);

        if ($nome === '' && $contacto === '') {
            continue;
        }
        if ($nome === '' || $contacto === '' || !isset($indicativosPermitidos[$indicativo])) {
            $erro = 'Preenche o nome e o contacto de cada testemunha adicionada.';
            return null;
        }
        $digitosIndicativo = substr($indicativo, 1);
        if (!preg_match('/^[0-9]{4,14}$/D', $contacto)
            || strlen($digitosIndicativo) + strlen($contacto) > 15) {
            $erro = 'O contacto deve conter entre 4 algarismos e o limite máximo de 15 algarismos, incluindo o indicativo.';
            return null;
        }

        $tamanhoNome = preg_match_all('/./us', $nome);
        if ($tamanhoNome === false || $tamanhoNome > 255) {
            $erro = 'O nome da testemunha não pode exceder 255 caracteres.';
            return null;
        }

        $nomeNormalizado = preg_replace('/\s+/u', ' ', $nome);
        if ($nomeNormalizado === null) {
            $erro = 'Os dados das testemunhas são inválidos.';
            return null;
        }
        $nomeNormalizado = function_exists('mb_strtolower')
            ? mb_strtolower($nomeNormalizado, 'UTF-8')
            : strtolower($nomeNormalizado);
        $chaveTestemunha = $nomeNormalizado . "\0" . $indicativo . "\0" . $contacto;
        if (isset($paresTestemunhas[$chaveTestemunha])) {
            $erro = 'A mesma testemunha não pode ser adicionada mais do que uma vez no mesmo salvamento.';
            return null;
        }
        $paresTestemunhas[$chaveTestemunha] = true;

        $testemunhas[] = ['nome' => $nome, 'indicativo' => $indicativo, 'contacto' => $contacto];
    }

    return $testemunhas;
}

function guardarTestemunhasSalvamento(mysqli $conn, int $salvamentoID, array $testemunhas): bool
{
    if (!$testemunhas) {
        return true;
    }

    $stmt = $conn->prepare(
        'INSERT INTO tb_salvamento_testemunhas (SalvamentoID, Nome, Indicativo, Contacto) VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
        return false;
    }

    foreach ($testemunhas as $testemunha) {
        $stmt->bind_param('isss', $salvamentoID, $testemunha['nome'], $testemunha['indicativo'], $testemunha['contacto']);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
    }

    $stmt->close();
    return true;
}

function carregarTestemunhasPorSalvamento(mysqli $conn, ?int $utilizadorID = null): array
{
    if ($utilizadorID === null) {
        $result = $conn->query(
            'SELECT testemunhas.SalvamentoID, testemunhas.Nome, testemunhas.Indicativo, testemunhas.Contacto
             FROM tb_salvamento_testemunhas AS testemunhas
             INNER JOIN tb_salvamentos AS salvamentos ON salvamentos.SalvamentoID = testemunhas.SalvamentoID
             ORDER BY testemunhas.SalvamentoID, testemunhas.TestemunhaID'
        );
    } else {
        $stmt = $conn->prepare(
            'SELECT testemunhas.SalvamentoID, testemunhas.Nome, testemunhas.Indicativo, testemunhas.Contacto
             FROM tb_salvamento_testemunhas AS testemunhas
             INNER JOIN tb_salvamentos AS salvamentos ON salvamentos.SalvamentoID = testemunhas.SalvamentoID
             WHERE salvamentos.UtilizadorID = ?
             ORDER BY testemunhas.SalvamentoID, testemunhas.TestemunhaID'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
        }
        $stmt->bind_param('i', $utilizadorID);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
        }
        $result = $stmt->get_result();
    }

    if (!$result) {
        throw new RuntimeException('Não foi possível carregar as testemunhas dos salvamentos.');
    }

    $testemunhasPorSalvamento = [];
    while ($row = $result->fetch_assoc()) {
        $testemunhasPorSalvamento[(int)$row['SalvamentoID']][] = [
            'nome' => $row['Nome'],
            'indicativo' => $row['Indicativo'],
            'contacto' => $row['Contacto']
        ];
    }

    if (isset($stmt)) {
        $stmt->close();
    }

    return $testemunhasPorSalvamento;
}
