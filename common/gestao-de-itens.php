<?php
require_once "common.php";
global $edit_page;

echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';

if (is_user_logged_in() && current_user_can('manage_items')) {
    $nomeItem = $tipoItem = $estadoItem = "";
    if (isset($_POST['submeter'])) {
        $nomeSubitem = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $tipoItem = $_POST['tipo'] ?? '';
        $estadoItem = $_POST['estado'] ?? '';
        $erros = [];

        if (!$nomeItem)   $erros[] = "O campo Nome é obrigatório.";
        else if (!ValidationWord($nomeItem)) $erros[] = "O campo Nome é obrigatório.";
        if (!$tipoItem)   $erros[] = "O campo Tipo é obrigatório.";
        if (!$estadoItem) $erros[] = "O campo Estado é obrigatório.";

        if (!empty($erros)) {
            foreach ($erros as $e) {
                echo "<p style='color: red;'>$e</p>";
            }

            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        }

        // Inserção
        $sql_insert = "
        INSERT INTO item (name, item_type_id, state)
        VALUES ('" . mysqli_real_escape_string($ligacao, $nomeItem) . "', 
                '" . (int)$tipoItem . "', 
                '" . mysqli_real_escape_string($ligacao, $estadoItem) . "')
    ";

        if (mysqli_query($ligacao, $sql_insert)) {

            echo "<br><h3>Gestão de itens - inserção</h3>";
            echo "<p><strong>Inseriu os dados de novo item com sucesso.</strong></p>";
            echo '<div style="margin-left: -5px; margin-top: -25px">
        </div>';
            echo '<form method="post">';
            echo '<input type=submit name="Registos" value="Continuar">';
            echo '</form>';
            exit;
        } else {
            echo "<p style='color: red; font-weight: bold; margin-top: 10px;'>Erro ao adicionar o item: " . mysqli_error($ligacao) . "</p>";
        }
    }
    $query = " 
        SELECT it.id AS type_id, i.id AS item_id, i.name AS item_name, it.name AS item_type_name, i.state 
        FROM item_type it 
        LEFT JOIN item i ON i.item_type_id = it.id
        ORDER BY it.name ASC, i.name ASC
    ";
    $result = mysqli_query($ligacao, $query);

    if (mysqli_num_rows($result) > 0) {
        $items_by_type = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $type_name = $row['item_type_name'];

            // Se ainda não existir o tipo no array, cria-o
            if (!isset($items_by_type[$type_name])) {
                $items_by_type[$type_name] = [];
            }
            // Só adiciona se realmente houver um item
            if ($row['item_id'] !== null) {
                $items_by_type[$type_name][] = $row;
            }
        }

        echo '<div class="tabela-container"><table class="listagem">
            <tr>
                <th style="text-align: left;">tipo de item</th>
                <th style="text-align: left;">id</th>
                <th style="text-align: left;">nome do item</th>
                <th style="text-align: left;">estado</th>
                <th style="text-align: left;">ação</th>
            </tr>';

        foreach ($items_by_type as $type_name => $items){

            // se NÃO houver items
            if (count($items) == 0) {
                echo "<tr>
                <td>$type_name</td>
                <td colspan='4'><strong>Não existem itens para este tipo de item</strong></td>
            </tr>";
                continue;
            }

            // se HÁ items
            $rowspan = count($items);
            $first = true;

            foreach ($items as $item) {
                echo "<tr>";

                if ($first) {
                    echo "<td rowspan='$rowspan' style='vertical-align: top; text-align: left;'>". str_replace('_', ' ', $type_name)."</td>";
                    $first = false;
                }
                $action  = "<a href='$edit_page?tipo=EditarItem&id={$item['item_id']}'>[editar]</a> ";
                if ($item['state'] === 'active') {
                    // desativar item ativo
                    $action .= "<a href='$edit_page?tipo=item_estado&estado=desativar&id={$item['item_id']}'>[desativar]</a> ";
                } else {
                    // ativar item inativo
                    $action .= "<a href='$edit_page?tipo=item_estado&estado=ativar&id={$item['item_id']}'>[ativar]</a> ";
                }
                $action .= "<a href='$edit_page?tipo=ApagarItem&id={$item['item_id']}'>[apagar]</a>";

                echo "<td>{$item['item_id']}</td>";
                echo "<td>{$item['item_name']}</td>";
                echo "<td>{$item['state']}</td>";
                echo "<td>$action</td>";
                echo "</tr>";
            }
        }

        echo "</table>";
    } else {
        echo "Nenhum item encontrado.";
    }

// --- Título e obrigatório ---
    echo '<h3 style="font-size: 16px; margin-top: -25px;">Gestão de itens - introdução</h3>';
    echo '<span style="color: red; font-weight: bold; font-size: 16px;">* Obrigatório</span>';

// --- Formulário ---
    $query2 = "SELECT id, name FROM item_type ORDER BY name ASC";
    $result2 = mysqli_query($ligacao, $query2);

    echo '<form action="" method="POST" style="margin-top: 10px;">';
    echo '<input type="hidden" name="estado1" value="inserir">';


// Campo Nome
    echo '<div style="margin-bottom: 5px;">
        <label><strong>Nome: <span style="color: red;">*</span></strong></label><br>
        <input type="text" name="nome" 
               style= margin-top: 3px;">
      </div>';

// Linha flex com Tipo, Estado e Submeter
    echo '<div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: -5px;">';

// Tipo
    echo '<div style="display: flex; align-items: center; flex-wrap: wrap;">
        <label style="margin-right: 0px;"><strong>Tipo<span style="color: red;">*</span></strong></label>';

    if (mysqli_num_rows($result2) > 0) {
        while ($tipo = mysqli_fetch_assoc($result2)) {
            $label = str_replace('_', ' ', $tipo['name']);
            echo "<label style='margin-right: 0px;'>
                <input type='radio' name='tipo' value='{$tipo['id']}' > $label
            </label>";
        }
    }
    echo '</div>';

// Estado
    echo '
<div>
    <label><strong>Estado <span style="color:red">*</span></strong></label>

    <label>
        <input type="radio" name="estado" value="active"
            '.($estadoItem = "active").'> active
    </label>

    <label>
        <input type="radio" name="estado" value="inactive"
            '.($estadoItem = "inactive").'> inactive
    </label>
</div>';


// Botão Submeter
    echo '<div style="margin-left: -5px;">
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

    echo '</div>'; // fim linha flex
    echo '</form>';
} else {
    echo '<h3>Erro</h3>';
    echo '<p style="color: red;"><strong>Não tem autorização para aceder a esta página.</strong></p>';
}

mysqli_close($ligacao);
?>