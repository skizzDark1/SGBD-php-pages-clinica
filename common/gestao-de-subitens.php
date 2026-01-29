<?php
require_once "common.php";
global $edit_page;
echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';

if (is_user_logged_in() && current_user_can('manage_subitems')) {
    $nomeSubitem = $tipoValor = $item = $tipoCampo = $tipoUnidade = $ordemCampo = $obrigatorio = "";
    if (isset($_POST['submeter'])) {
        $nomeSubitem = trim($_POST['nome'] ?? '');
        $tipoValor = $_POST['tipo1'] ?? '';
        $item = $_POST['item'] ?? '';
        $tipoCampo = $_POST['tipo2'] ?? '';
        $tipoUnidade = trim($_POST['unidade'] ?? '');
        $ordemCampo = trim($_POST['ordemcampo'] ?? '');
        $tamanhoCampo = trim($_POST['tamanhoCampo'] ?? '');
        $obrigatorio = $_POST['obrigatorio'] ?? '';
        $erros = [];

        if (!$nomeSubitem) $erros[] = "O campo Nome do subitem é obrigatório.";
        else if (!ValidationWord($nomeSubitem)) $erros[] = "O campo Nome do subitem é obrigatório.";
        if (!$tipoValor) $erros[] = "O campo Tipo de Valor é obrigatório.";
        if (!$item) $erros[] = "O campo Item é obrigatório.";
        if (!$tipoCampo) $erros[] = "O campo Tipo do campo do formulário é obrigatório.";
        if ($ordemCampo <= 0) $erros[] = "O campo Ordem do campo no formulário é obrigatório.";
        if (!$tamanhoCampo) $erros[] = "O Tamanho do campo no formulário é obrigatório.";
        if (!$obrigatorio) $erros[] = "Tens de indicar se é obrigatório ou não.";
        if ($obrigatorio == "nao") {$obrigatorio = "0";}
        if ($obrigatorio == "sim") {$obrigatorio = "1";}
        if (!empty($erros)) {
            foreach ($erros as $e) {
                echo "<p style='color:red; margin:10px 0;'>$e</p>";
            }
            echo '<p><a href="#" onclick="history.back()" style="color:mediumblue;">Voltar atrás</a></p>';
            exit;
        }
        $tipoUnidade_id = null;
        $unit_name_esc = mysqli_real_escape_string($ligacao, $tipoUnidade);
        $querytipoUnidade = "SELECT id, name FROM subitem_unit_type WHERE LOWER(name) = LOWER('{$unit_name_esc}') LIMIT 1";
        $resultadotipoUnidade = mysqli_query($ligacao, $querytipoUnidade);

        if ($resultadotipoUnidade && mysqli_num_rows($resultadotipoUnidade) > 0) {
            $row_unit = mysqli_fetch_assoc($resultadotipoUnidade); // insere novo tipo de unidade
            $tipoUnidade_id = (int)$row_unit['id'];
        } else {
            $sql_ins_unit = "INSERT INTO subitem_unit_type (name) VALUES ('{$unit_name_esc}')"; // se não existir, insere novo tipo de unidade com esse nome
            if (mysqli_query($ligacao, $sql_ins_unit)) {
                $idUnidade = "SELECT id FROM subitem_unit_type WHERE name = '".mysqli_real_escape_string($ligacao, $tipoUnidade)."'";
                $resultado_idUnidade = mysqli_query($ligacao, $idUnidade);
                $row_idUnidade = mysqli_fetch_assoc($resultado_idUnidade);
                $tipoUnidade_id = $row_idUnidade['id'];
            } else {
                echo "<p style='color:red;'>Erro ao inserir tipo de unidade: " . mysqli_error($ligacao) . "</p>";
                exit;
            }
        }

        // Inserção
        $sql_insert = "
        INSERT INTO subitem 
        (name, item_id, value_type,unit_type_id, form_field_type, form_field_order, mandatory)
        VALUES (
            '".mysqli_real_escape_string($ligacao, $nomeSubitem)."',
            '".(int)$item."',
            '".mysqli_real_escape_string($ligacao, $tipoValor)."',
            '".mysqli_real_escape_string($ligacao, $tipoUnidade_id)."',
            '".mysqli_real_escape_string($ligacao, $tipoCampo)."',
            '".(int)$ordemCampo."',
            '".(int)$obrigatorio."'
        )
    ";

        if (mysqli_query($ligacao, $sql_insert)) {

            echo "<br><h3>Gestão de subitens - inserção</h3>";
            echo "<p><strong>Inseriu os dados de novo item com sucesso.</strong></p>";
            echo '<div style="margin-left: -5px; margin-top: -25px">
        </div>';
            echo '<form method="post">';
            echo '<input type=submit name="Registos" value="Continuar">';
            echo '</form>';
            exit;
        } else {
            echo "<p style='color: red; font-weight: bold; margin-top: 10px;'>Erro ao adicionar o subitem: " . mysqli_error($ligacao) . "</p>";
        }
    }
    $query = "SELECT subitem.*,item.name AS item_name,COALESCE(subitem_unit_type.name,'-') AS unidade
                FROM subitem
                RIGHT JOIN item ON subitem.item_id = item.id
                LEFT JOIN subitem_unit_type 
                ON subitem_unit_type.id = subitem.unit_type_id";

    $result = mysqli_query($ligacao, $query);

    if (mysqli_num_rows($result) > 0) {
        $subitems_by_items = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $item_name = $row['item_name'];

            if (!isset($subitems_by_items[$item_name])) {
                $subitems_by_items[$item_name] = [];
            }

            if ($row['id'] !== null) {
                $subitems_by_items[$item_name][] = $row;
            }
        }

        /* echo '<link rel="ag.css" href="ag.css">';

        echo '<table class="gestao-de-subitens">';
        echo '<colgroup>
        <col class="col-item">
        <col class="col-id">
        <col class="col-subitem">
        <col class="col-tipovalor">
        <col class="col-nomecampoformulario">
        <col class="col-tipounidade">
        <col class="col-ordemcampoformulario">
        <col class="col-tamanhocampoformulario">
        <col class="col-obrigatorio">
        <col class="col-estado">
        <col class="col-acao">
      </colgroup>'; */

        echo "<div class='tabela-container''><table style='width:100%'class='listagem'>";
        echo '<tr>
        <th style="text-align:left;">item</th>
        <th style="text-align:left;">id</th>
        <th style="text-align:left;">subitem</th>
        <th style="text-align:left;">tipo de valor</th>
        <th style="text-align:left;">nome de campo no formulário</th>
        <th style="text-align:left;">tipo de unidade</th>
        <th style="text-align:left;">ordem do campo no formulário</th>
        <th style="text-align:left;">tamanho do campo no formulário</th>
        <th style="text-align:left;">obrigatório</th>
        <th style="text-align:left;">estado</th>
        <th style="text-align:left;">ação</th>
      </tr>';

        foreach ($subitems_by_items as $item_name => $subitems) {

            if (count($subitems) == 0) {
                echo "<tr>
                <td>$item_name</td>
                <td colspan='10' align='center'>este item não tem subitens</td>
            </tr>";
                continue;
            }

            $rowspan = count($subitems);
            $first = true;

            foreach ($subitems as $subitem) {
                echo "<tr>";

                if ($first) {
                    echo "<td rowspan='$rowspan'>$item_name</td>";
                    $first = false;
                }
                $queryUnidade  = "SELECT name FROM subitem_unit_type WHERE sub_unit_type.id = ".$subitem["unit_type_id"];
                $result_unidade = mysqli_query($ligacao, $queryUnidade);
                if ($result_unidade && mysqli_num_rows($result_unidade) > 0) {
                    $row_unidade = mysqli_fetch_assoc($result_unidade);
                    $unidade = $row_unidade['name'];
                }

                $action = "<a href='$edit_page?tipo=EditarSubitem&id={$subitem['id']}'>[editar]</a> ";
                $action .= ($subitem['state'] === 'active')
                    ? "<a href='$edit_page?tipo=EstadoSubitem&estado=desativar&id={$subitem['id']}'>[desativar]</a>"
                    : "<a href='$edit_page?tipo=EstadoSubitem&estado=ativar&id={$subitem['id']}'>[ativar]</a>";
                $action .= " <a href='$edit_page?tipo=ApagarSubitem&id={$subitem['id']}'>[apagar]</a>";

                echo "<td>{$subitem['id']}</td>";
                echo "<td>{$subitem['name']}</td>";
                echo "<td>{$subitem['value_type']}</td>";
                echo "<td>{$subitem['form_field_name']}</td>";
                echo "<td>{$subitem['unidade']}</td>";
                echo "<td>{$subitem['form_field_order']}</td>";
                echo "<td>{$subitem['form_field_size']}</td>";
                echo "<td>" . ($subitem['mandatory'] == 1 ? 'sim' : 'não') . "</td>";
                echo "<td>{$subitem['state']}</td>";
                echo "<td>$action</td>";
                echo "</tr>";
            }
        }

        echo "</table>";
    }
    $query1= "SELECT DISTINCT(value_type) FROM subitem "; // pega int, enum, text e double
    $result1 = mysqli_query($ligacao, $query1);

    $query2= "SELECT DISTINCT(form_field_type) FROM subitem "; // pega selectbox, text, radio, ...
    $result2 = mysqli_query($ligacao, $query2);

