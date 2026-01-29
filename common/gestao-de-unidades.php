<?php
require_once "common.php";
global $edit_page;
global $current_page;

if (!current_user_can("manage_unit_types")) {
    echo "<h3>Erro</h3>";
    echo "<p>Não tem autorização para aceder a esta página</p>";
    exit;
}
echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';
$erro = "";
if (isset($_REQUEST['Submeter'])) {
    if (empty($_REQUEST['name_type'])) {
        $erro = "Uma unidade é obrigatoria para criar";
    }
    if(!ValidationWord($_REQUEST['name_type'])) {
        $erro = "Uma unidade tem de ser válida para criar";

    }
    if(!empty($erro)){
        echo "<h2>Foram encontrados erros no formulário:</h2>";
        echo "<ul>";
        echo $erro;
        echo "</ul>";
        echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

        exit();
    }else{
        $maxID = "SELECT COALESCE(MAX(id), 0) AS id FROM subitem_unit_type";
        $result_maxID = mysqli_query($ligacao, $maxID);
        if (mysqli_num_rows($result_maxID) > 0) {
            while($row = mysqli_fetch_assoc($result_maxID)) {
                $id = $row["id"] + 1;

            }

            $sql = $ligacao->prepare(
                "INSERT INTO subitem_unit_type (id,name) 
            VALUES (?,?)"
            );
            $sql->bind_param("ss", $id, $_REQUEST['name_type']);
            if ($sql->execute()) {
                echo "<br><h3>Gestão de itens - inserção</h3>";
                echo "<h3>Inseriu a unidade: ".$_REQUEST['name_type']."</h3>";
                echo "<p><strong>Inseriu os dados de um novo tipo de unidade com sucesso! Clique em continuar para avançar.</strong></p>";
                echo '<div style="margin-left: -5px; margin-top: -25px">';
                echo '<form action = ' . $current_page . '?estado= method="post">';
                echo'<input type="submit" name="Continuar" value="Continuar">';
                echo '</form>';


            }
        }


        exit;
    }
}
$query1="SELECT id,name FROM subitem_unit_type
ORDER BY id ASC";
$result1 = mysqli_query($ligacao,$query1);
if (mysqli_num_rows($result1) > 0) {
    echo "<div class='sticky-table'><table><thead>
    <tr>
        <th><strong>id</strong></th>
        <th><strong>unidade</strong></th>
        <th><strong>subitem</strong></th>
        <th><strong>ação</strong></th>
    </tr><thead><tbody>";
}
while ($row = mysqli_fetch_assoc($result1)) {
    $subitem_id= intval($row["id"]);
    $querySubitem = "SELECT
    sub.name AS subitem_name,
    it.name AS item_name
FROM subitem_unit_type sut
JOIN subitem sub ON sut.id = sub.unit_type_id
JOIN item it ON sub.item_id = it.id
WHERE sut.id = $subitem_id
";
    $resultSubitem = mysqli_query($ligacao,$querySubitem);
    $subitem_registro = "";
    if ($resultSubitem && mysqli_num_rows($resultSubitem) > 0) {

        while ($reg = mysqli_fetch_assoc($resultSubitem)) {
            $subitem_registro .= $reg["item_name"] . " (" . $reg["subitem_name"] . "), ";        }
        $subitem_registro= substr($subitem_registro, 0, -2);


    }else {
    }


    echo "<tr>
               <td>{$row["id"]}</td>
               <td>".(!empty($row["name"]) ? $row["name"] : "Não há tipos de unidades")."</td>
               <td>{$subitem_registro}</td>
                <td><a href='" . $edit_page . "?tipo=unidade"."&id=". $row['id'] . "' class='action-btn'>[editar]</a>
               <a href='" . $edit_page . "?tipo=ApagarUnidade"."&id=". $row['id'] . "' class='action-btn'>[apagar]</a></td>
              </tr>";
}   echo "</tbody></table></div>";
    echo '    <h3 style="font-size: 16px;">Gestão de Registo - Introdução</h3>
        <span style="color:red"><strong>*Obrigatório</strong></span>
        <form id="form" action="' . $current_page . '" method="post">
        <strong>Nome:</strong><span style="color:red">*</span>
        <input type="text" name="name_type"><br>
        <input type="submit" name="Submeter" value="Submeter">
        </form>
';
mysqli_close($ligacao);
?>