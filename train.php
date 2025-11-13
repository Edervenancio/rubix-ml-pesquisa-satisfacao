<?php

require_once __DIR__ . '/vendor/autoload.php';

use Rubix\ML\Classifiers\KNearestNeighbors;
use Rubix\ML\Kernels\Distance\Minkowski;
use Rubix\ML\Extractors\CSV;
use Rubix\ML\Transformers\{TextNormalizer, WordCountVectorizer, TfIdfTransformer};
use Rubix\ML\Pipeline;
use Rubix\ML\Persisters\Filesystem;
use Rubix\ML\Serializers\Native;

define('_DIR_', __DIR__);

echo "Iniciando treinamento do modelo...\n\n";

$extractor = new CSV(_DIR_ . '/satisfacao.csv', true);
$dataset = \Rubix\ML\Datasets\Labeled::fromIterator($extractor);

$samples = [];
$labels = [];

foreach ($dataset as $sample) {
    $samples[] = [$sample[2]];
    $labels[] = $sample[3];
}

$dataset = new \Rubix\ML\Datasets\Labeled($samples, $labels);

echo "Dataset: " . $dataset->numSamples() . " amostras\n";
echo "Classes: " . implode(', ', $dataset->possibleOutcomes()) . "\n\n";

$pipeline = new Pipeline(
    [
        new TextNormalizer(),
        new WordCountVectorizer(10000, 2, 0.5),
        new TfIdfTransformer(),
    ],
    new KNearestNeighbors(5, false, new Minkowski(2.0))
);

echo "Treinando modelo...\n";
$pipeline->train($dataset);
echo "Modelo treinado com sucesso!\n\n";

$persister = new Filesystem(_DIR_ . '/modelo_sentimento.rbx');
$serializer = new Native();

try {
    $persister->save($serializer->serialize($pipeline));
    echo "Modelo salvo!\n";
    echo "Treinamento concluído.\n";
} catch (Exception $e) {
    echo "Erro ao salvar: " . $e->getMessage();
}
?>