
<?php

require_once "common.php";
global $edit_page;
global $current_page;

// Verifica permissões
if (!current_user_can("manage_records")) {
    echo "<h3>Erro</h3>";
    echo "<p>Não tem autorização para aceder a esta página</p>";
    exit;
}
echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';
$nameErro = $emailErro = $Tutor_nameErro = $birth_dateErro = $telefoneErro = "";
$name_child = $email = $Tutor_name = $telefone = $birth_date = "";
$erros = [];
if (isset($_REQUEST['Submeter'])) {

    if (empty($_POST["name_child"]) || !ValidationWord($_POST["name_child"])) {
        $nameErro = "O nome da criança deve ser um nome válido.";
        $erros[] = $nameErro;
    }else{
        $name = test_input($_POST["name_child"]);
    }

    if (!empty($_POST["email"])&&!filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) {
        $emailErro = "O email não está correto";
        $erros[] = $emailErro;

    } else {
        $email = test_input($_POST["email"]);
    }

    if (empty($_POST["birth_date"])) {
        $birth_dateErro = "A data de nascimento é obrigatória";
        $erros[] = $birth_dateErro;
    } else {
        $birth_date = test_input($_POST["birth_date"]);

        // valida formato AAAA-MM-DD
        if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $birth_date)) {
            $birth_dateErro = "Formato inválido (use AAAA-MM-DD)";
            $erros[] = $birth_dateErro;
        } else {
            list($y, $m, $d) = explode("-", $birth_date);
            if (!checkdate((int)$m, (int)$d, (int)$y)) {
                $birth_dateErro = "Data inválida";
                $erros[] = $birth_dateErro;
            }
        }
    }

    if (empty($_POST["TutorEE"])|| !ValidationWord($_POST["name_child"])) {
        $Tutor_nameErro = "O nome do encarregado é obrigatório";
        $erros[] = $Tutor_nameErro;
    } else {
        $Tutor_name = test_input($_POST["TutorEE"]);

    }

    if (empty($_POST["telefone"])) {
        $telefoneErro = "O telefone é obrigatório";
        $erros[] = $telefoneErro;
    } else {
        $telefone = test_input($_POST["telefone"]);
        if (!preg_match("/^[0-9]{9}$/", $telefone)) {
            $telefoneErro = "Número de telefone inválido (9 dígitos)";
            $erros[] = $telefoneErro;
        }
    }


    if (!empty($erros)) {

        echo "<h2>Foram encontrados erros no formulário:</h2>";
        echo "<ul>";

        foreach ($erros as $e) {
            echo "<li>$e</li>";
        }

        echo "</ul>";
        echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

        exit();
    }else {
        echo '<h3>Dados de registo - introdução</h3>';
        echo '<p>Estamos prestes a inserir os dados abaixo na base de dados</p>';
        echo '<p>Confirma que estes dados estão corretos e pretende submeter os mesmos</p>';
        echo '<p>
        <strong style="font-size:20px;">Nome:</strong> ' . $name . ' 
        <strong style="font-size:20px;">Data de nascimento:</strong> ' . $birth_date . ' 
        <strong style="font-size:20px;">Nome do Enc.:</strong> ' . $Tutor_name . ' 
        <strong style="font-size:20px;">Telefone do Enc.:</strong> ' . $telefone . ' 
        <strong style="font-size:20px;">Email do Enc.:</strong> ' . $email . '
      </p>';
        echo '<form action="' . $current_page . '?estado=submeter" method="post">';
        echo '<input type="hidden" name="child_Name" value="'.$name.'">';
        echo '<input type="hidden" name="birth_date" value="'.$birth_date.'">';
        echo '<input type="hidden" name="tutor_name" value="'.$Tutor_name.'">';
        echo '<input type="hidden" name="tutor_phone" value="'.$telefone.'">';
        echo '<input type="hidden" name="tutor_email" value="'.$email.'">';
        echo '<input type="submit" name="submeterFinal" value="Submeter">';
        echo '</form><br>';
        echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";
        exit;
    }
}else if(isset($_REQUEST['submeterFinal'])) {
// Recebe os dados do formulário.
    $name = $_POST['child_Name'];
    $birth_date = $_POST['birth_date'];
    $tutor_name = $_POST['tutor_name'];
    $tutor_phone = $_POST['tutor_phone'];
    $tutor_email = $_POST['tutor_email'];

    $sql = $ligacao->prepare(
        "INSERT INTO child (name, birth_date, tutor_name, tutor_phone, tutor_email)
        VALUES (?, ?, ?, ?, ?)"
    );
    $sql->bind_param("sssss", $name, $birth_date, $tutor_name, $tutor_phone, $tutor_email);
// Verifica se a inserção foi bem sucedida.
    if ($sql->execute()) {
        echo '<h3>Dados de registo - inserção</h3>';
        echo '<h4>Inseriu os dados:</h4>';
        echo '<li>Nome: ' . $name . '</li>';
        echo '<li>Data de nascimento: ' . $birth_date . '</li>';
        echo '<li>Enc. de Educação: ' . $tutor_name . '</li>';
        echo '<li>Telefone Enc.: ' . $tutor_phone . '</li>';
        echo '<li>Email: ' . $tutor_email . '</li>';
        echo '<h4>Inseriu os dados de registo com sucesso!</h4>';
        echo '<p><strong>Clique em continuar para avançar</p>';
        echo '<form action = ' . $current_page . '?estado= method="post">';
        echo '<input type="hidden" name="estado" value="">';
        echo '<input type=submit name="Registos" value="Continuar">';
        echo '</form>';
        exit;
    }else {
        // Exibe erro caso a inserção falhe.
        echo 'Houve um erro ao inserir os dados!';
    }
}