// FORMULÁRIO
// Título e obrigatório
    echo '<h3 style="font-size: 16px; margin-top: -25px;">Gestão de subitens - introdução</h3>';
    echo '<span style="color: red; font-weight: bold; font-size: 16px;">* Obrigatório</span>';

    echo '<form action="" method="POST" style="margin-top: 10px;">';
    echo '<input type="hidden" name="estado" value="inserir">';

// Nome do subitem
    echo '<div style="margin-bottom: 5px;">
            <label><strong>Nome do subitem: <span style="color: red;">*</span></strong></label><br>
            <input type="text" name="nome" style="margin-top: 3px;">
          </div>';

// Linha flex
    echo '<div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: -5px;">';
// Tipo de valor
    echo '<div style="display: flex; align-items: center; flex-wrap: wrap;">
            <label style="margin-right: 0px;"><strong>Tipo de valor<span style="color: red;"></span></strong></label>
          </div>';
    if (mysqli_num_rows($result1) > 0) {
        while ($tipo = mysqli_fetch_assoc($result1)) {

            $value = $tipo['value_type']; // <-- AQUI ESTÁ O VALOR CORRETO

            echo "<label style='margin-right: -5px;'>
                <input type='radio' name= 'tipo1' value='{$value}'> {$value}
              </label>";
        }
    }
    echo '  </div>
      </div>';

