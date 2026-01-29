
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once ("common.php");
if (!current_user_can("search")) {
    echo "<h3>Erro</h3>";
    echo "<p>Não tem autorização para aceder a esta página</p>";
    exit;
}
echo '<head>
    <link rel="stylesheet" href="/sgbd/custom/css/ag.css">
</head>';
echo '<head>
    <script src="/sgbd/custom/js/script.js"></script>

</head>';
$estado   = $_GET['estado'] ?? NULL;
$item     = $_GET['item'] ?? NULL;
if($estado == 'escolha' && isset($item)) {
    $idExistente=$ligacao->prepare("SELECT name FROM item WHERE item.id = ?"); //verifica a existência de id
    $idExistente -> bind_param("i", $item);
    $idExistente->execute();
    $resultId = $idExistente->get_result();
    $queryEscolha = $ligacao->prepare( "SELECT id,  name , value_type FROM subitem WHERE subitem.item_id= ?"); //apanha os subitens do item
    $queryEscolha -> bind_param("i", $item);
    $queryEscolha ->execute();
    $resultEscolha = $queryEscolha->get_result();


    $tableSubitens = [];
    $tableValueType = [];
    $tableID = [];
    $resultEscolha->data_seek(0);

    while ($row  = $resultEscolha->fetch_assoc()) {
        $tableSubitens[] = $row["name"];
        $tableValueType[] = $row["value_type"];
        $tableID[] = $row["id"];
    }
    $numOptions = [
        "maior_igual" => ">=",
        "menor_igual" => "<=",
        "igual"       => "=",
        "menor"       => "<",
        "maior"      => ">",
        "diferente"   => "!="

    ];

    $textOptions = [
        "igual"      => "=",
        "diferente"  => "!=",
        "LIKE"       => "LIKE"
    ];
    $enumOptions = [
        "igual"      => "=",
        "diferente"  => "!=",

    ];
    function ValoresPermitidosEnum($id,$ligacao){
        $enumValores = $ligacao->prepare("SELECT value FROM subitem_allowed_value WHERE subitem_id = ? ");
        $enumValores -> bind_param("i", $id);
        $enumValores -> execute();
        $resultValores = $enumValores->get_result();
        $valores = [];
        while ($rowvalores = $resultValores->fetch_assoc()) {
            $valores[] = $rowvalores["value"];
        }
        return $valores;

    }

    function SelectChild(){
        $tableChild = ["id","name","birth_date","tutor_name","tutor_phone","tutor_email"];
        $i = 0;
        $selectChildOption=[];
        while ($i < count($tableChild)) {
            if (isset($_POST[$tableChild[$i] . "_obter"])) {
                $selectChildOption[]=$tableChild[$i];
            }
            $i++;
        }
        return $selectChildOption;
    }
    function FilterChild(){
        $tableChild = ["id","name","birth_date","tutor_name","tutor_phone","tutor_email"];
        $i = 0;
        $filterChildOption=[];
        while ($i < count($tableChild)) {
            if (isset($_POST[$tableChild[$i] . "_filter"])) {
                $filterChildOption[]=$tableChild[$i];
            }
            $i++;
        }
        return $filterChildOption;
    }

    function SelectSubitem($tableID){
        $selectSubitemOption=[];
        $j=0;
        while ($j < count($tableID)) {
            if(isset($_POST[$tableID[$j]."_obter"])){
                $selectSubitemOption[]=$tableID[$j];
            }
            $j++;

        }
        return $selectSubitemOption;
    }
    function FilterSubitem($tableID){
        $filterSubitemOption=[];
        $j=0;
        while ($j < count($tableID)) {

            if(isset($_POST[$tableID[$j]."_filter"])){
                $filterSubitemOption[]=$tableID[$j];
            }
            $j++;

        }
        return $filterSubitemOption;
    }
    if(isset($_REQUEST['SubmeterOption'])){
        $erro=[];
        $selectChildOption= SelectChild();
        $filterChildOption = FilterChild();
        $selectSubitemOption = SelectSubitem($tableID);
        $filterSubitemOption = FilterSubitem($tableID);
        if(empty($selectChildOption) && empty($selectSubitemOption)){

            $erro[]="Precisa selecionar algum atributo para obter";

        }
        if(empty($filterChildOption) && empty($filterSubitemOption)){
            $erro[]="Precisa selecionar algum atributo para filtrar";

        }
        if(!empty($erro)) {
            foreach ($erro as $erros) {
                echo "<li>".$erros."</li>";
            }
            exit;
        }
        $_SESSION['filterChild'] = FilterChild();
        $_SESSION['selectChild'] = SelectChild();
        $_SESSION['filterSubitem'] = FilterSubitem($tableID);
        $_SESSION['selectSubitem'] = SelectSubitem($tableID);





        function EscolherSelect($name, $options) {
            $tabela = '<select name="'.$name.'">';
            $tabela .= '<option value="" selected disabled>Selecione uma das opções</option>';
            foreach ($options as $value => $label) {
                $tabela .= '<option value="'.$label.'">'.$label.'</option>';
            }

            $tabela .= '</select>';

            return $tabela;
        }




        echo'    <span style="color:red"><strong>*Obrigatório</strong></span>';

        echo '    <form method="post" >';

        function Tabela_atributosPessoais($numOptions,$textOptions) {
            echo'<h3 style="font-size: 17px">Irá ser realizada uma pesquisa que irá obter, como resultado, uma listagem de, para cada criança, dos seguintes dados pessoais escolhidos:</h3>';
            $tableChild = ["id","name","birth_date","tutor_name","tutor_phone","tutor_email"];
            $i = 0;

            $tabela = '<table class="no-border" cellspacing="10">';

            while ($i < count($tableChild)) {

                if (isset($_POST[$tableChild[$i]."_obter"]) || isset($_POST[$tableChild[$i]."_filter"])) {

                    if (isset($_POST[$tableChild[$i]."_filter"])) {
                        $tabela .= '<tr>
                    <td><strong></strong></td>
                    <td><strong>Operador<span style="color:red">*</span></strong></td>
                    <td><strong>' . $tableChild[$i] . '<span style="color:red">*</span></strong></td>
                </tr>';
                    }

                    $tabela .= '<tr>
                <td style="width:33%"><strong>• ' . $tableChild[$i] . '</strong></td>';

                    if (isset($_POST[$tableChild[$i] . "_filter"])) {
                        $tabela .= '<td style="width:33%">' . ($i % 2 == 0 ? EscolherSelect($tableChild[$i] . '_operator', $numOptions) : EscolherSelect($tableChild[$i] . '_operator', $textOptions))
                            . '</td>
           <td>
             <input type="text" name="' . $tableChild[$i] . '_select">
           </td>
         </tr>';}
                }
                $i++;
            }
            $tabela .= '</table>';
            return $tabela;
        }

        echo Tabela_atributosPessoais($numOptions, $textOptions);
        echo'<h3 style="font-size: 17px">e do item: medidas de uma listagens dos valores dos subitens</h3>';

        function Tabela_Subitens($numOptions,$textOptions,$enumOptions,$ligacao,$tableSubitens,$tableValueType,$tableID) {

            $tabela = '<table class="no-border">';
            $i=0;
            while ($i < count($tableID)) {

                if (isset($_POST[$tableID[$i]."_obter"]) || isset($_POST[$tableID[$i]."_filter"])) {

                    if (isset($_POST[$tableID[$i]."_filter"])) {
                        $tabela .= '<tr>
                    <td><strong></strong></td>
                    <td><strong>Operador<span style="color:red">*</span></strong></td>
                    <td><strong>' . $tableSubitens[$i] . '<span style="color:red">*</span></strong></td>
                </tr>';
                    }

                    $tabela .= '<tr>
                <td style="width:33%"><strong>• ' . $tableSubitens[$i] . '</strong></td>';

                    if (isset($_POST[$tableID[$i] . "_filter"])) {
                        $tabela .= '<td style="width:33%">' . (
                            $tableValueType[$i] == "int" || $tableValueType[$i] == "double"
                                ? EscolherSelect($tableID[$i] . '_operator', $numOptions) : (
                            $tableValueType[$i] == "text"
                                ? EscolherSelect($tableID[$i] . '_operator', $textOptions)
                                : EscolherSelect($tableID[$i] . '_operator', $enumOptions)))
                            . '</td>
           <td>' . ($tableValueType[$i] == "enum" ? EscolherSelect($tableID[$i] . '_select', ValoresPermitidosEnum($tableID[$i],$ligacao)) : '<input type="text" name="' . $tableID[$i] . '_select">') . '
         </tr>';}
                }$i++;
            }

            $tabela .= '</table>';

            return $tabela;
        }
        echo Tabela_Subitens($numOptions,$textOptions,$enumOptions,$ligacao,$tableSubitens,$tableValueType,$tableID);

        echo "<input type='submit' name='SubmeterFinal' value='Submeter' style='margin-top: -25px;'>";
        exit;
    }else if(isset($_REQUEST["SubmeterFinal"])) {


        $selectChildOption = $_SESSION['selectChild'] ?? [];
        $filterChildOption = $_SESSION['filterChild'] ?? [];
        $selectSubitemOption = $_SESSION['selectSubitem'] ?? [];
        $filterSubitemOption = $_SESSION['filterSubitem'] ?? [];
        $wl_OperadoresINT = ['>=', '<=', '=', '<', '!=', '>'];
        $wl_OperadoresTEXT = ['=', 'LIKE', '!='];
        $wl_OperadoresENUM = ['=', '!='];

        $tableChild = ["id", "name", "birth_date", "tutor_name", "tutor_phone", "tutor_email"];
        $i = 0;
        $listaOperatorChild = [];
        $listaSelectorChild = [];
        $listaOperatorValue = [];
        $listaSelectorValue = [];
        $erros = [];
        while ($i < count($tableChild)) {
            if (in_array($tableChild[$i], $filterChildOption)) {
                if (isset($_POST[$tableChild[$i] . "_operator"])) {
                    if ($i % 2 == 0 && in_array($_POST[$tableChild[$i] . "_operator"], $wl_OperadoresINT)) {
                        $listaOperatorChild[] = $_POST[$tableChild[$i] . "_operator"];
                    } else if ($i % 2 != 0 && in_array($_POST[$tableChild[$i] . "_operator"], $wl_OperadoresTEXT)) {
                        $listaOperatorChild[] = $_POST[$tableChild[$i] . "_operator"];
                    } else {
                        $OperadorErro = $OperadorErro = "Selecione apenas um dos operadores disponíveis para " . $tableChild[$i];
                        $erros[] = $OperadorErro;
                    }
                } else {
                    $OperadorErro = "É necessário selecionar o operador do " . $tableChild[$i];
                    $erros[] = $OperadorErro;
                }if (isset($_POST[$tableChild[$i] . "_select"]) && !empty($_POST[$tableChild[$i] . "_select"])) {
                    if ($tableChild[$i] == "id") {
                        if (ctype_digit($_POST[$tableChild[$i] . "_select"])) {
                            $listaSelectorChild[] = $_POST[$tableChild[$i] . "_select"];
                        }else{
                            $SeletorErro = "É necessário introduzir um número em $tableChild[$i]";
                            $erros[] = $SeletorErro;
                        }
                    }
                    if ($tableChild[$i] == "birth_date") {
                        if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $_POST[$tableChild[$i] . "_select"])) {
                            $SeletorErro = "Formato inválido (use AAAA-MM-DD)";
                            $erros[] = $SeletorErro;
                        } else {
                            list($y, $m, $d) = explode("-", $_POST[$tableChild[$i] . "_select"]);
                            if (!checkdate((int)$m, (int)$d, (int)$y)) {
                                $birth_dateErro = "Data inválida";
                                $erros[] = $birth_dateErro;
                            }
                        }
                        $listaSelectorChild[] = $_POST[$tableChild[$i] . "_select"];
                    }
                    $listaSelectorChild[] = $_POST[$tableChild[$i] . "_select"];}

                else {
                    $SeletorErro = "É necessário selecionar a caixa de texto do $tableChild[$i]";
                    $erros[] = $SeletorErro;
                }
            }
            $i++;
        }

        $j = 0;

        while ($j < count($tableID)) {
            $wl_SeletorValues = [];
            $wl_SeletorValues = ValoresPermitidosEnum($tableID[$j], $ligacao);

            if (in_array($tableID[$j], $filterSubitemOption)) {
                $queryEnum = $ligacao->prepare("SELECT value_type FROM subitem WHERE subitem.id = ?");
                $queryEnum->bind_param("i", $tableID[$j]);
                $queryEnum->execute();
                $valorENUM = $queryEnum->get_result()->fetch_assoc();

                if (isset($_POST[$tableID[$j] . "_operator"])) {
                    if ($valorENUM['value_type'] == "int" || $valorENUM['value_type'] == "double") {
                        if (in_array($_POST[$tableID[$j] . "_operator"], $wl_OperadoresINT)) {
                            $listaOperatorValue[] = $_POST[$tableID[$j] . "_operator"];
                        }
                    } else if ($valorENUM['value_type'] == "text") {
                        if (in_array($_POST[$tableID[$j] . "_operator"], $wl_OperadoresTEXT)) {
                            $listaOperatorValue[] = $_POST[$tableID[$j] . "_operator"];
                        }
                    } else if ($valorENUM['value_type'] == "enum") {
                        if (in_array($_POST[$tableID[$j] . "_operator"], $wl_OperadoresENUM)) {
                            $listaOperatorValue[] = $_POST[$tableID[$j] . "_operator"];
                        }
                    } else {
                        $erros[] = "É necessário selecionar o operador do " . $tableSubitens[$j];

                    }
                } else {
                    $erros[] = "É necessário selecionar o operador do " . $tableSubitens[$j];
                }

                if (isset($_POST[$tableID[$j] . "_select"])) {
                    if ($valorENUM['value_type'] == "int") {
                        if (ctype_digit($_POST[$tableID[$j] . "_select"])) {
                            $listaSelectorValue[] = $_POST[$tableID[$j] . "_select"];
                        } else {
                            $erros[] = "É necessário introduzir um valor inteiro em " . $tableSubitens[$j];

                        }
                    } else if ($valorENUM['value_type'] == "double") {
                        $value = str_replace(',', '.', $_POST[$tableID[$j] . "_select"]);
                        if (filter_var($value, FILTER_VALIDATE_FLOAT) !== false) {
                            $listaSelectorValue[] = $_POST[$tableID[$j] . "_select"];
                        } else {
                            $erros[] = "É necessário introduzir um valor real em " . $tableSubitens[$j];
                        }
                    } else if ($valorENUM['value_type'] == "enum") {

                        if (in_array($_POST[$tableID[$j] . "_select"], $wl_SeletorValues)) {
                            $listaSelectorValue[] = $_POST[$tableID[$j] . "_select"];
                        } else {

                            echo $_POST[$tableID[$j] . "_select"];
                            foreach ($wl_SeletorValues as $wl_SeletorValue) {
                                echo $wl_SeletorValue . "<br>";
                            }
                            $erros[] = "É necessário selecionar um dos valores disponíveis para " . $tableSubitens[$j];
                        }
                    } else if ($valorENUM['value_type'] == "text") {
                        if (ValidationWord($_POST[$tableID[$j] . "_select"])) {
                            $listaSelectorValue[] = $_POST[$tableID[$j] . "_select"];
                        } else {
                            $erros[] = "É necessário introduzir algum atributo em " . $tableSubitens[$j];

                        }
                    }
                    //  $listaSelectorValue[] = $_POST[$tableID[$j]."_select"];
                } else {
                    $erros[] = "É necessário selecionar ou introduzir um valor em " . $tableSubitens[$j];
                }
            }

            $j++;
        }

        if (!empty ($erros)) {

            echo "<h2>Foram encontrados erros no formulário:</h2>";
            echo "<ul>";

            foreach ($erros as $e) {
                echo "<li>$e</li>";
            }


            echo "</ul>";
            echo "<a href='#' onclick='history.back()' class='action-btn'>Voltar atrás</a>";

            exit();

        }
        /*exemplo query
        SELECT DISTINCTROW child.id, child.name, value.value AS value,v1.value AS v1
         FROM child
         JOIN value ON child.id=value.child_id AND value.subitem_id = 1 AND value.value >= 11
         JOIN value v1 ON child.id=v1.child_id AND v1.subitem_id = 2 AND v1.value >= 40
         JOIN subitem ON value.subitem_id = subitem.id OR v1.subitem_id = subitem.id
         WHERE child.id != 33 AND child.tutor_name = "Marques Sousa";*/

        $binding = [];
        $binding_types = "";
        $query = "SELECT DISTINCTROW ";
        foreach ($selectChildOption as $e) {
            $query .= "child." . $e . " , ";
        }
        foreach ($selectSubitemOption as $e) {
            $query .= "v" . $e . ".value as v" . $e . " , ";
        }
        $query = substr($query, 0, -2);
        $query .= "FROM child ";
        $z = 0;
        foreach ($filterSubitemOption as $e) {
            $query .= "JOIN value v" . $e . " ON child.id=v" . $e . ".child_id 
            AND v" . $e . ".subitem_id= ? AND v" . $e . ".value " . $listaOperatorValue[$z] . " ? ";
            $binding[] = $e;
            $binding_types .= "i";
            $binding[] = $listaSelectorValue[$z];
            $binding_types .= "s";
            $z++;
        }


        $query .= "WHERE ";
        $b = 0;
        while ($b < count($filterChildOption)) {
            $query .= "child." . $filterChildOption[$b] . " " . $listaOperatorChild[$b] . " ? ";
            $query .= " AND ";
            $binding[] = $listaSelectorChild[$b];
            $binding_types .= "s";
            $b++;
        }
        $query = substr($query, 0, -4);
        /*function debugQuery(string $sql, string $types, array $values): string
        {
            foreach ($values as $i => $value) {

                // decide how to render based on type
                $type = $types[$i] ?? 's';

                if ($value === null) {
                    $replacement = 'NULL';
                } elseif ($type === 'i' || $type === 'd') {
                    $replacement = (string) $value;
                } else {
                    $replacement = "'" . addslashes((string)$value) . "'";
                }

                // replace ONE placeholder at a time
                $sql = preg_replace('/\?/', $replacement, $sql, 1);
            }

            return $sql;
        }


        echo debugQuery($query, $binding_types, $binding);  */
        $resultado = $ligacao->prepare($query);
        $resultado->bind_param($binding_types, ...$binding);
        $resultado->execute();
        $resultadoPesquisa = $resultado->get_result();
        $frase_inicial = "";
        $frase_inicial = 'a partir dos atributos/subitens operadores e valores para os operadores acima escolhidos: atributos escolhidos -> ';
        foreach ($selectChildOption as $e) {
            $frase_inicial .= $e . ",";
        }
        $frase_inicial = substr($frase_inicial, 0, -1);
        $frase_inicial .= "; subitems escolhidos -> ";
        foreach ($selectSubitemOption as $e) {
            $query = $ligacao->prepare("SELECT name FROM subitem WHERE id = ?");
            $query->bind_param("i", $e);
            $query->execute();
            $queryResult = $query->get_result()->fetch_assoc();
            $frase_inicial .= $queryResult["name"] . ",";
        }
        $frase_inicial = substr($frase_inicial, 0, -1);
        echo $frase_inicial;
        $excel = [];
        $excel[] = $frase_inicial;
        if ($resultadoPesquisa->num_rows > 0) {

            while ($row = $resultadoPesquisa->fetch_assoc()) {
                echo '<div style="width: 100%;border: 3px solid black;border:2px solid black;padding-left: 5px">';
                foreach ($selectChildOption as $e) {
                    echo $e . "=" . $row[$e] . "<br>";
                    $excel[] = $e . "=" . $row[$e] ;
                }
                foreach ($selectSubitemOption as $e) {
                    $query = $ligacao->prepare("SELECT name FROM subitem WHERE id = ?");
                    $query->bind_param("i", $e);
                    $query->execute();
                    $queryResult = $query->get_result()->fetch_assoc();
                    echo $queryResult["name"] . "=" . $row["v" . $e] . "<br>";
                    $excel[] = $queryResult["name"] . "=" . $row["v" . $e];
                }
                echo '</div>';

            }


            $_SESSION['excel'] = $excel;
            echo '    <form method="post" >';
            echo '    <input type="submit" name="excel" value="Excel" />';
            echo '</form>';
            exit;
        }
    }if(isset($_REQUEST["excel"])){
        $excel = $_SESSION['excel'] ?? [];

        // Clear any output that might have already started (theme/notices)
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Output CSV headers
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="export.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        // UTF-8 BOM for Excel
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        foreach ($excel as $s) {
            fputcsv($out, [$s]); // one string per row
        }
        fclose($out);

        exit;
    }






    if ($resultId->num_rows > 0) {

        echo '    <form method="post" >';
        echo '<table>
    <tr>
        <td><strong>Nome</strong></td>
        <td><strong>Obter</strong></td>
        <td><strong>Filtro</strong></td>
    </tr>';
        function Escolhas(){ // Aparece a tabela das escolhas pessoais
            $tableChild = ["id","name","birth_date","tutor_name","tutor_phone","tutor_email"];
            $i = 0;
            $escolha = '';
            while ($i < count($tableChild)) {
                $escolha .= '<tr>
        <td style = "width: 50%">'.$tableChild[$i].'</td>
        <td><input  type="checkbox" name="'.$tableChild[$i].'_obter" value="'.$tableChild[$i].'_obter"></td>
        <td><input  type="checkbox"  name="'.$tableChild[$i].'_filter" value="'.$tableChild[$i].'_filter"></td>
    </tr>';
                $i++;
            }return $escolha;
        }

        echo Escolhas();

        if ($resultEscolha->num_rows > 0) {

            echo '<table style = "margin-top: -20px">
    <tr>
        <td><strong>Nome</strong></td>
        <td><strong>Obter</strong></td>
        <td><strong>Filtro</strong></td>
    </tr>';
            $resultEscolha->data_seek(0);
            while ($rowEscolha = $resultEscolha->fetch_assoc()) {
                echo '<tr>
        <td>'.$rowEscolha["name"].'</td>
        <td><input  type="checkbox" name="'.$rowEscolha["id"].'_obter" value="'.$rowEscolha["id"].'_obter"></td>
        <td><input  type="checkbox" name="'.$rowEscolha["id"].'_filter" value="'.$rowEscolha["id"].'_filter"></td>
    </tr>';}


        } echo '</table>';


        echo "<input type='submit' name='SubmeterOption' value='Submeter' style='margin-top: -25px;'>";

    }else{
        echo "<h3>Erro</h3>";
        echo 'Esse Id não existe ';
    }
}

if($estado == NULL){// vai para página inicial

    echo'<h3>Pesquisa - escolher item</h3>';
    $item_type = "SELECT * FROM item_type";
    $item1 = "SELECT * from item";
    $result_itemtype = mysqli_query($ligacao, $item_type);
    $result_item = mysqli_query($ligacao , $item1);

    $PesquisaLista = '';
    $itemsByType = [];

    while ($low = mysqli_fetch_assoc($result_item)) {
        $itemsByType[$low["item_type_id"]][] =
            "<a href='/sgbd/pesquisa/?estado=escolha&item=" . $low["id"] . "' class='action-btn'>"
            . "[" . $low["name"] . "]" .
            "</a><br>";
    }

    while ($row = mysqli_fetch_assoc($result_itemtype)) {
        $name = str_replace("_"," ",$row["name"]);
        $PesquisaLista .= "<br><strong>"."• ".$name . ":</strong><br>";

        if (isset($itemsByType[$row["id"]])) {
            $PesquisaLista .= implode(" ", $itemsByType[$row["id"]]);
        }

    }

    echo $PesquisaLista;}
