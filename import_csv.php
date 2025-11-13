<?php
$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");

$handle = fopen("satisfacao.csv", "r");
fgetcsv($handle);

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    [$idPessoa, $email, $texto, $sentimento] = $data;
    $stmt = $pdo->prepare("INSERT INTO pesquisa_satisfacao (id_pessoa, email, texto, sentimento) VALUES (?, ?, ?, ?)");
    $stmt->execute([$idPessoa, $email, $texto, $sentimento]);
}

fclose($handle);
echo "Importação concluída!";
