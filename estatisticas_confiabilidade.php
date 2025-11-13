<?php
require 'vendor/autoload.php';

// Sim, há uma senha de db fake aqui!
$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        AVG(confiabilidade) as media_confiabilidade,
        MIN(confiabilidade) as min_confiabilidade,
        MAX(confiabilidade) as max_confiabilidade,
        SUM(CASE WHEN confiabilidade >= 80 THEN 1 ELSE 0 END) as alta_confiabilidade,
        SUM(CASE WHEN confiabilidade >= 60 AND confiabilidade < 80 THEN 1 ELSE 0 END) as media_confiabilidade_count,
        SUM(CASE WHEN confiabilidade < 60 THEN 1 ELSE 0 END) as baixa_confiabilidade,
        SUM(CASE WHEN revisado = 1 THEN 1 ELSE 0 END) as revisados
    FROM pesquisa_satisfacao 
    WHERE confiabilidade IS NOT NULL AND id >= 10000
");
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_recentes,
        SUM(CASE WHEN revisado = 1 THEN 1 ELSE 0 END) as revisados_recentes,
        AVG(confiabilidade) as media_confiabilidade_recentes
    FROM pesquisa_satisfacao 
    WHERE data_resposta >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    AND confiabilidade IS NOT NULL
    AND id >= 10000
");
$stmt->execute();
$statsRecentes = $stmt->fetch(PDO::FETCH_ASSOC);

$precisaoReal = 0;
if ($statsRecentes['revisados_recentes'] > 0) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as acertos
        FROM pesquisa_satisfacao 
        WHERE revisado = 1 
        AND data_resposta >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND confiabilidade IS NOT NULL
        AND id >= 10000
    ");
    $stmt->execute();
    $acertos = $stmt->fetch(PDO::FETCH_ASSOC)['acertos'];
    $precisaoReal = ($acertos / $statsRecentes['revisados_recentes']) * 100;
}

header('Content-Type: application/json');
echo json_encode([
    'total_feedbacks' => (int)$stats['total'],
    'media_confiabilidade' => round($stats['media_confiabilidade'], 1),
    'min_confiabilidade' => round($stats['min_confiabilidade'], 1),
    'max_confiabilidade' => round($stats['max_confiabilidade'], 1),
    'distribuicao' => [
        'alta' => (int)$stats['alta_confiabilidade'],
        'media' => (int)$stats['media_confiabilidade_count'],
        'baixa' => (int)$stats['baixa_confiabilidade']
    ],
    'revisados' => (int)$stats['revisados'],
    'precisao_real' => round($precisaoReal, 1),
    'feedbacks_recentes' => (int)$statsRecentes['total_recentes'],
    'media_recentes' => round($statsRecentes['media_confiabilidade_recentes'], 1)
]);
?>
