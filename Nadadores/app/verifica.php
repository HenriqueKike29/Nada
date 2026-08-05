<?php
require 'include/db_connect.php';
require 'include/session.php';

if ($_SERVER["REQUEST_METHOD"]=="POST"){
    $name = $_POST['name'];
    $password = $_POST['password'];
    $ad = $conn->query("SELECT Nome, Pass from adminteste where Nome ='admin'");
    if ($user = $conn->query("SELECT Pass, Cargo, Nome, UtilizadorID from gestores_utilizadores where Nome = '$name'")){
        $row = $user->fetch_assoc();
        $min = $ad->fetch_assoc();

        if ($name == $min['Nome'] && $password == $min['Pass']){
                $id = 0;
                $nome = $min['Nome'];
                $tipo = 3;
                $estilo = 0;
                $data_procura = 0;
                $ut ="";
                $cis = "";
                iniciar_sessao($id, $nome, $tipo, $estilo, $data_procura, $ut, $cis);
                header("location:admin/dashboard.php");
                exit();
        }

        else if ($row['Pass'] == $password){
            $id  = $row['UtilizadorID'];
            $nome = $row ['Nome'];

            if ($row['Cargo'] == 1){
                $tipo = 1;
                iniciar_sessao($id, $nome, $tipo);
                header("location:utilizadores/main_utilizadores.php");
                exit();
            }
            else if ($row['Cargo'] == 2){
                $tipo = 2;
                iniciar_sessao($id, $nome, $tipo);
                header("location:gestores/main_gestores.php");
                exit();
            }
        }
        else{
            echo "<script>alert('Pass errada')";
            header("location:index.php");
        }
    }
}
else {
    echo "<script>alert('a')";
    header("location:index.php");
}
?>