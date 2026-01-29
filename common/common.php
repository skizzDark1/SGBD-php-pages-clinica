<?php
require_once dirname(__FILE__, 3) . '/wp-load.php';
global $current_page; // página atual
global $edit_page; // página de edição
#função que conecta à base de dados
$edit_page = 'http://' . $_SERVER['HTTP_HOST'] . '/sgbd/edicao-de-dados/';
$current_page = get_permalink();
$ligacao = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
if (!$ligacao) {
    die("Erro ao ligar à base de dados" . mysqli_error($ligacao));
}

function voltar_atras(){
    echo "<script type='text/javascript'>document.write(\"<a href='javascript:history.back()' class='backLink' title='Voltar atr&aacute;s'>Voltar atr&aacute;s</a>\");</script>
    <noscript>
    <a href='".$_SERVER['HTTP_REFERER']."' class='backLink' title='Voltar atr&aacute;s'>Voltar atr&aacute;s</a>
    </noscript>";
}

function get_enum_values($connection, $table, $column )
{
    $query = " SHOW COLUMNS FROM $table LIKE '$column' ";
    $result = mysqli_query($connection, $query );
    $row = mysqli_fetch_array($result , MYSQLI_NUM );
    $regex = "/'(.*?)'/";
    preg_match_all( $regex , $row[1], $enum_array );
    $enum_fields = $enum_array[1];
    return( $enum_fields );
}
function ValidationWord($name) {
    $name = trim($name);

    // Não pode estar vazio
    if ($name === '') {
        return false;
    }
    // Só permite letras (com acentos), números e espaços
    if (!preg_match('/^[\p{L}0-9 ]+$/u', $name)) {
        return false;
    }
    // Tem de conter pelo menos UM caractere alfanumérico ASCII (A-Z, a-z, 0-9)
    // Isto impede escrever apenas acentos como "áéíó" ou "ççç"
    if (!preg_match('/[A-Za-z0-9]/', $name)) {
        return false;
    }
    return true;
}

?>
