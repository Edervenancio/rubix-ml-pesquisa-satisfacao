<?php
require 'vendor/autoload.php';

$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sentimentosCorrigidos = $_POST['sentimento_corrigido'] ?? [];
$idsTreinar = $_POST['treinar'] ?? [];

$totalAtualizados = 0;
$feedbacksParaTreinar = [];

foreach ($sentimentosCorrigidos as $id => $novoSentimento) {
    $stmt = $pdo->prepare("SELECT id, texto, sentimento FROM pesquisa_satisfacao WHERE id = ?");
    $stmt->execute([$id]);
    $feedback = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$feedback) continue;

    $sentimentoFinal = $novoSentimento ?: $feedback['sentimento'];

    $update = $pdo->prepare("UPDATE pesquisa_satisfacao SET revisado = 1, sentimento = :sentimento WHERE id = :id");
    $update->execute([':sentimento' => $sentimentoFinal, ':id' => $id]);

    $totalAtualizados++;

    if (in_array($id, $idsTreinar)) {
        $feedbacksParaTreinar[] = [
            'texto' => $feedback['texto'],
            'sentimento' => $sentimentoFinal
        ];
    }
}

$totalTreinados = count($feedbacksParaTreinar);

if ($totalTreinados > 0) {
    $csvHandle = fopen(__DIR__ . '/satisfacao.csv', 'a');
    foreach ($feedbacksParaTreinar as $fb) {
        fputcsv($csvHandle, [0, '', $fb['texto'], $fb['sentimento']]);
    }
    fclose($csvHandle);
    
    exec('php ' . __DIR__ . '/train.php 2>&1', $output, $returnCode);
    
    if ($returnCode === 0) {
        echo json_encode([
            'status' => 'success',
            'atualizados' => $totalAtualizados,
            'treinados' => $totalTreinados,
            'mensagem' => "$totalAtualizados atualizados | Modelo retreinado com $totalTreinados exemplos"
        ]);
    } else {
        echo json_encode([
            'status' => 'warning',
            'atualizados' => $totalAtualizados,
            'treinados' => $totalTreinados,
            'mensagem' => "$totalAtualizados atualizados | Erro ao retreinar"
        ]);
    }
} else {
    echo json_encode([
        'status' => 'success',
        'atualizados' => $totalAtualizados,
        'treinados' => 0,
        'mensagem' => "$totalAtualizados registros atualizados"
    ]);
}