// Item
    echo '<div style="margin-bottom: 10px;">
           <strong>Item<span style="color:red">*</span></strong><br>
         <select name="item" style="width:100%; margin-top:4px;">
                <option value="">Selecione uma das opções</option>';

    $q_items = mysqli_query($ligacao, "SELECT id, name FROM item ORDER BY name ASC");
    if ($q_items) {
        while ($i = mysqli_fetch_assoc($q_items)) {
            $id = (int)$i['id'];
            $name = htmlspecialchars($i['name']);
            echo "<option value='{$id}'>{$name}</option>";
        }
    }

    echo '    </select>
      </div>';

    echo '</div>';
// Tipo do campo do formulário

    echo '<div style="display: flex; flex-wrap: wrap; margin-top: -5px">
            <label style="margin-right: 0px;"><strong>Tipo do campo do formulário<span style="color: red;">*</span></strong></label>';
    if (mysqli_num_rows($result2) > 0) {
        while ($tipo = mysqli_fetch_assoc($result2)) {

            $value = $tipo['form_field_type']; // <-- AQUI ESTÁ O VALOR CORRETO

            echo "<label style='margin-right: -2px; margin-top: 0px'>
                <input type='radio' name= 'tipo2' value='{$value}'> {$value}
              </label>";
        }
    }
    echo '</div>';

// Tipo de Unidade
    echo '<div style="margin-bottom: 5px;">
            <label><strong>Tipo de unidade</strong></label><br>
            <input type="text" name="unidade" style="margin-top: 3px;">
          </div>';

// Ordem do campo no formulário
    echo '<div style="margin-bottom: 5px;">
            <label><strong>Ordem do campo no formulário: <span style="color: red;">*</span></strong></label><br>
            <input type="text" name="ordemcampo" style="margin-top: 3px;">
          </div>';

// Tamanho do campo no formulário
    echo '<div style="margin-bottom: 5px;">
            <label><strong>Tamanho do campo no formulário: <span style="color: red;">*</span></strong></label><br>
            <input type="text" name="tamanhoCampo" style="margin-top: 3px;">
          </div>';

// Obrigatório
    echo '<div style="margin-bottom: 5px;">
            <label><strong>Obrigatório<span style="color: red;">*</span></strong></label><strong>
                <input type="radio" name="obrigatorio" value="nao" >não
            </strong><label><strong>
                <input type="radio" name="obrigatorio" value="sim">sim 
            <label></strong>
          </div>';

// Botão Submeter
    echo '<div style="margin-left: 0px;">
        <input type="submit" id="botao-vermelho-verde" name="submeter" value="submeter"></div>';
    echo '<style>
        .btn-submeter {
            background-color: royalblue; color: white; font-weight: bold; cursor: pointer;
            transition: background-color 0.2s ease-in-out;
        }
        .btn-submeter:hover {
            background-color: mediumblue;
        }
      </style>';
    echo '</form>';

} else {

    echo '<h3>Erro</h3>';
    echo '<p style="color: red;"><strong>Não tem autorização para aceder a esta página.</strong></p>';
}

mysqli_close($ligacao);
?>