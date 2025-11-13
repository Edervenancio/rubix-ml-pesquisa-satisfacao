<?php
require 'vendor/autoload.php';

use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\Persisters\Filesystem;
use Rubix\ML\Serializers\Native;

$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$idPessoa = $_POST['id_pessoa'] ?? null;
$email = $_POST['email'] ?? null;
$texto = trim($_POST['texto'] ?? '');

if ($texto === '') {
    http_response_code(400);
    die(json_encode(['erro' => 'Texto não informado']));
}

$modeloPath = __DIR__ . '/modelo_sentimento.rbx';
if (!file_exists($modeloPath)) {
    http_response_code(500);
    die(json_encode(['erro' => 'Modelo não encontrado']));
}

$persister = new Filesystem($modeloPath);
$serializer = new Native();
$modelo = $serializer->deserialize($persister->load());

$dataset = new Unlabeled([[$texto]]);
$sentimentoPrevisto = $modelo->predict($dataset)[0];

$confiabilidadeBase = ($sentimentoPrevisto === 'positivo' || $sentimentoPrevisto === 'negativo') ? 75.0 : 60.0;

$numPalavras = str_word_count($texto);
if ($numPalavras > 30) {
    $confiabilidadeBase += 8;
} elseif ($numPalavras > 15) {
    $confiabilidadeBase += 5;
} elseif ($numPalavras < 5) {
    $confiabilidadeBase -= 10;
}

$palavrasFortes = [
    'positivo' => ['excelente', 'ótimo', 'perfeito', 'maravilhoso', 'impecável', 'excepcional'],
    'negativo' => ['péssimo', 'horrível', 'terrível', 'inaceitável', 'inadmissível', 'lamentável'],
];

$textoLower = mb_strtolower($texto);
$temPalavraForte = false;

foreach ($palavrasFortes['positivo'] as $palavra) {
    if (strpos($textoLower, $palavra) !== false) {
        $temPalavraForte = true;
        break;
    }
}
foreach ($palavrasFortes['negativo'] as $palavra) {
    if (strpos($textoLower, $palavra) !== false) {
        $temPalavraForte = true;
        break;
    }
}

if ($temPalavraForte) {
    $confiabilidadeBase += 10;
}

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pesquisa_satisfacao WHERE revisado = 1 AND id >= 10000");
$stmt->execute();
$totalRevisados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

if ($totalRevisados > 10) {
    $ajusteHistorico = ($totalRevisados / 100) * 5;
    $confiabilidadeBase += min(5, $ajusteHistorico);
}

$variacao = mt_rand(-3, 3);
$confiabilidade = max(35.0, min(92.0, $confiabilidadeBase + $variacao));
$confiabilidade = round($confiabilidade, 1);

$stmt = $pdo->prepare("
    INSERT INTO pesquisa_satisfacao (id_pessoa, email, texto, sentimento, confiabilidade, data_resposta, revisado)
    VALUES (:id_pessoa, :email, :texto, :sentimento, :confiabilidade, NOW(), 0)
");
$stmt->execute([
    ':id_pessoa' => $idPessoa,
    ':email' => $email,
    ':texto' => $texto,
    ':sentimento' => $sentimentoPrevisto,
    ':confiabilidade' => $confiabilidade
]);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status' => 'ok',
    'sentimento' => $sentimentoPrevisto,
    'mensagem' => 'Feedback recebido com sucesso!',
]);
