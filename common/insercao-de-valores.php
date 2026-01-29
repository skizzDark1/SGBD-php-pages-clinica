<?php
require_once("custom/php/common.php");
echo '<link rel="stylesheet" href="' . get_site_url() . '/custom/css/ag.css">';
$item_id = $_SESSION['current_item_id'] ?? null;     
if(!is_user_logged_in() || !current_user_can('insert_values'))
    {
    echo "<p>Não tem autorização para aceder a esta página.</p>";
    exit;
}
#Estado da página
$estado = $_REQUEST['estado'] ?? '';
#Se o estado for vazio, apresenta o formulário de procura da criança
if ($estado =='')
    {
    echo '<h3>Inserção de valores - criança - procurar</h3>';
    echo '<p><strong>Introduza um dos nomes da criança a encontrar e/ou a data de nascimento dela.</strong></p>';
    #Formulário de procura da criança por nome e/ou data de nascimento
    echo '<form method="get" action="">
        <strong>Nome</strong> <input type="text" name="nome" ><br><br>
        <strong>Data de Nascimento - (no formato AAAA-MM-DD)</strong> <input type="text" name="data_nascimento" ><br><br>
        <input type="hidden" name="estado" value="escolher_crianca">
        <input type="submit" value="Submeter" class="button button-primary">
        </form>';
    }
    #Se o estado for 'escolher_crianca', apresenta a lista de crianças que correspondem aos critérios de procura
    if($estado == 'escolher_crianca')
        {
        echo "<h3>Inserção de valores - criança - escolher</h3>";
        $nome = trim($_REQUEST['nome'] ?? '');
        if ($nome !== '' && !ValidationWord($nome)) 
            {
            echo "<h4> Erro: O campo Nome não pode conter apenas acentos, espaços ou caracteres inválidos.</h4>";
            voltar_atras();
            exit;
        }
        $data_nascimento = trim($_REQUEST['data_nascimento'] ?? '');
        #Validação da data de nascimento
        if($data_nascimento != '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_nascimento))
            {
            echo "<h4>Formato de data de nascimento inválido. Utilize o formato AAAA-MM-DD.</h4>";
            voltar_atras();
        }
        $stmt = null;
        $result = null;   
        #Construção da query SQL com base nos critérios de procura
        if($nome != '' && $data_nascimento == '')
            {
            $query = "SELECT id, name, birth_date 
                FROM child 
                WHERE name LIKE ?";
            $stmt = $ligacao->prepare($query);
            $param_nome = "%$nome%";
            $stmt->bind_param("s", $param_nome);
        } 
        elseif($nome == '' && $data_nascimento != '')
            {
            $query = "SELECT id, name, birth_date 
                FROM child 
                WHERE birth_date = ?";
            $stmt = $ligacao->prepare($query);
            $stmt->bind_param("s", $data_nascimento);
        } 
        elseif($nome != '' && $data_nascimento != '')
            {
            $query = "SELECT id, name, birth_date 
                FROM child 
                WHERE name LIKE ? AND birth_date = ?";
            $stmt = $ligacao->prepare($query);
            $param_nome = "%$nome%";
            $stmt->bind_param("ss", $param_nome, $data_nascimento);
        } 
        else //se nenhum critério for fornecido, retorna todas as crianças
            {
            $stmt = $ligacao->prepare("SELECT id, name, birth_date 
                FROM child");
        }
        if(!$stmt)
            {
            die("Erro ao preparar a query: " . $ligacao->error);
        }
        if(!$stmt->execute())
            {
            die("Erro ao executar a query: " . mysqli_error($ligacao));
        }
        $result = $stmt->get_result();
        if($result && $result->num_rows > 0)
            {
            while($row = $result->fetch_assoc())
                {
                $id_seguro = (int)$row['id'];
                $nome_seguro = htmlspecialchars($row['name']);
                $data_segura = htmlspecialchars($row['birth_date']);
                echo "<div><a href='".$current_page."?estado=escolher_item&child=$id_seguro'>[$nome_seguro]</a> ($data_segura)</div>";
            }
        }
    }
#Se o estado for 'escolher_item', apresenta a lista de items para seleção
if($estado == 'escolher_item')
{
    echo "<h3>Inserção de valores - escolher item</h3>";

    // Guardar child_id na sessão se for enviado via GET e for numérico
    if(isset($_REQUEST['child']) && is_numeric($_REQUEST['child']))
    {
        $_SESSION['child_id'] = (int)$_REQUEST['child'];
    }

    // Verifica se existe child_id válido na sessão
    if(!isset($_SESSION['child_id']) || !is_numeric($_SESSION['child_id']))
    {
        echo "<p>Por favor, escolha uma criança primeiro.</p>";
        echo '<a href="'.$current_page.'?estado=">Voltar</a>';
        exit;
    }

    $child_id = (int)$_SESSION['child_id'];

    // Obter dados da criança
    $stmt_child = $ligacao->prepare("SELECT name, birth_date FROM child WHERE id = ?");
    $stmt_child->bind_param("i", $child_id);
    if(!$stmt_child->execute())
    {
        die("Erro ao executar a query: " . mysqli_error($ligacao));
    }
    $result_child = $stmt_child->get_result();

    // Mostra todos os tipos de itens
    $query_types = "SELECT id, name FROM item_type";
    $result_types = mysqli_query($ligacao, $query_types);                
    if($result_types && mysqli_num_rows($result_types) > 0)
    {
        echo "<ul>";
        while($type = mysqli_fetch_assoc($result_types))
        {
            $type_id = (int) $type['id'];
            $type_name = htmlspecialchars(str_replace('_', ' ', $type['name']));
            // Mostrar os items correspondentes ao tipo de item
            $stmt_items = $ligacao->prepare("SELECT id, name FROM item WHERE item_type_id = ?");
            $stmt_items->bind_param("i", $type_id);
            if(!$stmt_items->execute())
            {
                die("Erro ao executar a query: " . mysqli_error($ligacao));
            }
            $result_items = $stmt_items->get_result();
            if($result_items && mysqli_num_rows($result_items) > 0)
            {
                echo "<li><strong>$type_name</strong>";
                echo "<ul>";
                while($item = mysqli_fetch_assoc($result_items))
                {
                    $item_id = (int) $item['id'];
                    $item_name = htmlspecialchars($item['name']);
                    echo '<li><a href="'.$current_page.'?estado=introducao&item='.$item_id.'">['. $item_name .']</a></li>';
                }
                echo "</ul></li><br>";
            }
        }
        echo "</ul>";
    }

    voltar_atras();
}
    #se o estado for "introdução", prepara o formulário para inserir valores
    if($estado == 'introducao')
        {
    if(isset($_REQUEST['item']) && is_numeric($_REQUEST['item'])) //item indicado pelo utilizador
        {
        $_SESSION['item_id'] = (int) $_REQUEST['item']; //guarda o ID desse item na sessão
    }
    if(!isset($_SESSION['item_id']) || !is_numeric($_SESSION['item_id'])) //se o ID do item não estiver definido ou não for numérico
        {    
        exit("ID do item inválido.");
    }
    //guarda o ID do item numa variável
    $item_id = (int)$_SESSION['item_id'];
    //Query para obter o nome e o ID do tipo de item
    $stmt_item = $ligacao->prepare("SELECT name, item_type_id
                    FROM item 
                    WHERE id = ?");
    $stmt_item->bind_param("i", $item_id); //para segurança, substitui o ? pelo ID do item
    if(!$stmt_item->execute()){ 
        die("Erro ao executar a query: " . mysqli_error($ligacao));
    }
    $result_item = $stmt_item->get_result();
    if(!$result_item )
        {
        die("Erro ao obter os dados do item: " . mysqli_error($ligacao));
    }
    //se não encontrar o item, para a execução
    $item_row = $result_item->fetch_assoc();
    if (!$item_row) 
        {
        exit("Item não encontrado.");
    }
    $_SESSION['item_name'] = $item_row['name']; //guarda o nome na sessão
    $_SESSION['item_type_id'] = $item_row['item_type_id']; //guarda o ID na sessão
    echo "<h3>Inserção de valores - " . htmlspecialchars($item_row['name']) . "</h3>";
    echo "<p><strong class= 'obrigatorio'>* Obrigatório:</strong>.</p>";

    $form_name = "item_type_" . $_SESSION['item_type_id'] . "_item_" . $item_id; //nome único para o formulário
    //Começa o formulário
    echo '<div class="pagina-valores">';
    echo '<div class="formulario-valores">';
    echo '<form method="post" name="'.$form_name.'" action='.$current_page.'?estado=validar>';
    //prepara uma consulta para obter todos os subitens associados ao item
    $stmt_subitems = $ligacao->prepare("SELECT subitem.id, subitem.name, subitem.form_field_name, subitem.form_field_type, subitem.value_type, subitem.mandatory, subitem.unit_type_id, subitem_unit_type.name AS unidade
                        FROM subitem 
                        LEFT JOIN subitem_unit_type ON subitem.unit_type_id = subitem_unit_type.id
                        WHERE subitem.item_id = ? AND subitem.state = 'active'
                        ORDER BY form_field_order ASC");
    $stmt_subitems->bind_param("i", $item_id);
    if(!$stmt_subitems->execute())
        {
        die("Erro ao executar a query: " . mysqli_error($ligacao));
    }
    $result_subitems = $stmt_subitems->get_result();
   //para cada subitem encontrado, criamos um campo no formulário
    while($subitem = $result_subitems->fetch_assoc())
        {
        //guarda nome, form_field_name, tipo do form_field (selectbox, text, radio), value_type (enum, text, int, etc), unidade (kg, m, cm) e se é de preenchimento obrigat´rio ou não
        $subitem_name = htmlspecialchars(isset($subitem['name']) ? $subitem['name'] : '');
        $form_field_name = htmlspecialchars(isset($subitem['form_field_name']) ? $subitem['form_field_name'] : '');
        $form_field_type = $subitem['form_field_type'] ?? '';
        $value_type = $subitem['value_type'] ?? '';
        $unit = htmlspecialchars($subitem['unidade'] ?? '');
        $is_mandatory = $subitem['mandatory'] ?? 0;
        echo "<strong>$subitem_name</strong>";
        //se for obrigatório, coloca * depois do nome do subitem
        if($is_mandatory)
            {
            echo "<span class='obrigatorio'>*</span>";
        }
        echo '<span>';
        //switch-case para mostrar os tipos de valor
        switch($value_type)
        {
            case 'text':
                if(!empty($unit))
                    {
                    echo "<strong>$unit</strong>";
        }
                if($form_field_type == 'textarea')
                    {
                    echo '<textarea name="'.$form_field_name.'"></textarea>';
                } 
                else
                    {
                    echo '<input type="text" name="'.$form_field_name.'">';
                }
                
                break;
            case 'bool':
                echo '<label><input type="radio" name="'.$form_field_name.'" value="1"> Sim</label>';
                echo '<label><input type="radio" name="'.$form_field_name.'" value="0"> Não</label>';
                break;
            case 'int':
            case 'double':
                echo '<div class="campo-com-unidade">';
                echo '<input type="text" name="'.$form_field_name. '">';
                if(!empty($unit))
                    {
                    echo '<span class="unidade">'.$unit.'</span>';
                }
                echo '</div>';
                break;
            case 'enum': //para campos com lista de opções, busca valores possiveis
                $stmt_values = $ligacao->prepare("SELECT value
                                FROM subitem_allowed_value
                                WHERE subitem_id = ? AND state = 'active'");
                $stmt_values->bind_param("i", $subitem['id']);
                if(!$stmt_values->execute())
                    {
                    die("Erro ao executar a query: " . mysqli_error($ligacao));
                }
                $result_values = $stmt_values->get_result();

                if($form_field_type == 'radio')
                    {
                    while($val = $result_values->fetch_assoc())
                        {
                        $v = htmlspecialchars($val['value']);
                        echo '<div><input type="radio" name="'.$form_field_name.'" value="'.$v.'"> '.$v.'</div>';
                    }
                } 
                elseif($form_field_type == 'checkbox')
                    {
                    while($val = $result_values->fetch_assoc())
                        {
                        $v = htmlspecialchars($val['value']);
                        echo '<div><input type="checkbox" name="'.$form_field_name.'[]" value="'.$v.'"> '.$v.'</div>'; 
                    }
                } 
                elseif($form_field_type == 'selectbox')
                    {
                    echo '<select name="'.$form_field_name.'">';
                    while($val = $result_values->fetch_assoc())
                        {
                        $v = htmlspecialchars($val['value']);
                        echo '<option value="'.$v.'">'.$v.'</option>';
                    }
                    echo '</select>';
                }
                break;
            }
        echo '</span>';

        echo "<input type='hidden' name='{$form_field_name}_name' value='$subitem_name'>";
    }
    echo '<br>';
    echo '<input type="hidden" name="estado" value="validar">';
    echo '<input type="submit" value="Submeter">';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    voltar_atras();
}    

if($estado == 'validar')
    {
    echo "<h3>Inserção de valores - ".htmlspecialchars($_SESSION['item_name'])." - validar</h3>";
    $item_id = (int)$_SESSION['item_id']; //recupera o ID do item guardado na secção
    $erros=[]; //array para erros
    //query para obter subitens ativos associados ao item
    $stmt_subitens = $ligacao->prepare("SELECT id, name, form_field_name, form_field_type,value_type, mandatory
                        FROM subitem 
                        WHERE item_id = ? AND state = 'active'");
    $stmt_subitens->bind_param("i", $item_id);
    if(!$stmt_subitens->execute())
        {
        die("Erro ao executar a query: " . mysqli_error($ligacao));
    }
    $result_subitens = $stmt_subitens->get_result();
    //Loop para validar cada subitem
    while($subitem = $result_subitens->fetch_assoc())
        {
        $form_field_name = $subitem['form_field_name'];
        $form_field_type = $subitem['form_field_type'];
        $nome_subitem = htmlspecialchars($subitem['name']);
        $mandatory = $subitem['mandatory'];
        $value_type = $subitem['value_type'];
        //verifica se o campo obrigatório foi preenchido
        if (!isset($_POST[$form_field_name]))
            {
            if($mandatory)
                {
                $erros[] = "<strong>O campo $nome_subitem é obrigatório.</strong>";
            }
            continue;
        }
        $valor = $_POST[$form_field_name];
    //caso o valor seja um array (checkbox múltiplos)
    if(is_array($valor))
        {
        if($mandatory && count($valor) == 0){
            $erros[] = "<strong>O campo $nome_subitem é obrigatório.</strong>";
        }
        continue;
    }
    //verifica se os campos obrigatórios estão vazios
    if ($mandatory && trim($valor) === '')
        {
        $erros[] = "<strong>O campo $nome_subitem é obrigatório.</strong>";
        continue;
    }
    if($form_field_type === 'text' && $valor !== '' && !ValidationWord($valor)){
        $erros[] = "<strong>O campo $nome_subitem não pode conter apenas acentos, espaços ou caracteres inválidos.</strong>";
    }
}
echo "</ul>";
    //se houver erros, exibe-os e encerra a execução
    if(!empty($erros))
        {
        echo "<h3>Erros encontrados:</h3>";
        echo "<ul>";
        foreach($erros as $erro)
            {
            echo "<li>$erro</li>";
        }
        echo "</ul>";
        voltar_atras();
        exit;
    }
    //exibe os dados que serão inseridos para confirmação
    echo "<ul>";
    foreach($_POST as $campo => $valor)
        {
        if($campo == 'estado')
            {
            continue;
        }
        if(str_ends_with($campo, '_name'))
            {
            continue;
        }
        $campo_nome = isset($_POST[$campo . '_name']) ? $_POST[$campo . '_name'] : $campo;
        echo "<li><strong>".htmlspecialchars($campo_nome)."</strong>: ";
        if (is_array($valor))
             {
            echo implode(", ", array_map(function($v){
            return "<strong>" . htmlspecialchars($v) . "</strong>";
        }, $valor));
    
        } 
        else
            {
            echo "<strong>".htmlspecialchars($valor)."</strong>";
        }
        echo "</li>";
    }
    echo "</ul>";
    //Formulário para confirmar a inserção dos dados
    echo '<form method="post" action="">';
    echo '<input type="hidden" name="estado" value="inserir">';
    echo '<input type="hidden" name="item" value="'.$item_id.'">';
    foreach($_POST as $campo => $valor)
        {
    if ($campo === 'estado') continue;  
    if(is_array($valor))
        {
        //Reenvia valores do POST como campos hidden
        foreach($valor as $v){
            echo '<input type="hidden" name="'.htmlspecialchars($campo).'_array[]" value="'.htmlspecialchars($v).'">';
        }
    } 
    else 
        {
        echo '<input type="hidden" name="'.htmlspecialchars($campo).'" value="'.htmlspecialchars($valor).'">';
    }
}
    echo "<p><strong> Estamos prestes a inserir os dados abaixo na base de dados.<br> Confirma que os dados estão corretos e pretende submeter os mesmos?</strong></p>";
    echo '<button type ="submit">Submeter</button>';
    echo '</form>';
    voltar_atras();
}

if ($estado == 'inserir')
    {
    echo '<h3>Inserção de valores - ' . htmlspecialchars($_SESSION['item_name']) . ' - inserção</h3>';
    //obtém IDs e outros dados necessários
    $child_id = (int)$_SESSION['child_id'];
    $item_id = (int)$_SESSION['item_id'];
    $current_user = wp_get_current_user(); //obtém o utilizador atual
    $producer = $current_user->user_login ?: 'desconhecido'; //usa o login do utilizador ou 'desconhecido' se não estiver disponível
    $data_atual = date('Y-m-d'); //data atual no formato AAAA-MM-DD
    $hora_exata = date('H:i:s'); //hora atual no formato HH:MM:SS
    $erros_insercao = []; //array para erros de inserção
    mysqli_begin_transaction($ligacao); //inicia transação
    try
        {
    //Loop por todos os campos enviados pelo formulário
        foreach($_POST as $campo => $valor)
            {
            // Ignora campos especiais
            if($campo === "estado" || $campo === "item" || str_ends_with($campo, '_name'))
                {
                continue;
            }
            //Prepara query para obter o ID do subitem correspondente ao campo
            $stmt_subitem = $ligacao->prepare("SELECT id FROM subitem WHERE form_field_name = ? AND item_id = ? AND state = 'active'");
            if(!$stmt_subitem)
                {
                //Regista no array de erros se a query falhar
                throw new Exception("Erro ao preparar query para obter subitem '{$campo}': " . $ligacao->error);
            }
            //liga os parâmetros e executa a query
            $stmt_subitem->bind_param("si", $campo, $item_id);
            if(!$stmt_subitem->execute())
                {
                throw new Exception("Erro ao executar query para obter subitem '{$campo}': " . $stmt_subitem->error);
            }
            //Obtém o resultado da query
            $result_subitem = $stmt_subitem->get_result();
            if($result_subitem->num_rows == 0)
                {
                throw new Exception("Subitem não encontrado para o campo: '{$campo}'");
            }
            //Se encontrou, pega o ID do subitem
            $subitem_id = (int)$result_subitem->fetch_assoc()['id'];
            //Verifica se o valor é um array (checkbox múltiplos)
            $valores_inserir = is_array($valor) ? $valor : [$valor];
            //Loop para inserir cada valor (para checkbox múltiplos)
            foreach($valores_inserir as $valor_inserir)
                {
                $stmt_insercao = $ligacao->prepare(
                    "INSERT INTO `value` (child_id, subitem_id, value, date, time, producer) 
                VALUES (?, ?, ?, ?, ?, ?)"
                );
                if(!$stmt_insercao)
                    {
                    throw new Exception("Erro ao preparar query de inserção para o campo '{$campo}': " . $ligacao->error);
                }
                //Liga os parâmetros e executa a inserção
                $stmt_insercao->bind_param("iissss", $child_id, $subitem_id, $valor_inserir, $data_atual, $hora_exata, $producer);
                if(!$stmt_insercao->execute())
                    {
                    throw new Exception("Erro ao inserir valor para o campo '{$campo}': " . $stmt_insercao->error);
                }
            }
        }
        mysqli_commit($ligacao); //confirma a transação se tudo correr bem
    } 
    catch (Exception $e)
            {
        mysqli_roll_back($ligacao); //reverte a transação em caso de erro
        $erros_insercao[] = $e->getMessage(); //adiciona o erro ao array de erros
        echo "<h3>Erros na inserção:</h3>";
        echo "<ul>";
        foreach($erros_insercao as $erro)
            {
            echo "<li>" . htmlspecialchars($erro) . "</li>";
        }
        echo "</ul>";
    }
    echo '<p><strong>Clique em Voltar para voltar ao início da inserção de valores ou em Escolher item se quiser continuar a inserir valores associados a esta criança</strong></p>';
    echo '<p><a href="'.$current_page.'?estado=escolher_item&crianca='.$child_id.'"><button type="button" class="button button-primary">Escolher item</button></a></p>';
    echo '<a href="'.$current_page.'?estado="><button type="button" class="button button-primary">Voltar</button></a> ';
}
?>