// Consulta de crianças
$query_child = "
    SELECT id, name, birth_date, tutor_name, tutor_phone, tutor_email
    FROM child
    ORDER BY name ASC
";

$result_child = mysqli_query($ligacao, $query_child);
// Se tiver algum retorno de crianças criará uma tabela
if (mysqli_num_rows($result_child) > 0) {
    echo "<div class='sticky-table'><table>
    <thead><tr>
        <th><strong>Nome</strong></th>
        <th><strong>Data de Nascimento</strong></th>
        <th><strong>Email do Tutor</strong></th>
        <th><strong>Telefone</strong></th>
        <th><strong>Tutor</strong></th>
        <th><strong>Ação</strong></th>
        <th><strong>Registos</strong></th>
    </tr></thead><tbody>";

    while ($row = mysqli_fetch_assoc($result_child)) {
        // Obter registos dessa criança
        $child_id = intval($row["id"]);

        $query_registos = "SELECT 
        UPPER(i.name) AS item_name,
        v.producer AS producer,
        v.date,
        v.time,
        i.id AS item_id,
        v.child_id,
        GROUP_CONCAT(
            CONCAT(' <strong> ', s.name, ' </strong> (', v.value, ' ', COALESCE(stipo.name,''), ')')
            ORDER BY s.name ASC
            SEPARATOR '; '
        ) AS valores
    FROM value v
    JOIN subitem s ON v.subitem_id = s.id
    LEFT JOIN subitem_unit_type stipo ON s.unit_type_id = stipo.id
    JOIN item i ON s.item_id = i.id
    WHERE v.child_id = $child_id
    GROUP BY i.id, v.date, v.time, v.producer
    ORDER BY i.name ASC, v.date ASC, v.time ASC;
";


        $result_reg = mysqli_query($ligacao, $query_registos);

// Junta todos os registos formatados
        $registos_str = "";
        if ($result_reg && mysqli_num_rows($result_reg) > 0) {
            $item_atual = null;
            while ($reg = mysqli_fetch_assoc($result_reg)) {
                $Tempo_semSegundos = $reg["time"];
                $Tempo_semSegundos = substr($Tempo_semSegundos, 0, -3);
                list($hora, $minutos) = explode(':', $Tempo_semSegundos);
                $hora = $hora % 24;
                $Tempo_semSegundos = sprintf('%02d:%02d', $hora, $minutos);


                // Mostra o nome do item em maiúsculas uma vez
                if ($item_atual !== $reg["item_name"]) {
                    if ($item_atual !== null) $registos_str .= "";
                    $item_atual = $reg["item_name"];
                    $registos_str .= ($item_atual) . ":<br>";
                }

                // string: data e tempo + produtor + lista de subitems/valores
                $registos_str .=
                    "<a href='" . $edit_page . "?tipo=EditarValue"."&id=". $reg['item_id'] ."_".$reg['child_id'].  "' class='action-btn'>[editar]</a>
               <a href='" . $edit_page . "?tipo=ApagarValue"."&id=". $reg['item_id'] ."_".$reg['child_id']. "' class='action-btn'>[apagar]</a>
                    <strong>" . $reg["date"] ." ".$Tempo_semSegundos. "</strong> (" .
                    $reg["producer"] . ") - " .
                    $reg["valores"]."<br>";

            }
        }

        echo "<tr>
               <td>{$row["name"]}</td>
               <td>{$row["birth_date"]}</td>
               <td>{$row["tutor_email"]}</td>
               <td>{$row["tutor_phone"]}</td>
               <td>{$row["tutor_name"]}</td>
               <td><a href='" . $edit_page . "?tipo=Registos"."&id=". $row['id'] . "' class='action-btn'>[editar]</a>
               <a href='" . $edit_page . "?tipo=ApagarChild"."&id=". $row['id'] . "' class='action-btn'>[apagar]</a></td>
               <td>$registos_str</td>
              </tr>";
    }

    echo "</tbody></table></div>";

} else {
    echo "Não existem crianças";
}




function test_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

echo '
    <h3 style="font-size: 16px;">Dados de Registo - Introdução</h3>
    <span style="color:red"><strong>*Obrigatório</strong></span>
    <form id="form" action="' . $current_page . '" method="post">
        <strong>Nome Completo:</strong><span style="color:red">*</span>
        <input type="text" name="name_child"><br>

        <strong>Data de Nascimento (AAAA-MM-DD):</strong><span style="color:red">*</span>
        <input type="text" name="birth_date"><br>

        <strong>Nome Completo do Encarregado de Educação:</strong><span style="color:red">*</span>
        <input type="text" name="TutorEE">

        <strong>Telefone do Encarregado de Educação:</strong><span style="color:red">*</span>
        <input type="text" name="telefone">

        <strong>Endereço de Email do Encarregado de Educação:</strong>
        <input type="text" name="email"><br>

        <input type="submit" name="Submeter" value="Submeter">
    </form>
';

mysqli_close($ligacao);
?>

