<?php
require_once("custom/php/common.php");

echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';
//garante que o utilizador está autenticado e tem permissões de administrador
if(!is_user_logged_in() || !current_user_can('values_import')){
    echo "<p>Não tem autorização para aceder a esta página.</p>";
    exit;
}

$estado = isset($_REQUEST["estado"]) ? trim($_REQUEST["estado"]) : "";
$id_child = isset($_REQUEST["crianca"]) ? trim($_REQUEST["crianca"]) : "";
$id_item = isset($_REQUEST["item"]) ? trim($_REQUEST["item"]) : "";
if ($estado === "") {
    echo "<div style='font-size: 18px; margin-top: 60px; margin-bottom: 15px;'><strong>Importação de Valores - escolher criança</strong></div>";

    $query = "SELECT id, name, birth_date, tutor_email, tutor_phone, tutor_name
              FROM child
              ORDER BY name ASC";
    $result = mysqli_query($ligacao, $query);

    if ($result && mysqli_num_rows($result) > 0) {

        echo "<div class='tabela-container''><table class='listagem'>
                <tr>
                    <th><strong>Nome</strong></th>
                    <th><strong>Data de Nascimento</strong></th>
                    <th><strong>Enc. de Educação</strong></th>
                    <th><strong>Telefone do Enc.</strong></th>
                    <th><strong>e-mail</strong></th>
                </tr>
                ";

        while ($row = mysqli_fetch_assoc($result)) {
            $id = (int)$row['id'];
            $link = "importacao-de-valores?estado=escolheritem&crianca=" . $id;

            echo "<tr>";
            echo "<td><a href='" . $link . "'>" . $row['name'] . "</a></td>";
            echo "<td>" . $row['birth_date'] . "</td>";
            echo "<td>" . $row['tutor_name'] . "</td>";
            echo "<td>" . $row['tutor_phone'] . "</td>";
            echo "<td>" . $row['tutor_email'] . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>Não existem crianças.</p>";
    }
}

//tópicos
if($estado=='escolheritem'){
    $query_links="SELECT id, name FROM item_type";
    $result_links = mysqli_query($ligacao, $query_links);
    if ($result_links && mysqli_num_rows($result_links) > 0) {
        while ($row_links = mysqli_fetch_assoc($result_links)) {
            echo '<h3 style = "font-size: 20px"><li>'.$row_links['name'].'</li></h3>';
            $id_itemType = (int)$row_links['id'];
            $queryitens ="SELECT id, name FROM item WHERE state='active' AND item_type_id='$id_itemType'";
            $resultitens = mysqli_query($ligacao, $queryitens);
            if ($resultitens && mysqli_num_rows($resultitens) > 0) {
                while ($rowitens = mysqli_fetch_assoc($resultitens)) {
                    $link = 'importacao-de-valores?estado=introducao&crianca='.$id_child.'&item='.$rowitens['id'];
                    echo "<li style='margin-left: 15px'><a href='" . $link . "'>[" . $rowitens['name'] . "]</a></li>";
                }
            } else {
                echo "<p><span style ='color: red;'>O item não tem subitems associados.</span></p>";
            }
        }
    }

    echo "
        <div style='margin-top:20px;'>
            <a href='javascript:history.back()'>Voltar atrás</a>
        </div>
    ";

}
//tabela de 3 linhas
if($estado=='introducao') {
    $id_item = isset($_REQUEST["item"]) ? trim($_REQUEST["item"]) : "";
    $queryFORM = "SELECT subitem.form_field_name, subitem.value_type,subitem.id FROM subitem WHERE item_id=" . mysqli_real_escape_string($ligacao, $id_item);
    $resultForm = mysqli_query($ligacao, $queryFORM);
    if ($resultForm && mysqli_num_rows($resultForm) > 0) {
        echo '<table><tr>';
        while ($rowForm = mysqli_fetch_assoc($resultForm)) {
            if ($rowForm['value_type'] == "enum") {
                $enumvalue = "SELECT COUNT(value) FROM subitem_allowed_value WHERE subitem_id=" . mysqli_real_escape_string($ligacao, $rowForm['id']);
                $resultEnum = mysqli_query($ligacao, $enumvalue);
                $rowEnum = mysqli_fetch_assoc($resultEnum);
                $i = 0;
                while ($i < $rowEnum['COUNT(value)']) {
                    echo '<td><strong>' . $rowForm['form_field_name'] . '</strong></td>';
                    $i++;
                }

            } else {
                echo '<td><strong>' . $rowForm['form_field_name'] . '</strong></td>';

            }
        }
        echo '</tr>';
        echo '<tr>';
        mysqli_data_seek($resultForm, 0);
        while ($rowForm = mysqli_fetch_assoc($resultForm)) {
            if ($rowForm['value_type'] == "enum") {
                $enumvalue = "SELECT COUNT(value) FROM subitem_allowed_value WHERE subitem_id=" . mysqli_real_escape_string($ligacao, $rowForm['id']);
                $resultEnum = mysqli_query($ligacao, $enumvalue);
                $rowEnum = mysqli_fetch_assoc($resultEnum);
                $i = 0;
                while ($i < $rowEnum['COUNT(value)']) {
                    echo '<td><strong>' . $rowForm['id'] . '</strong></td>';
                    $i++;
                }

            } else {
                echo '<td><strong>' . $rowForm['id'] . '</strong></td>';

            }
        }
        echo '</tr>';
        echo '<tr>';
        mysqli_data_seek($resultForm, 0);
        while ($rowForm = mysqli_fetch_assoc($resultForm)) {
            if ($rowForm['value_type'] == "enum") {
                $enumvalue = "SELECT value FROM subitem_allowed_value WHERE subitem_id=" . mysqli_real_escape_string($ligacao, $rowForm['id']);
                $resultEnum = mysqli_query($ligacao, $enumvalue);

                while ($rowEnum = mysqli_fetch_assoc($resultEnum)) {
                    echo '<td><strong>' . $rowEnum['value'] . '</strong></td>';
                }

            } else {
                echo '<td><strong> - </strong></td>';
            }
        }
        echo '</table>';
        echo '<div style = "font-size: 15px; margin-top: -30px;"> Deverá copiar estas linhas para um ficheiro excel e introduzir os valores a importar, sendo que, no caso dos subitens enum, deverá constar um 0 quando esse valor permitido não se aplique à instância em causa e um 1 quando esse valor se aplica.</div>';
        echo '<br><div style = "font-size: 15px; margin-top: -25px;"> O ficheiro deve estar em /Applications/XAMPP/xamppfiles/htdocs/WP/wordpress/NOME_DO_FICHEIRO, sendo o nome import_to_insert.xlsx.</div><br>';
        echo '<input style ="margin-top: -25px;" type=submit name="Submeter" value="Transferir Ficheiro">';
        echo "
        <div style='margin-top:20px;'>
            <a href='javascript:history.back()'>Voltar atrás</a>
        </div>
    ";
    }
}
mysqli_close($ligacao);
exit;

?>