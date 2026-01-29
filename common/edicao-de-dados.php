<?php
require_once "common.php";
echo '<link rel="stylesheet" href="' . get_site_url() . '/custom/css/ag.css">';
$tipo   = $_GET['tipo'] ?? '';
$id     = $_GET['id'] ?? '';


if ($tipo == "unidade") 
    {


    $erro = "";
    if (isset($_REQUEST['Submeter'])) {
        if (empty($_REQUEST['name_type'])) 
            {
            $erro = "Uma unidade é obrigatoria para mudar";
        }
        if(!empty($erro))
            {
            echo "<h2>Foram encontrados erros no formulário:</h2>";
            echo "<ul>";
            echo $erro;
            echo "</ul>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

            exit();
        }
        else
        {

            $sql = $ligacao->prepare(
                "UPDATE subitem_unit_type SET name = ? WHERE id = ?"
            );
            $sql->bind_param("si",$_REQUEST['name_type'],$id);
            if ($sql->execute()) 
                {
                echo "<h3>Atualizações realizadas com sucesso</h3>";
                echo "<a href='/sgbd/gestao-de-unidades/' class='action-btn'>Continuar<br> ";

                echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

            }
            exit;
        }
    }
    $sql = $ligacao->prepare("SELECT name FROM subitem_unit_type WHERE id = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $result = $sql->get_result();
    if($result->num_rows >0){
        if ($row = $result->fetch_assoc()) 
            {
            $name = $row['name'];
        }
        echo "<form method='post'>
                <table border='1'>
                    <tr>
                        <td style='width: 12%'>id</td>
                        <td>name</td></tr>
                    <tr>
                        <td>{$id}</td>
                        <td>
                            <input type='text' name='name_type' value = '".$name."'><br>
                        </td>
                    </tr>
                </table>
                <br>
                <input type='submit' name='Submeter' value='Submeter' style='margin-top: -25px;'>
              </form>";
        mysqli_close($ligacao);
    }else{
        echo 'Erro ao encontrar a unidade.';
    }}

if($tipo == "ApagarUnidade" ) {
    if (isset($_REQUEST['Submeter'])) 
        {

        // Start transaction
        $ligacao->begin_transaction();
        try {
            // 1. UPDATE
            $sqlUpdateUnidade = $ligacao->prepare(
                "UPDATE subitem SET unit_type_id = NULL WHERE unit_type_id = ?"
            );
            $sqlUpdateUnidade->bind_param("i", $id);
            if (!$sqlUpdateUnidade->execute()) 
                {
                throw new Exception("Erro ao atualizar subitem: " . $sqlUpdateUnidade->error);
            }
            // 2. DELETE
            $sql = $ligacao->prepare(
                "DELETE FROM subitem_unit_type WHERE id = ?"
            );
            $sql->bind_param("i", $id);
            if (!$sql->execute()) 
                {
                throw new Exception("Erro ao eliminar unidade: " . $sql->error);
            }
            // If BOTH succeeded → commit
            $ligacao->commit();
            echo "<h3>Eliminações realizadas com sucesso</h3>";
            echo "<a href='/sgbd/gestao-de-unidades/' class='action-btn'>Continuar</a>";
        } catch (Exception $e) {
            // ANY error → rollback everything
            $ligacao->rollback();
            echo "<h3 style='color:red;'>Erro na transação</h3>";
            echo "<p>" . $e->getMessage() . "</p>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
        }
        exit;
    }


    $sql = $ligacao->prepare("SELECT name FROM subitem_unit_type WHERE id = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $result = $sql->get_result();
    if ($result->num_rows > 0) 
        {
        if ($row = $result->fetch_assoc()) 
            {
            $name = $row['name'];
        }
        echo "<form method='post'>
<h3 style='font-size: 17px'>Estamos prestes a apagar os dados abaixo da base de dados. Confirma que pretende apagar os mesmos?</h3>
                <table style='margin-top: -25px' border='1'>
                    <tr>
                        <td style='width: 12%'>id</td>
                        <td>name</td></tr>
                        <tr>
                        <td>$id</td>
                        <td>$name</td></tr>
                        </table><br>
                <input type='submit' name='Submeter' value='Submeter' style='margin-top: -25px;'>
              </form>";

    }else{
        echo 'Erro ao encontrar a unidade.';
    }
    mysqli_close($ligacao);
}
if($tipo == "Registos" )
    {
    $nameErro = $emailErro = $Tutor_nameErro = $birth_dateErro = $telefoneErro = "";
    $name_child = $email = $Tutor_name = $telefone = $birth_date = "";
    $erros = [];
    function test_input($data) 
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
    if (isset($_REQUEST['Submeter'])) 
        {

        if (!isset($_POST["name_child"]) || !ValidationWord($_POST["name_child"])) 
            {
            $nameErro = "O nome da criança deve ser um nome válido.";
            $erros[] = $nameErro;
        } else {
            $name = test_input($_POST["name_child"]);
        }

        if (!empty($_POST["email"])&&!filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) 
            {
            $emailErro = "O email não está correto";
            $erros[] = $emailErro;

        } 
        else 
        {
            $email = test_input($_POST["email"]);
        }

        if (empty($_POST["birth_date"]))
             {
            $birth_dateErro = "A data de nascimento é obrigatória";
            $erros[] = $birth_dateErro;
        }
        else 
        {
            $birth_date = test_input($_POST["birth_date"]);

            // valida formato AAAA-MM-DD
            if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $birth_date)) 
                {
                $birth_dateErro = "Formato inválido (use AAAA-MM-DD)";
                $erros[] = $birth_dateErro;
            } else 
            {
                list($y, $m, $d) = explode("-", $birth_date);
                if (!checkdate((int)$m, (int)$d, (int)$y)) 
                    {
                    $birth_dateErro = "Data inválida";
                    $erros[] = $birth_dateErro;
                }
            }
        }
        if (empty($_POST["TutorEE"])||!ValidationWord($_POST["TutorEE"])) 
            {
            $Tutor_nameErro = "O nome do encarregado é obrigatório";
            $erros[] = $Tutor_nameErro;
        } else 
        {
            $Tutor_name = test_input($_POST["TutorEE"]);

        }

        if (empty($_POST["telefone"])) 
            {
            $telefoneErro = "O telefone é obrigatório";
            $erros[] = $telefoneErro;
        } 
        else 
            {
            $telefone = test_input($_POST["telefone"]);
            if (!preg_match("/^[0-9]{9}$/", $telefone)) 
                {
                $telefoneErro = "Número de telefone inválido (9 dígitos)";
                $erros[] = $telefoneErro;
            }
        }
        if (!empty($erros)) 
        {

            echo "<h2>Foram encontrados erros no formulário:</h2>";
            echo "<ul>";

            foreach ($erros as $e) 
                {
                echo "<li>$e</li>";
            }

            echo "</ul>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

            exit();
        }
        else
            {
            $name = $_POST['name_child'];
            $birth_date = $_POST['birth_date'];
            $tutor_name = $_POST['TutorEE'];
            $tutor_phone = $_POST['telefone'];
            $tutor_email = $_POST['email'];
            $sql = $ligacao->prepare("
        UPDATE child SET name = ?, birth_date = ?, tutor_name = ?, tutor_phone = ?, tutor_email = ?
        WHERE id = ?
    ");

            $sql->bind_param("sssssi", $name, $birth_date, $tutor_name, $tutor_phone, $tutor_email, $id);
            if ($sql->execute()) {
                echo "<h3>Atualizações realizadas com sucesso</h3>";
                echo "<a href='/sgbd/gestao-de-registos/' class='action-btn'>Continuar<br> ";

                echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
                exit;
            }
        }
    }

    $sql = $ligacao->prepare("SELECT * FROM child WHERE child.id =?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $result = $sql->get_result();
    if ($result->num_rows > 0) 
        {
        if ($row = $result->fetch_assoc()) 
            {
            $name = $row['name'];
            $birth_date = $row["birth_date"];
            $tutor_email = $row["tutor_email"];
            $tutor_phone = $row["tutor_phone"];
            $tutor_name = $row["tutor_name"];
        }
        echo "<form method='post' class=''>
                <table>
                    <tr>
                        <td style='width: 7%'><strong>id</strong></td>
                        <td><strong>name</strong></td>
                        <td><strong>birth_date</strong></td>
                        <td><strong>tutor_name</strong></td>
                        <td><strong>tutor_phone</strong></td>
                        <td><strong>tutor_email</strong></td></tr>
                        <tr>
                        <td><strong>{$id}</strong></td>
                        <td><input type='text' name='name_child' value = '".$name."'></td>
                        <td><input type='text' name='birth_date' value = '".$birth_date."'></td>
                        <td><input type='text' name='TutorEE' value = '".$tutor_name."'></td>
                        <td><input type='text' name='telefone' value = '".$tutor_phone."'></td>
                        <td><input type='text' name='email' value = '".$tutor_email."'></td></tr>
                        </table><br>
                <input type='submit' name='Submeter' value='Submeter' style='margin-top: -25px;'>
              </form>";
        echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

    }else{
        echo 'Erro ao encontrar a unidade.';
        mysqli_close($ligacao);
    }

}
if($tipo == "ApagarChild" )
    {
    function test_input($data) 
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
    if (isset($_REQUEST['Submeter'])) 
        {
        $ligacao->begin_transaction();
        try 
        {
            $sql_value = $ligacao->prepare("DELETE FROM value WHERE child_id = ?");
            $sql_value->bind_param("i", $id);
            if (!$sql_value->execute()) 
                {
                throw new Exception("Erro ao eliminar registo: " . $sql_value->error);
            }

            $sql = $ligacao->prepare("DELETE FROM child WHERE id = ?");
            $sql->bind_param("i", $id);
            if (!$sql->execute()) 
                {
                throw new Exception("Erro ao eliminar criança: " . $sql->error);
            }
            $ligacao->commit();
            echo "<h3>Atualizações realizadas com sucesso</h3>";
            echo "<a href='/sgbd/gestao-de-registos/' class='action-btn'>Continuar<br> ";

            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
        }
        catch (Exception $e) 
        {

            // ANY error → rollback everything
            $ligacao->rollback();

            echo "<h3 style='color:red;'>Erro na transação</h3>";
            echo "<p>" . $e->getMessage() . "</p>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
        }
        exit;

    }

    $sql = $ligacao->prepare("SELECT * FROM child WHERE child.id =?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $result = $sql->get_result();
    if ($result->num_rows > 0) {
        if ($row = $result->fetch_assoc()) 
            {
            $name = $row['name'];
            $birth_date = $row["birth_date"];
            $tutor_email = $row["tutor_email"];
            $tutor_phone = $row["tutor_phone"];
            $tutor_name = $row["tutor_name"];
        }
        echo "<h3 style='font-size: 17px'>Estamos prestes a apagar os dados abaixo da base de dados. Confirma que pretende apagar os mesmos?</h3>";
        echo "

                <table style='margin-top: -25px'>
                    <tr>
                        <td style='width: 7%'><strong>id</strong></td>
                        <td><strong>name</strong></td>
                        <td><strong>birth_date</strong></td>
                        <td><strong>tutor_name</strong></td>
                        <td><strong>tutor_phone</strong></td>
                        <td><strong>tutor_email</strong></td></tr>
                        <tr>
                        <td><strong>{$id}</strong></td>
                        <td>$name</td>
                        <td>$birth_date</td>
                        <td>$tutor_name</td>
                        <td>$tutor_phone</td>
                        <td>$tutor_email</td></tr>
                        </table><br>
                        <form method='post'>
                <input type='submit' name='Submeter' value='Submeter' style='margin-top: -25px;'>
              </form>";
        echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

    }
    else
        {
        echo 'Erro ao encontrar a criança.';
    }
}
if($tipo == "EditarValue") 
    {
    list($item_id,$child_id) = explode("_", $id);
    if (isset($_POST['Submeter'])) 
        {
        $errors = [];
        foreach ($_POST['enum'] ?? [] as $subitemId => $valueArray) 
            {
            foreach ($valueArray as $valueId => $value) 
                {
                $Values = $ligacao->prepare("SELECT value FROM subitem_allowed_value WHERE subitem_id = ? ");
                $Values->bind_param("i", $subitemId);
                $Values->execute();
                $resultValues = $Values->get_result();
                $valores = [];
                while ($rowvalores = $resultValues->fetch_assoc()) 
                    {
                    $valores[] = $rowvalores["value"];
                }
                if (!isset($value) || $value === "") 
                    {
                    $errors[] = "O valor do subitem $subitemId não pode estar vazio.";
                } else if (!in_array($value, $valores)) 
                {
                    $errors[] = "Apenas selecione no  subitem $subitemId as opções disponiveis";

                }
            }
        }
        foreach ($_POST['text'] ?? [] as $subitemId => $valueArray) 
            {

            foreach ($valueArray as $valueId => $value) 
                {
                $value_type = $ligacao->prepare("SELECT subitem.value_type FROM subitem WHERE subitem.id = ? LIMIT 1");
                $value_type->bind_param("i", $subitemId);
                $value = trim($value);
                $value_type->execute();
                $resultValueType = $value_type->get_result();
                $ResultValue = mysqli_fetch_assoc($resultValueType);
                if ($ResultValue["value_type"] == "int") 
                    {
                    if (!ctype_digit($value)) 
                        {
                        $errors[] = "O valor do subitem $subitemId tem de ser inteiro.";
                    }
                }
                if ($ResultValue["value_type"] == "double") 
                    {
                    $normalized = str_replace(',', '.', $value);

                    if (!filter_var($normalized, FILTER_VALIDATE_FLOAT) !== false) {
                        $errors[] = "O valor do subitem $subitemId tem de ser um número real.";

                    }
                }


                if ($ResultValue["value_type"] == "text")
                    {
                    if ($value === "") 
                        {
                        $errors[] = "O valor do subitem $subitemId não pode estar vazio.";
                    }


                    if (!ValidationWord($value)) 
                        {
                        $errors[] = "O valor do subitem $subitemId tem de ser válido.";
                    }
                }
            }
        }
        if (!empty($errors)) 
            {

            echo "<h2>Foram encontrados erros no formulário:</h2>";
            echo "<ul>";

            foreach ($errors as $e) 
                {
                echo "<li>$e</li>";
            }

            echo "</ul>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

        } 
        else 
            {
            $ligacao->begin_transaction();

            try 
            {

                // TEXT values
                foreach ($_POST['text'] ?? [] as $subitemId => $valueArray) {
                    foreach ($valueArray as $valueId => $value) 
                        {
                        $stmt = $ligacao->prepare(
                            "UPDATE value 
             SET value = ? 
             WHERE subitem_id = ? AND child_id = ?"
                        );

                        $stmt->bind_param("sii", $value, $subitemId, $child_id);

                        if (!$stmt->execute()) 
                            {
                            throw new Exception("Erro ao atualizar subitem $subitemId: " . $stmt->error);
                        }
                    }
                }

                // ENUM values
                foreach ($_POST['enum'] ?? [] as $subitemId => $valueArray) {
                    foreach ($valueArray as $valueId => $value) 
                        {

                        $stmt = $ligacao->prepare(
                            "UPDATE value 
                                        SET value = ? 
                                        WHERE subitem_id = ? AND child_id = ?"
                        );

                        $stmt->bind_param("sii", $value, $subitemId, $child_id);

                        if (!$stmt->execute()) 
                            {
                            throw new Exception("Erro ao atualizar subitem $subitemId: " . $stmt->error);
                        }
                    }
                }

                // Everything OK → COMMIT
                $ligacao->commit();

                echo "<h3>Atualizações realizadas com sucesso</h3>";
                echo "<a href='/sgbd/gestao-de-registos/' class='action-btn'>Continuar</a><br>";
            } 
            catch (Exception $e) 
            {

                $ligacao->rollback(); // Undo everything

                echo "<h3 style='color:red;'>Erro na transação</h3>";
                echo "<p>" . $e->getMessage() . "</p>";
                echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
            }


        }exit;
    }
    $queryTabela = $ligacao->prepare("SELECT item.id AS item_id, value.child_id, subitem.id AS subitem_id, value.value ,value.date,value.time, value.producer ,subitem.value_type,value.id as value_id
                                FROM item 
                                JOIN subitem ON item.id = subitem.item_id
                                JOIN value ON value.subitem_id = subitem.id
                                WHERE value.child_id = ? AND item.id = ?");
    $queryTabela->bind_param("ii", $child_id, $item_id);
    $queryTabela->execute();
    $result = $queryTabela->get_result();
    if ($result->num_rows > 0) 
        {
        echo "<form method='post' action=''>";
        echo "<table>";
        echo "<tr>
               <td><strong>id</strong></td>
               <td><strong>child_id</strong></td>
               <td><strong>subitem_id</strong></td>
               <td><strong>value</strong></td>
               <td><strong>date</strong></td>
               <td><strong>time</strong></td>
               <td><strong>producer</strong></td>
               </tr>";
        while($row = $result->fetch_assoc()) 
            {
            $Tempo = $row["time"];
            list($hora, $minuto, $segundo) = explode(':', $Tempo);
            $hora = $hora % 24;
            $Tempo = sprintf('%02d:%02d:%02d', $hora, $minuto, $segundo);
            echo "<tr>
                    <td><strong>{$row['value_id']}</strong></td>
                    <td><strong>{$row['child_id']}</strong></td>
                    <td><strong>{$row['subitem_id']}</strong></td>";
            if ($row['value_type'] == "enum") 
                {
                $queryEnum = $ligacao->prepare("SELECT subitem_allowed_value.value FROM subitem_allowed_value WHERE subitem_allowed_value.subitem_id = ?");
                $queryEnum->bind_param("i", $row['subitem_id']);
                $queryEnum->execute();
                $resultEnum = $queryEnum->get_result();

                if ($resultEnum->num_rows > 0) 
                    {
                    echo "<td>";

                    while($rowEnum = $resultEnum->fetch_assoc()) 
                        {
                        $value = $rowEnum['value'];
                        $checked = ($value == $row['value']) ? "checked" : "";

                        echo "<strong><label>
                    <input type='radio' name='enum[".$row['subitem_id']."][".$row['value_id']."]' value='$value' $checked>$value
                  </label></strong><br>";
                    }
                    echo "</td>";
                }

            }
            else 
                {
                echo "<td><input type='text' name='text[".$row['subitem_id']."][".$row['value_id']."]' value='".$row['value']."'></td>";
            }
            echo "<td>{$row['date']}</strong></td>
                <td>{$Tempo}</strong></td>
                <td>{$row['producer']}</strong></td>";

        }
        echo "</table>";
    }
    echo "<input type='submit' name='Submeter' value='Submeter' style='margin-top: -25px;'>";
    echo "</form>";
    echo voltar_atras();
    exit;

}
#Catarina
if ($tipo == "EditarItem") {

    if (isset($_POST['Submeter'])) {

        $id_item   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        // se o POST não trouxer origem, usa a que veio no GET
        $nome      = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $tipoItem  = isset($_POST['tipo']) ? (int) $_POST['tipo'] : 0;

        $erros = [];

        if (!$id_item) {
            $erros[] = "Id inválido.";
        }

        if ($nome === "") {
            $erros[] = "O campo Nome é obrigatório.";
        } else if (!ValidationWord($nome)) {
            $erros[] = "O campo Nome não é válido.";
        }

        if (!$tipoItem) {
            $erros[] = "O campo Tipo é obrigatório.";
        }

        if (!empty($erros)) {

            echo "<h3>Foram encontrados erros no formulário:</h3>";
            echo "<ul>";
            foreach ($erros as $e) {
                echo "<li>$e</li>";
            }
            echo "</ul>";


            echo "<div style='margin-top:20px;'>
                        <a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>
                      </div>";
            exit;
        }

        $sql = $ligacao->prepare(
            "UPDATE item SET name = ?, item_type_id = ? WHERE id = ?"
        );
        if (!$sql) {
            echo "<p style='color:red; font-weight:bold;'>Erro na preparação da query.</p>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        }

        $sql->bind_param("sii", $nome, $tipoItem, $id_item);

        if ($sql->execute()) {

            echo "<p><strong>Atualizações realizadas com sucesso.</strong></p>";

            if (!empty($origem)) {
                $origem_safe = $origem;
                echo "<a href='$origem_safe' class='action-btn'>Continuar</a><br>";
                echo "<a href='$origem_safe' class='action-btn'>Voltar atrás</a>";
            } else {
                echo "<a href='/sgbd/gestao-de-itens/' class='action-btn'>Continuar</a><br>";
                echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            }

            exit;
        } else {
            echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar o item: " . $sql->error . "</p>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        }
    }

    if ($id <= 0) {
        echo "<p style='color:red; font-weight:bold;'>Id inválido.</p>";
        exit;
    }

    $stmt_item = $ligacao->prepare("
        SELECT i.id, i.name, i.item_type_id, i.state
        FROM item i
        WHERE i.id = ?
    ");
    if (!$stmt_item) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao preparar a consulta do item.</p>";
        exit;
    }

    $stmt_item->bind_param("i", $id);
    $stmt_item->execute();
    $result_item = $stmt_item->get_result();
    $item = $result_item->fetch_assoc();
    $stmt_item->close();

    if (!$item) {
        echo "<p style='color:red; font-weight:bold;'>Item não encontrado.</p>";
        exit;
    }

    $stmt_tipos = $ligacao->prepare("SELECT id, name FROM item_type ORDER BY name ASC");
    if (!$stmt_tipos) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao carregar os tipos de item.</p>";
        exit;
    }
    $stmt_tipos->execute();
    $result_tipos = $stmt_tipos->get_result();

    $nome_safe   = $item['name'];
    $state_safe  = $item['state'];

    echo "<form method='post' action=''>";
    echo "<input type='hidden' name='id' value='{$item['id']}'>";
    echo "<table>
            <tr>
                <td style='width: 7%'><strong>id</strong></td>
                <td><strong>name</strong></td>
                <td><strong>name</strong></td>
                <td><strong>state</strong></td>
            </tr>";

    echo "<tr>";

    echo "<td><strong>{$item['id']}</strong></td>";

    echo "<td>
            <input type='text' name='nome' value='$nome_safe'>
          </td>";

    echo "<td>";
    echo "<select name='tipo'>";
    if ($result_tipos->num_rows > 0) {
        while ($tipo_row = $result_tipos->fetch_assoc()) {
            $selected    = ($tipo_row['id'] == $item['item_type_id']) ? "selected" : "";
            $label       = str_replace('_', ' ', $tipo_row['name']);
            $label_safe  = $label;
            echo "<option value='{$tipo_row['id']}' $selected>$label_safe</option>";
        }
    }
    echo "</select>";
    echo "</td>";

    echo "<td><strong>$state_safe</strong></td>";

    echo "</tr>";
    echo "</table>";

    echo "<br>";
    echo "<input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>";


    echo " <br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";

    echo "</form>";

    $stmt_tipos->close();
    exit;
}
# 'ativar' ou 'desativar'

if (isset($_GET['estado']) && $tipo == 'item_estado') {

    $estado = $_GET['estado'];

    // buscar dados do item
    $stmt_item = $ligacao->prepare("
        SELECT *, t.name AS tipo_nome
        FROM item i
        LEFT JOIN item_type t ON t.id = i.item_type_id
         WHERE i.id = ?
    ");
    if (!$stmt_item) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao preparar a consulta do item.</p>";
        exit;
    }

    $stmt_item->bind_param("i", $id);
    $stmt_item->execute();
    $result_item = $stmt_item->get_result();
    $item        = $result_item->fetch_assoc();
    $stmt_item->close();

    if (!$item) {
        echo "<p style='color:red; font-weight:bold;'>Item não encontrado.</p>";
        exit;
    }

    // se já clicou em SUBMETER, faz o update
    if (isset($_POST['Submeter'])) {

        if ($estado === 'desativar') {
            $novo_estado = 'inactive';
            $pergunta    = 'desativar';
        } elseif ($estado === 'ativar') {
            $novo_estado = 'active';
            $pergunta    = 'ativar';
        } else {
            echo "<p style='color:red; font-weight:bold;'>Ação inválida.</p>";
            exit;
        }

        $stmt_update = $ligacao->prepare("UPDATE item SET state = ? WHERE id = ?");
        if (!$stmt_update) {
            echo "<p style='color:red; font-weight:bold;'>Erro na preparação da atualização.</p>";
            exit;
        }

        $stmt_update->bind_param("si", $novo_estado, $id);
        if ($stmt_update->execute()) {

            echo "<p><strong>Atualização realizada com sucesso.</strong></p>";


            echo "<a href='/sgbd/gestao-de-itens/' class='action-btn'>Continuar</a><br>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";

        } else {
            echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar o estado do item: " . $stmt_update->error . "</p>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
        }

        $stmt_update->close();
        exit;
    }

    // se ainda não submeteu, mostra pergunta + tabela
    if ($estado === 'desativar') {
        $texto_pergunta = "Pretende desativar o item?";
    } elseif ($estado === 'ativar') {
        $texto_pergunta = "Pretende ativar o item?";
    } else {
        echo "<p style='color:red; font-weight:bold;'>Ação inválida.</p>";
        exit;
    }

    $name_safe   = $item['name'];
    $tipo_safe   = str_replace('_', ' ', $item['tipo_nome']);
    $state_safe  = $item['state'];

    echo "<p><strong>$texto_pergunta</strong></p>";

    echo "<form method='post' action=''>";

    echo "<table>
            <tr>
                <td style='width: 7%'><strong>id</strong></td>
                <td><strong>name</strong></td>
                <td><strong>name</strong></td>
                <td><strong>state</strong></td>
            </tr>";

    echo "<tr>";
    echo "<td><strong>{$item['id']}</strong></td>";
    echo "<td><strong>$name_safe</strong></td>";
    echo "<td><strong>$tipo_safe</strong></td>";
    echo "<td><strong>$state_safe</strong></td>";
    echo "</tr>";

    echo "</table>";

    echo "<br>";
    echo "<input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>";

    echo " <a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";

    echo "</form>";

    exit;
}
#apagar
if ($tipo == 'ApagarItem') {

    $stmt_item = $ligacao->prepare("
        SELECT i.id, i.name AS item_name, i.item_type_id, i.state, t.name AS tipo_nome
        FROM item i
        LEFT JOIN item_type t ON t.id = i.item_type_id
        WHERE i.id = ?
    ");
    if (!$stmt_item) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao preparar a consulta do item.</p>";
        exit;
    }

    $stmt_item->bind_param("i", $id);
    $stmt_item->execute();
    $result_item = $stmt_item->get_result();
    $item = $result_item->fetch_assoc();
    $stmt_item->close();

    if (!$item) {
        echo "<p style='color:red; font-weight:bold;'>Item não encontrado.</p>";
        exit;
    }

    // se já clicou em SUBMETER, faz o update
    if (isset($_POST['Submeter'])) {

        $querySubitemID = $ligacao->prepare("SELECT id FROM subitem WHERE item_id = ?");
        $querySubitemID->bind_param("i", $id);
        $querySubitemID->execute();
        $result_item = $querySubitemID->get_result();
        if($result_item->num_rows > 0) {
            while($rowitem = $result_item->fetch_assoc()) {
                $queryValue ="DELETE FROM value 
                        WHERE subitem_id = ".$rowitem['id'];
                $queryAllowedValues ="DELETE FROM subitem_allowed_value WHERE subitem_id = ".$rowitem['id'];
                mysqli_query($ligacao, $queryAllowedValues);
                mysqli_query($ligacao, $queryValue);
            }
        }
        $querySubitemID->close();
        $queryDelSubitem = $ligacao->prepare("DELETE FROM subitem WHERE item_id = ?");
        $queryDelSubitem->bind_param("i", $id);
        $queryDelItem = $ligacao->prepare("DELETE FROM item WHERE id = ?");
        $queryDelItem->bind_param("i", $id);


        if ($queryDelItem->execute()&&$queryDelSubitem->execute()) {

            echo "<p><strong>Eliminações realizadas com sucesso.</strong></p>";


            echo "<a href='/sgbd/gestao-de-itens/' class='action-btn'>Continuar</a><br>";
        } else {
            echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar</p>";
            echo "<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
        }
        exit;
    }

    $name_safe   = $item['item_name'];
    $tipo_safe   = str_replace('_', ' ', $item['tipo_nome']);
    $state_safe  = $item['state'];

    echo "<p><strong>Estamos prestes a apagar os dados abaixo da base de dados. Confirma que pretende apagar os mesmos?</strong></p>";

    echo "<form method='post' action=''>";

    echo "<table>
            <tr>
                <td style='width: 7%'><strong>id</strong></td>
                <td><strong>name</strong></td>
                <td><strong>name</strong></td>
                <td><strong>state</strong></td>
            </tr>";

    echo "<tr>";
    echo "<td><strong>{$item['id']}</strong></td>";
    echo "<td><strong>$name_safe</strong></td>";
    echo "<td><strong>$tipo_safe</strong></td>";
    echo "<td><strong>$state_safe</strong></td>";
    echo "</tr>";

    echo "</table>";

    echo "<br>";
    echo "<input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>";

    echo "<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";

    echo "</form>";

    exit;
}
#Catarina - editar dos subitens
if ($tipo == "EditarSubitem") {

    if (isset($_POST['Submeter'])) {

        $item_id = $_POST['item_id'];
        $nome = trim($_POST['nome'] ?? '');
        $unit_type_id = isset($_POST['unit_type_id']) ? (int) $_POST['unit_type_id'] : null;
        $ordem = (int) ($_POST['ordem'] ?? 0);
        $mandatory = isset($_POST['mandatory']) ? (int) $_POST['mandatory'] : null;

        $erros = [];

        if ($nome === "" || !ValidationWord($nome)) {
            $erros[] = "Nome do subitem inválido.";
        }
        if ($unit_type_id <= 0) {
            $erros[] = "Tipo de unidade inválido.";
        }
        if ($ordem <= 0) {
            $erros[] = "Ordem inválida.";
        }
        if ($mandatory === null) {
            $erros[] = "Obrigatório deve ser indicado.";
        }

        if (!empty($erros)) {
            echo "<h3>Foram encontrados erros:</h3><ul>";
            foreach ($erros as $e) {
                echo "<li>$e</li>";
            }
            echo "</ul>";
            voltar_atras();
            exit;
        }

        $sql = $ligacao->prepare(
            "UPDATE subitem SET name = ?, item_id = ?, unit_type_id = ?, form_field_order = ?, mandatory = ? WHERE id = ?"
        );
        if (!$sql) {
            echo "<p style='color:red; font-weight:bold;'>Erro na preparação da query.</p>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        }

        $sql->bind_param("siiisi", $nome, $item_id, $unit_type_id, $ordem, $mandatory, $id);

        if ($sql->execute()) {
            echo "<strong>Atualizações realizadas com sucesso</strong><br>";
            echo "<a href='/sgbd/gestao-de-subitens/' class='action-btn'>Continuar</a>";
            echo "<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        } else {
            echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar o subitem: " . $sql->error . "</p>";
            echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
            exit;
        }
    }

    if ($id <= 0) {
        echo "<p style='color:red; font-weight:bold;'>Id inválido.</p>";
        exit;
    }

    $stmt_item = $ligacao->prepare("
        SELECT s.id, s.name, s.item_id, s.value_type, s.form_field_name, s.form_field_type,s.unit_type_id, s.form_field_order, s.mandatory, s.state
        FROM subitem s 
        JOIN item i ON i.id = s.item_id
        WHERE s.id = ?
    ");
    if (!$stmt_item) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao preparar a consulta do item.</p>";
        exit;
    }

    $stmt_item->bind_param("i", $id);
    $stmt_item->execute();
    $result_item = $stmt_item->get_result();
    $subitem = $result_item->fetch_assoc();

    if (!$subitem) {
        echo "<p style='color:red; font-weight:bold;'>Subitem não encontrado.</p>";
        exit;
    }

    $nome_safe   = $subitem['name'];
    $state_safe  = $subitem['state'];

    echo "<form method='post'>
<table>
    <tr>
        <th>id</th>
        <th>name</th>
        <th>item_id</th>
        <th>value_type</th>
        <th>form_field_name</th>
        <th>form_field_type</th>
        <th>unit_type_id</th>
        <th>form_field_order</th>
        <th>mandatory</th>
        <th>state</th>
    </tr>
    <tr>
        <td>{$subitem['id']}</td>

        <td>
            <input type='text' name='nome' value='{$subitem['name']}' style='width:100%'>
        </td>
        <td>
        <select name='item_id' style='width:100%'>";
    $q_items = mysqli_query($ligacao, "SELECT id, name FROM item ORDER BY name");
    while ($i = mysqli_fetch_assoc($q_items)) {
        $selected = ($i['id'] == $subitem['item_id']) ? 'selected' : '';
        echo "<option value='{$i['id']}' $selected>{$i['id']}</option>";
    }
    echo "</select>
        </td>

        <td>{$subitem['value_type']}</td>

        <td>{$subitem['form_field_name']}</td>
        
        <td>{$subitem['form_field_type']}</td>
        <td>
            <select name='unit_type_id' style='width:100%'>
                <option value=''>—</option>";

    $q_units = mysqli_query($ligacao, "SELECT id, name FROM subitem_unit_type ORDER BY name");
    while ($u = mysqli_fetch_assoc($q_units)) {
        $selected = ($u['id'] == $subitem['unit_type_id']) ? 'selected' : '';
        echo "<option value='{$u['id']}' $selected>{$u['id']}</option>";
    }

    echo "      </select>
        </td>
        <td>
            <input type='text' name='ordem' value='{$subitem['form_field_order']}' style='width:100%'>
        </td>
        <td>
            <select name='mandatory' style='width:100%'>
                <option value='1' ".($subitem['mandatory']==1?'selected':'').">sim</option>
                <option value='0' ".($subitem['mandatory']==0?'selected':'').">não</option>
            </select>
        </td>

        <td>{$subitem['state']}</td>
    </tr>
</table>

<br>
<input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>
<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>
</form>";

    exit;
}
# 'ativar' ou 'desativar' dos subitens

if ($tipo === 'EstadoSubitem' && isset($_GET['estado'], $_GET['id'])) {

    $estado = $_GET['estado'];
    $id     = (int) $_GET['id'];

    if ($id <= 0) {
        echo "<p style='color:red; font-weight:bold;'>Id inválido.</p>";
        exit;
    }

    if ($estado !== 'ativar' && $estado !== 'desativar') {
        echo "<p style='color:red; font-weight:bold;'>Estado inválido.</p>";
        exit;
    }

    // Buscar o subitem
    $stmt = $ligacao->prepare("
        SELECT *
        FROM subitem
        WHERE id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $subitem = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$subitem) {
        echo "<p style='color:red; font-weight:bold;'>Subitem não encontrado.</p>";
        exit;
    }

    // Se ainda não confirmou
    if (!isset($_POST['Submeter'])) {

        $texto = ($estado === 'ativar')
            ? "Pretende ativar o item?"
            : "Pretende desativar o item?";

        echo "<p><strong>$texto</strong></p>";

        echo "<form method='post'>
                <table>
                    <tr>
                        <th>id</th>
                        <th>name</th>
                        <th>item_id</th>
                        <th>value_type</th>
                        <th>form_field_name</th>
                        <th>form_field_type</th>
                        <th>unit_type_id</th>
                        <th>form_field_order</th>
                        <th>mandatory</th>
                        <th>state</th>
                        
                    </tr>
                    <tr>
                        <td><strong>{$subitem['id']}</strong></td>
                        <td><strong>{$subitem['name']}</strong></td>
                        <td><strong>{$subitem['item_id']}</strong></td>
                        <td><strong>{$subitem['value_type']}</strong></td>
                        <td><strong>{$subitem['form_field_name']}</strong></td>
                        <td><strong>{$subitem['form_field_type']}</strong></td>
                        <td><strong>{$subitem['unit_type_id']}</strong></td>
                        <td><strong>{$subitem['form_field_order']}</strong></td>
                        <td><strong>{$subitem['mandatory']}</strong></td>
                        <td><strong>{$subitem['state']}</strong></td>
                    </tr>
                </table>

                <br>
                <input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>
                <br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>
              </form>";
        exit;
    }

    // Confirmado → atualizar estado
    $novo_estado = ($estado === 'ativar') ? 'active' : 'inactive';

    $stmt_update = $ligacao->prepare(
        "UPDATE subitem SET state = ? WHERE id = ?"
    );
    $stmt_update->bind_param("si", $novo_estado, $id);

    if ($stmt_update->execute()) {
        echo "<p><strong>Atualização realizada com sucesso.</strong></p>";
        echo "<a href='/sgbd/gestao-de-subitens/' class='action-btn'>Continuar</a>";
    } else {
        echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar o estado.</p>";
        echo "<a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
    }

    $stmt_update->close();
    exit;
}
#APAGAR dos subitens
if ($tipo == 'ApagarSubitem' && isset($_GET['id'])) {

    $id = (int) $_GET['id'];
    if ($id <= 0) {
        echo "<p style=='color:red; font-weight:bold;'>Id inválido.</p>";
        exit;
    }

    // Buscar subitem
    $stmt_subitem = $ligacao->prepare("
        SELECT * FROM subitem WHERE id = ? ");
    if (!$stmt_subitem) {
        echo "<p style='color:red; font-weight:bold;'>Erro ao preparar a consulta do item.</p>";
        exit;
    }
    $stmt_subitem->bind_param("i", $id);
    $stmt_subitem->execute();
    $result_subitem = $stmt_subitem->get_result();
    $subitem = $result_subitem->fetch_assoc();
    $stmt_subitem->close();

    if (!$subitem) {
        echo "<p style='color:red; font-weight:bold;'>Subitem não encontrado.</p>";
        exit;
    }

    // se já clicou em SUBMETER, faz o update
    if (isset($_POST['Submeter'])) {

        $querySubitemID = $ligacao->prepare("SELECT id FROM subitem WHERE id = ?");
        $querySubitemID->bind_param("i", $id);
        $querySubitemID->execute();
        $result_item = $querySubitemID->get_result();
        if($result_item->num_rows > 0) {
            while($rowitem = $result_item->fetch_assoc()) {
                $queryValue ="DELETE FROM value WHERE subitem_id = ".$rowitem['id'];
                $queryAllowedValues ="DELETE FROM subitem_allowed_value WHERE subitem_id = ".$rowitem['id'];
                mysqli_query($ligacao, $queryAllowedValues);
                mysqli_query($ligacao, $queryValue);
            }
        }
        $querySubitemID->close();
        $queryDelSubitem = $ligacao->prepare("DELETE FROM subitem WHERE id = ?");
        $queryDelSubitem->bind_param("i", $id);

        if ($queryDelSubitem->execute()) {

            echo "<p><strong>Eliminações realizadas com sucesso.</strong></p>";


            echo "<a href='/sgbd/gestao-de-subitens/' class='action-btn'>Continuar</a><br>";
        } else {
            echo "<p style='color:red; font-weight:bold;'>Erro ao atualizar</p>";
            echo "<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";
        }
        exit;
    }

    $name_safe   = $subitem['name'];
    $item_id_safe = $subitem['item_id'];
    $value_type_safe = $subitem['value_type'];
    $form_field_name_safe = $subitem['form_field_name'];
    $form_field_type_safe  = $subitem['form_field_type'];
    $unit_type_id_safe  = $subitem['unit_type_id'];
    $form_field_order_safe = $subitem['form_field_order'];
    $mandatory_safe = $subitem['mandatory'];
    $state_safe  = $subitem['state'];

    echo "<p><strong>Estamos prestes a apagar os dados abaixo da base de dados. Confirma que pretende apagar os mesmos?</strong></p>";

    echo "<form method='post' action=''>";

    echo "<table>
            <tr>
                <td style='width: 7%'><strong>name</strong></td>
                <td><strong>item_id</strong></td>
                <td><strong>value_type</strong></td>
                <td><strong>form_field_name</strong></td>
                <td><strong>form_field_type</strong></td>
                <td><strong>unit_type_id</strong></td>
                <td><strong>form_field_order</strong></td>
                <td><strong>mandatory</strong></td>
                <td><strong>state</strong></td>
            </tr>";

    echo "<tr>";
    echo "<td><strong>$name_safe</strong></td>";
    echo "<td><strong>$item_id_safe</strong></td>";
    echo "<td><strong>$value_type_safe</strong></td>";
    echo "<td><strong>$form_field_name_safe</strong></td>";
    echo "<td><strong>$form_field_type_safe</strong></td>";
    echo "<td><strong>$unit_type_id_safe</strong></td>";
    echo "<td><strong>$form_field_order_safe</strong></td>";
    echo "<td><strong>$mandatory_safe</strong></td>";
    echo "<td><strong>$state_safe</strong></td>";
    echo "</tr>";

    echo "</table>";

    echo "<br>";
    echo "<input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>";

    echo "<br><a href='javascript:history.back()' class='action-btn'>Voltar atrás</a>";

    echo "</form>";

    exit;
}
#LEANDRO
echo "<div class='menu-historico-apagados'>";
echo "<h3>Históricos de elementos apagados:</h3>";
echo "<ul>
        <li><a href='?estado=historico_apagados&tipo=registos'>[Registos]</a></li>
        <li><a href='?estado=historico_apagados&tipo=itens'>[Itens]</a></li>
        <li><a href='?estado=historico_apagados&tipo=subitens'>[Subitens]</a></li>
        <li><a href='?estado=historico_apagados&tipo=valores'>[Valores Permitidos]</a></li>
      </ul>";
echo "</div>";

if(isset($_GET['estado'])) {
    $estado = $_GET['estado'];
    $tipo = $_GET['tipo'] ?? '';

       //query para obter a lista de subitens
    $stmt_subitens = $ligacao->prepare("SELECT id, name 
                                    FROM subitem 
                                    ORDER BY id");
    $stmt_subitens->execute();
    $result_subitens = $stmt_subitens->get_result();
    $subitens_list = [];
    //loop para preencher a lista de subitens
    while($row_sub = $result_subitens->fetch_assoc())
        {
        $subitens_list[] = $row_sub;
    }

    switch($estado) {
        case 'historico_apagados':
            if($tipo !== 'valores') break;

            echo "<h3>Histórico de valores permitidos apagados</h3>";

            $query = "SELECT * FROM subitem_allowed_value_h WHERE operacao='eliminação' ORDER BY selotemporal ASC";
            $result = $ligacao->query($query);
            if(!$result) { echo "Erro na query: ".$ligacao->error; break; }
            echo '<div class="formulario-valores">';
            echo "<table border='1'>";
            echo "<tr>
                    <th>ID Original</th>
                    <th>Subitem ID</th>
                    <th>Value</th>
                    <th>State</th>
                    <th>Ação</th>
                  </tr>";

            while($linha = $result->fetch_assoc()) {
                $reverter_link = "<a href='?estado=reverter&tipo=valores&id={$linha['id_original']}'>[Reverter]</a>";
                echo "<tr>
                        <td>{$linha['id_original']}</td>
                        <td>{$linha['subitem_id']}</td>
                        <td>{$linha['value']}</td>
                        <td>{$linha['state']}</td>
                        <td>$reverter_link</td>
                      </tr>";
            }
            echo "</table>";
        break;
        case 'reverter':
            if(!isset($_GET['id']) || $tipo !== 'valores') {
                echo "<p>Elemento inválido para reversão.</p>";
                break;
            }

            $id_original = intval($_GET['id']);

            // Obter histórico mais recente do elemento apagado
            $stmt = $ligacao->prepare("SELECT * FROM subitem_allowed_value_h WHERE id_original=? AND operacao='eliminação' ORDER BY selotemporal DESC LIMIT 1");
            $stmt->bind_param("i", $id_original);
            $stmt->execute();
            $result = $stmt->get_result();
            if(!$result || $result->num_rows === 0) {
                echo "<p>Não foi possível encontrar o histórico do valor permitido.</p>";
                break;
            }

            $linha = $result->fetch_assoc();

            // Verificação simples de dependências (ex: subitem ainda existe)
            $stmt_check = $ligacao->prepare("SELECT COUNT(*) as total FROM subitem WHERE id=?");
            $stmt_check->bind_param("i", $linha['subitem_id']);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result()->fetch_assoc();
            $dependencia_apagada = ($res_check['total'] == 0);

            if($dependencia_apagada) {
                echo "<p>Não é possível reverter. Antes reverter o subitem referenciado.</p>";
                echo "<a href='?estado=historico_apagados_elemento&tipo=valores&id={$id_original}' target='_blank'>Ver elemento referenciado</a><br><br>";
                echo "Se já reverteu o elemento referenciado, pode voltar a tentar reverter o elemento que queria reverter:<br>";
                echo "<form method='get' action=''>
                        <input type='hidden' name='estado' value='reverter'>
                        <input type='hidden' name='tipo' value='valores'>
                        <input type='hidden' name='id' value='{$id_original}'>
                        <input type='submit' value='Voltar a tentar reverter'>
                      </form>";
                break;
            }

            // Recriar elemento na tabela original
            $campos = [];
            $valores = [];
            foreach($linha as $key => $value) {
                if(!in_array($key, ['id', 'operacao', 'selotemporal', 'id_original'])) {
                    $campos[] = $key;
                    $valores[] = $value;
                }
            }

            $campos_str = implode(",", $campos);
            $placeholders = implode(",", array_fill(0, count($valores), "?"));
            $tipos = str_repeat("s", count($valores)); // todos strings, ajustar se necessário

            $stmt_insert = $ligacao->prepare("INSERT INTO subitem_allowed_value ({$campos_str}) VALUES ({$placeholders})");
            $stmt_insert->bind_param($tipos, ...$valores);
            $stmt_insert->execute();

            echo "<p>Valor permitido revertido com sucesso!</p>";
            echo "<button onclick='window.close()'>Fechar</button>";
        break;

        // ---------------------------
        // Histórico de elemento específico (link de dependência)
        // ---------------------------
        case 'historico_apagados_elemento':
            if(!isset($_GET['id']) || $tipo !== 'valores') {
                echo "<p>ID inválido.</p>";
                break;
            }

            $id_original = intval($_GET['id']);
            echo "<h3>Histórico do valor permitido ID: {$id_original}</h3>";

            $stmt = $ligacao->prepare("SELECT * FROM subitem_allowed_value_h WHERE id_original=? ORDER BY selotemporal ASC");
            $stmt->bind_param("i", $id_original);
            $stmt->execute();
            $result = $stmt->get_result();

            echo "<table border='1'>";
            echo "<tr>
                    <th>ID Original</th>
                    <th>Operação</th>
                    <th>Timestamp</th>
                    <th>Subitem ID</th>
                    <th>Value</th>
                    <th>State</th>
                    <th>Ação</th>
                  </tr>";

            while($linha = $result->fetch_assoc()) {
                $reverter_link = "<a href='?estado=reverter&tipo=valores&id={$linha['id_original']}'>[Reverter]</a>";
                $timestamp = date('d/m/Y H:i:s', strtotime($linha['selotemporal']));
                echo "<tr>
                        <td>{$linha['id_original']}</td>
                        <td>{$linha['operacao']}</td>
                        <td>{$timestamp}</td>
                        <td>{$linha['subitem_id']}</td>
                        <td>{$linha['value']}</td>
                        <td>{$linha['state']}</td>
                        <td>{$reverter_link}</td>
                      </tr>";
            }
            echo "</table>";
        break;

        case 'editar': // editar um valor permitido
        // obter os dados do valor permitido
        $stmt_registo = $ligacao->prepare("SELECT subitem_id, value, state
                                        FROM subitem_allowed_value 
                                        WHERE id = ?");
        $stmt_registo->bind_param("i", $id);
        $stmt_registo->execute();
        $result_registo = $stmt_registo->get_result();

        if ($result_registo->num_rows === 0) {
            echo 'Erro ao encontrar o valor permitido.';
            exit;
        }

        $row = $result_registo->fetch_assoc();

        // bloquear edição se o subitem não tiver valores permitidos
        $stmt_check_id = $ligacao->prepare("SELECT COUNT(*) as total 
                                            FROM subitem_allowed_value 
                                            WHERE subitem_id = ?");
        $stmt_check_id->bind_param("i", $row['subitem_id']);
        $stmt_check_id->execute();
        $res_check_id = $stmt_check_id->get_result()->fetch_assoc();
        if ($res_check_id['total'] == 0) {
            echo "Não é possível editar este valor: subitem sem valores permitidos.";
            exit();
        }

        $erro = [];

        // processar o formulário de edição
        if (isset($_REQUEST['Submeter'])) {
            $subitem_id_post = trim($_POST['subitem_id']);
            $valor_post = trim($_POST['value']);

            $subitem_id_atual = $row['subitem_id'];
            $value_atual = $row['value'];

            $subitem_id_novo = $subitem_id_post;
            $value_novo = $valor_post;

            $hist_subitem_id = null;
            $hist_value = null;
            $hist_state = $row['state'];

            // validação básica
            if (empty($valor_post) || !is_numeric($subitem_id_post) || $subitem_id_post <= 0) {
                $erro[] = "Dados inválidos.";
            }

            // validar o valor usando a função ValidationWord
            $validacao_resultado = ValidationWord($valor_post);
            if ($validacao_resultado !== true) {
                $erro[] = $validacao_resultado;
            }

            if (!empty($erro)) {
                echo "<h3>Foram encontrados erros no formulário:</h3>";
                echo "<ul>";
                foreach ($erro as $error) {
                    echo "<li>{$error}</li>";
                }
                echo "</ul>";
                voltar_atras();
                exit();
            }

            $hist_subitem_id_insert = ($subitem_id_atual != $subitem_id_novo) ? $subitem_id_atual : null;
            $hist_value_insert = ($value_atual != $value_novo) ? $value_atual : null;

            // só insere se houver pelo menos uma alteração
            if ($hist_subitem_id_insert !== null || $hist_value_insert !== null) 
                {
                $stmt_hist = $ligacao->prepare(
                    "INSERT INTO subitem_allowed_value_h 
                    (subitem_id, value, state, operacao, selotemporal, id_original)
                    VALUES (?, ?, ?, 'edicao', NOW(), ?)"
                );
                $stmt_hist->bind_param(
                    "issi",
                    $hist_subitem_id_insert,
                    $hist_value_insert,
                    $row['state'], // sempre estático
                    $id
                );
                $stmt_hist->execute();
            }

            // sanitizar valor
            $valor_post_sanitizado = htmlspecialchars($valor_post);

            // atualizar o valor permitido
            $stmt_update = $ligacao->prepare("UPDATE subitem_allowed_value SET subitem_id = ?, value = ? WHERE id = ?");
            $stmt_update->bind_param("isi", $subitem_id_post, $valor_post_sanitizado, $id);
            if ($stmt_update->execute()) {
                echo "<strong>Atualizações realizadas com sucesso</strong><br>";
                echo "<a href='/sgbd/gestao-de-valores-permitidos/' class='action-btn'>Continuar</a>";
            }
            exit();
        }

        // preencher o formulário com os dados atuais ou com dados submetidos em caso de erro
        $subitem_id_form = isset($subitem_id_post) && !empty($erro) ? $subitem_id_post : $row['subitem_id'];
        $valor_form = isset($valor_post) && !empty($erro) ? $valor_post : $row['value'];
        $estado_form = $row['state'];

        echo '<div class="formulario-valores">';
        echo "<form method='post' action=''>
                <table border='1'>
                    <tr>
                        <td><strong>id</strong></td>
                        <td><strong>subitem_id</strong></td>
                        <td><strong>value</strong></td>
                        <td><strong>state</strong></td>
                    </tr>
                    <tr>
                        <td><strong>{$id}</strong></td>
                        <td>";
                            echo "<select name='subitem_id' required>";
                            foreach ($subitens_list as $subitem) {
                                // mostrar apenas subitems com valores permitidos
                                $stmt_check = $ligacao->prepare("SELECT COUNT(*) as total FROM subitem_allowed_value WHERE subitem_id = ?");
                                $stmt_check->bind_param("i", $subitem['id']);
                                $stmt_check->execute();
                                $res_check = $stmt_check->get_result()->fetch_assoc();
                                if ($res_check['total'] > 0) {
                                    $selected = ($subitem['id'] == $subitem_id_form) ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($subitem['id']) . "' $selected>" . htmlspecialchars($subitem['id']) . "</option>";
                                }
                            }
                            echo "</select></td>";
                            echo "<td><input type='text' name='value' value='" . htmlspecialchars($valor_form) . "'></td>";
                            echo "<td><strong>" . htmlspecialchars($estado_form) . "</strong></td>";
        echo "</tr>
            </table>
            <input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>
        </form>";
        voltar_atras();
        break;
        case 'ativar':
        case 'desativar':
            $nome_acao = ($estado == 'ativar' ? 'ativar' : 'desativar'); //definir o nome da ação com base no estado
            $novo_estado = ($estado == 'ativar' ? 'active' : 'inactive'); //definir o novo estado
            //query para obter os dados do valor permitido
            $stmt_registo = $ligacao->prepare("SELECT subitem_id, value, state 
                                            FROM subitem_allowed_value 
                                            WHERE id = ?");
            $stmt_registo->bind_param("i", $id);
            $stmt_registo->execute();
            $result = $stmt_registo->get_result();
            if($result->num_rows === 0)
                {
                echo 'Erro ao encontrar o valor permitido.';
                exit;
            }
            $row = $result->fetch_assoc();
            //processar o formulário de confirmação
            if(!isset($_POST['Submeter']))
                {
                echo '<div class= "formulario-valores">';
                echo "<strong>Pretende $nome_acao o item?</strong>";
                echo "<form method='post' action=''>
                        <table border ='1'>
                            <tr>
                                <td><strong>id</strong></td>
                                <td><strong>subitem_id</strong></td>
                                <td><strong>value</strong></td>
                                <td><strong>state</strong></td></tr>
                            <tr>
                                <td><strong>$id</strong></td>
                                <td><strong>$row[subitem_id]</strong></td>
                                <td><strong>$row[value]</strong></td>
                                <td><strong>$row[state]</strong></td>
                            </tr>
                        </table>
                        <input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>
                      </form>";
                voltar_atras();
                exit;
            }
           $stmt_hist = $ligacao->prepare(
                            "INSERT INTO subitem_allowed_value_h 
                                    (subitem_id, value, state, operacao, selotemporal, id_original)
                                    VALUES (?, ?, ?, ?, NOW(), ?)"
            );

            // Para ativação/desativação, todos os valores exceto operacao e id_original ficam NULL
            $hist_subitem_id = null;
            $hist_value = null;
            $hist_state = null;
            $operacao_hist = ($estado == 'ativar' ? 'ativacao' : 'desativacao');

            $stmt_hist->bind_param(
                "ssssi",
                $hist_subitem_id, 
                $hist_value, 
                $hist_state, 
                $operacao_hist, 
                $id
            );

            $stmt_hist->execute();
            //query para atualizar o estado do valor permitido
            $stmt_update = $ligacao->prepare("UPDATE subitem_allowed_value 
                                            SET state = ? 
                                            WHERE id = ?");
            $stmt_update->bind_param("si", $novo_estado, $id);
            if ($stmt_update->execute()) {
                echo "<strong>Atualizações realizadas com sucesso</strong><br>";
                echo "<a href='/sgbd/gestao-de-valores-permitidos/' class='action-btn'>Continuar<br> ";
            }
            break;
        case 'apagar':
            try 
            {
                $ligacao->begin_transaction();

                // query para obter os dados do valor permitido
                $stmt_registo = $ligacao->prepare("SELECT subitem_id, value, state 
                                                        FROM subitem_allowed_value 
                                                        WHERE id = ?");
                $stmt_registo->bind_param("i", $id);
                $stmt_registo->execute();
                $result = $stmt_registo->get_result();
                if($result->num_rows === 0) 
                    {
                    echo 'Erro ao encontrar o valor permitido.';
                    exit;
                }
                $row = $result->fetch_assoc();

                // processar o formulário de confirmação
                if(!isset($_POST['Submeter'])) 
                    {
                    echo '<div class= "formulario-valores">';
                    echo "<strong>Estamos prestes a apagar os dados abaixo da base de dados. Confirma que pretende apagar os mesmos?</strong>";
                    echo "<form method='post' action=''>
                            <table border ='1'>
                                <tr>
                                    <td><strong>id</strong></td>
                                    <td><strong>subitem_id</strong></td>
                                    <td><strong>value</strong></td>
                                    <td><strong>state</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>$id</strong></td>
                                    <td><strong>{$row['subitem_id']}</strong></td>
                                    <td><strong>{$row['value']}</strong></td>
                                    <td><strong>{$row['state']}</strong></td>
                                </tr>
                            </table>
                            <input type='submit' name='Submeter' value='SUBMETER' class='action-btn'>
                        </form>";
                    voltar_atras();
                    exit;
                }

                // inserir histórico de eliminação
                $stmt_hist = $ligacao->prepare("
                    INSERT INTO subitem_allowed_value_h (subitem_id, value, state, operacao, selotemporal, id_original)
                    VALUES (?, ?, ?, 'eliminação', NOW(), ?)
                ");
                $hist_subitem_id = $row['subitem_id'];
                $hist_value = $row['value'];
                $hist_state = $row['state'];
                $stmt_hist->bind_param("issi", $hist_subitem_id, $hist_value, $hist_state, $id);
                $stmt_hist->execute();

                // apagar o valor permitido
                $stmt_apagar = $ligacao->prepare("DELETE 
                                                        FROM subitem_allowed_value 
                                                        WHERE id = ?");
                $stmt_apagar->bind_param("i", $id);
                $stmt_apagar->execute();

                $ligacao->commit();

                echo "<h3>Eliminação realizada com sucesso</h3>";
                echo "<a href='/sgbd/gestao-de-valores-permitidos/' class='action-btn'>Continuar</a>";

            } catch(Exception $e) {
                $ligacao->rollback();
                echo "<h3>Ocorreu um erro: " . htmlspecialchars($e->getMessage()) . "</h3>";
                voltar_atras();
            }
            break;
        case 'historico':
            if(isset($_GET['estado']) && $_GET['estado'] === 'historico' && isset($_GET['id'])) 
                {

                $id = intval($_GET['id']);

                // Obter dados originais
                $stmt_original = $ligacao->prepare("
                    SELECT id, subitem_id, value, state
                    FROM subitem_allowed_value
                    WHERE id = ?
                ");
                $stmt_original->bind_param("i", $id);
                $stmt_original->execute();
                $original = $stmt_original->get_result()->fetch_assoc();

                if (!$original) {
                    echo "<p>Erro: Valor permitido não encontrado.</p>";
                    break;
                }

                // Obter histórico
                $stmt_hist = $ligacao->prepare("
                    SELECT subitem_id, value, state, operacao, selotemporal, id_original
                    FROM subitem_allowed_value_h
                    WHERE id_original = ?
                    ORDER BY selotemporal ASC
                ");
                $stmt_hist->bind_param("i", $id);
                $stmt_hist->execute();
                $result_hist = $stmt_hist->get_result();

                echo '<div class="formulario-valores">';
                echo "<table border='1'>
                    <tr>
                        <th>ID Original</th>
                        <th>Operação</th>
                        <th>Timestamp</th>
                        <th>Subitem ID</th>
                        <th>Value</th>
                        <th>State</th>
                    </tr>";

                // Primeira linha: valores originais
                echo "<tr>
                        <td>{$original['id']}</td>
                        <td></td>
                        <td></td>
                        <td>{$original['subitem_id']}</td>
                        <td>{$original['value']}</td>
                        <td>{$original['state']}</td>
                    </tr>";

                // Linhas do histórico
                while ($linha = $result_hist->fetch_assoc()) 
                    {
                    $subitem_id = $linha['subitem_id'] ?? '-';
                    $value = $linha['value'] ?? '-';
                    $state = $linha['state'] ?? '-';
                    $operacao = ucfirst($linha['operacao']); // Edição, Eliminação, Ativação, Desativação
                    $timestamp = date('d/m/Y H:i:s', strtotime($linha['selotemporal']));

                    echo "<tr>
                            <td>{$linha['id_original']}</td>
                            <td>{$operacao}</td>
                            <td>{$timestamp}</td>
                            <td>{$subitem_id}</td>
                            <td>{$value}</td>
                            <td>{$state}</td>
                        </tr>";
                }

                echo "</table>";
                voltar_atras();
            }
                break;
        }
    }
mysqli_close($ligacao);     
    
?>