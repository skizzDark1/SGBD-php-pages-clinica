<?php
require_once("custom/php/common.php");
echo '<link rel="stylesheet" href="' . get_site_url() . '/custom/css/ag.css">';

#garante que o utilizador está autenticado e tem permissões de administrador
if(!is_user_logged_in() || !current_user_can('manage_options'))
    {
    echo "<p>Não tem autorização para aceder a esta página.</p>";
    exit;
}
#determina o estado atual da página
$estado = isset($_REQUEST['estado']) ? $_REQUEST['estado'] : 'inicial';
if($estado == 'inicial')
    {
    #query que obtém os dados necessários para preencher a tabela
    $query_allData= "SELECT item.name AS item_name, item.id AS item_id, subitem.id AS subitem_id, subitem.name AS subitem_name, subitem_allowed_value.id AS valor_id, subitem_allowed_value.value AS valores_permitidos, subitem_allowed_value.state AS estado
                        FROM item
                        JOIN subitem ON item.id = subitem.item_id
                        LEFT JOIN subitem_allowed_value ON subitem.id = subitem_allowed_value.subitem_id
                        WHERE subitem.value_type = 'enum'
                        ORDER BY item_name ASC,subitem_id ASC, subitem_name ASC, valor_id ASC, valores_permitidos ASC
                     ";
    $result_allData = mysqli_query($ligacao,$query_allData);
    if (!$result_allData) 
        {
        die("Erro ao executar a query: " . mysqli_error($ligacao)); 
    }

    $data = []; #array que permite organizar os dados (item, subitem, valores permitidos)
    $processed_subitems = []; #array para verificar subitems já processados
    $subitem_enum_count = 0; #contador de subitems cujo tipo de valor é enum

    #processa os resultados da query para organizar os dados
    if($result_allData)
        {
        while($row = mysqli_fetch_assoc($result_allData))
            {
            $item_id = $row['item_id'];
            $subitem_id = $row['subitem_id'];
            $valor_id = $row['valor_id'];

            #Contagem de subitens
            if(!in_array($subitem_id, $processed_subitems))
                {
                $processed_subitems[] = $subitem_id;
                $subitem_enum_count++;
            }
            #Estrutura Item
            if(!isset($data[$item_id]))
                {
                $data[$item_id] = [
                    'id' => $item_id,
                    'nome' => $row['item_name'],
                    'subitems' => []
                ];
            }

            #Estrutura Subitem
            if($subitem_id && !isset($data[$item_id]['subitems'][$subitem_id]))
                {
                $data[$item_id]['subitems'][$subitem_id] = [
                    'id' => $subitem_id,
                    'nome' => $row['subitem_name'],
                    'valores_permitidos' => []
                ];
            }
            #Estrutura Valores Permitidos
            if($valor_id)
                {
                $data[$item_id]['subitems'][$subitem_id]['valores_permitidos'][] = [
                    'id' => $valor_id,
                    'valor' => $row['valores_permitidos'],
                    'estado' => $row['estado']
                ];
            }
        }
    }
    echo '<div class= formulario-valores>';
    echo '<div class= wrap>';
    if($subitem_enum_count === 0){
        echo '<p>Não há subitems especificados cujo tipo de valor seja enum. Especificar primeiro novo(s) item(s) e depois voltar a esta opção.</p>';
    }
else{ //Cabeçalho da tabela
        echo '<table cellspacing="2" cellpadding="2" border="1" width="100%">
            <thead>
                <tr>
                    <th>item</th>
                    <th>id</th>
                    <th>subitem</th>
                    <th>id</th>
                    <th>valores permitidos</th>
                    <th>estado</th>
                    <th>ação</th>
                </tr>
            </thead>
            <tbody>';
        
        #Preenchimento da tabela
        foreach($data as $item)
            {
            $item_rowspan_count = 0; #calcula o rowspan do item (soma das linhas de todos os subitems/valores permitidos)
            foreach($item['subitems'] as $subitem) #soma o nº de linhas necessárias para o subitem e os respetivos valores
                {
                $item_rowspan_count += max(1, count($subitem['valores_permitidos']));
            }
            $first_item_row = true; #flag para imprimir Nome do item apenas na primeira linha
            foreach($item['subitems'] as $subitem)
                {
                $subitem_rowspan_count = max(1, count($subitem['valores_permitidos'])); #calcula o rowspan do subitem, baseado na contagem de valores permitidos
                $first_subitem_row = true;

                #Se Subitem tiver valores permitidos, executa este bloco
                if(!empty($subitem['valores_permitidos'])) 
                    {
                    foreach($subitem['valores_permitidos'] as $valor)
                        {
                        $acao = ($valor['estado'] == 'active') ? 'desativar' : 'ativar';
                        echo '<tr>';
                        if($first_item_row)#imprime o nome do item apenas na primeira linha
                            {
                            echo '<td rowspan="'.$item_rowspan_count.'">'.$item['nome'].'</td>';
                            $first_item_row = false;
                        }
                        if($first_subitem_row) #imprime o nome do subitem apenas na primeira linha
                            {
                            echo '<td rowspan="'.$subitem_rowspan_count.'">'.$subitem['id'].'</td>';
                            echo '<td rowspan="'.$subitem_rowspan_count.'">
                                    <a href="'.$current_page.'?estado=introducao&subitem='.$subitem['id'].'">'.$subitem['nome'].'</a></td>';
                            $first_subitem_row = false;
                        }
                       
                        echo "<td>{$valor['id']}</td>";
                        echo "<td>{$valor['valor']}</td>";
                        echo "<td>{$valor['estado']}</td>";
                        echo "<td>
                                <a href='".$edit_page."?estado=editar&tipo=valor_permitido&id=".$valor['id']."'>[editar]</a>
                                <a href='".$edit_page."?estado=$acao&tipo=valor_permitido&id=".$valor['id']."'>[$acao]</a>
                                <a href='".$edit_page."?estado=apagar&tipo=valor_permitido&id=".$valor['id']."'>[apagar]</a>
                                <a href='".$edit_page."?estado=historico&tipo=valor_permitido&id=".$valor['id']."'>[histórico]</a>
                            </td>";
                        echo '</tr>';
                    };
                }
                else #Se Subitem não tiver valores permitidos, executa este bloco
                    {
                    echo '<tr>';
                    if($first_item_row)
                        {
                        echo '<td rowspan="'.$item_rowspan_count.'">'.$item['nome'].'</td>';
                        $first_item_row = false;
                    }
                    echo '<td>'.$subitem['id'].'</td>';
                    echo '<td rowspan="'.$subitem_rowspan_count.'">
                                    <a href="'.$current_page.'?estado=introducao&subitem='.$subitem['id'].'">'.$subitem['nome'].'</a></td>';
                            $first_subitem_row = false;
                    echo '<td colspan="4">Não há valores permitidos definidos</td>';
                    echo '</tr>';
                }
            }
        }
        echo '</tbody></table>';
        }
    echo '</div>';
}
    #Se o estado for 'introducao', apresenta o formulário de introdução de novo valor permitido
    if ($estado == 'introducao')
        {
        #Guarda o id do subitem na sessão
        $_SESSION['subitem_id'] = $_REQUEST['subitem'];
     
        echo "<h3>Gestão de valores permitidos - introdução</h3>";
        echo '<td><strong class="obrigatorio">*Obrigatório</strong></td><br><br>';
        #Inicio do formulário
        echo '<form method="post" action="'.$current_page.'">';
        #Campo para inserir o valor permitido, obrigatório
        echo '<label><strong>Valor:<span class="obrigatorio"> *</span></strong> <input type="text" name="valor" required></label><br>';
        #Campo escondido que indica o próximo estado (inserir)
        echo '<input type="hidden" name="estado" value="inserir"><br>';
        #Botão de submissão
        echo '<input type="submit" value="Inserir valor permitido" class="button button-primary">';
        echo '</form>';
        voltar_atras();
        echo '</div>';
        echo '</div>';
    }
    #Se o estado for 'inserir', processa a inserção do novo valor permitido
    if($estado == 'inserir')
        {
        echo "<h3>Gestão de valores permitidos - inserção</h3>";
        if(!isset($_SESSION['subitem_id']) || !ctype_digit((string)$_SESSION['subitem_id']))//Verifica se o ID do subitem está definido e é um número inteiro
            {
            exit("ID do subitem inválido."); 
        }
        $subitem_id = intval($_SESSION['subitem_id']); //converte o id do subitem da sessão para inteiro
        $valor = trim($_POST['valor']); //Obter o valor introduzido no formulário e remove espaços extra
        $estado_valor = 'active'; //define o estado do novo valor como 'active'
        #Query de inserção do novo valor permitido, usando ? para evitar SQL Injection (prepared statements)
        $stmt = $ligacao->prepare("INSERT INTO subitem_allowed_value(subitem_id, value, state)
                        VALUES (?, ?, ?)");
        if (!$stmt) 
            {
            die("Erro ao preparar a inserção: " . $ligacao->error);
        }
        $stmt->bind_param("iss", $subitem_id, $valor, $estado_valor); //liga as variáveis aos placeholders da query
        $result_insercao = $stmt->execute();
        if (!$result_insercao) 
            {
        die("Erro ao executar a inserção: " . mysqli_error($ligacao));

        } 
        else //inserção bem sucedida
        {
            echo "<p>Inseriu os dados de novo valor permitido com sucesso.</p>";
            echo "<p>Clique em Continuar para avançar</p>";
            #Botão para voltar ao estado inicial
            echo "<a href='{$current_page}?estado=inicial' class='button button-primary'>Continuar</a>";
        }
         
    echo '</div>';
    mysqli_close($ligacao); //fecha a ligação à base de dados
}
?>