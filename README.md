# Sistema de Análise de Satisfação

Aplicação web para coleta e análise automática de feedbacks usando machine learning em PHP.

## Índice

- [Sobre o Projeto](#sobre-o-projeto)
- [Tecnologias](#tecnologias)
- [Arquitetura](#arquitetura)
- [Como Funciona](#como-funciona)
- [Instalação](#instalação)
- [Uso](#uso)
- [Estrutura](#estrutura)
- [Treinamento](#treinamento)
- [Métricas](#métricas)

---

## Sobre o Projeto

Este sistema analisa automaticamente feedbacks de clientes e os classifica em três categorias:

- **Positivo** - Experiências favoráveis
- **Neutro** - Comentários imparciais
- **Negativo** - Relatos de insatisfação

O sistema utiliza machine learning para fazer essas classificações com uma taxa de confiança que varia de 35% a 92%, dependendo da clareza do texto.

### Principais Recursos

- Classificação automática via machine learning
- Cálculo de confiabilidade baseado em múltiplos fatores
- Painel administrativo para revisão
- Retreinamento do modelo com feedbacks corrigidos
- Estatísticas de desempenho em tempo real
- Interface responsiva e intuitiva

---

## Tecnologias

**Backend:**
- PHP 7.4+
- MySQL
- Rubix ML 3.0
- Composer

**Frontend:**
- HTML5, CSS3
- JavaScript
- Fetch API

**Machine Learning:**
- K-Nearest Neighbors (classificador)
- TF-IDF (ponderação de palavras)
- WordCountVectorizer (vetorização de texto)
- TextNormalizer (normalização)

---

## Arquitetura

O sistema funciona em quatro etapas:

**1. Coleta de Feedback**
- Usuário preenche formulário (index.php)
- Texto é enviado para análise (predict.php)
- Sistema classifica e calcula confiabilidade
- Dados salvos no banco

**2. Revisão**
- Administrador acessa painel (painel_admin.php)
- Revisa classificações automáticas
- Corrige quando necessário
- Marca feedbacks para retreinamento

**3. Retreinamento**
- Sistema processa correções (salvar_feedbacks.php)
- Adiciona exemplos ao dataset
- Retreina modelo completo (train.php)
- Salva novo modelo

**4. Melhoria Contínua**
- Modelo atualizado
- Próximas classificações mais precisas
- Ciclo se repete

---

## Como Funciona

### Algoritmo de Classificação

O sistema usa **K-Nearest Neighbors** (k-NN), que funciona assim:

1. Transforma o texto em números (vetorização)
2. Compara com exemplos já conhecidos
3. Encontra os 5 textos mais parecidos
4. Vota pela classificação mais comum

### Processamento do Texto

O texto passa por três etapas antes da classificação:

**1. Normalização**
- Converte para minúsculas
- Remove acentos
- Padroniza o formato

**2. Vetorização**
- Conta frequência de cada palavra
- Cria um vocabulário com as 10mil palavras mais comuns
- Transforma texto em números

**3. Ponderação TF-IDF**
- Dá mais peso para palavras raras e importantes
- Reduz peso de palavras muito comuns
- Gera o vetor final para classificação

**Exemplo:**
```
"Atendimento PÉSSIMO!"
    ↓
"atendimento pessimo"
    ↓
[0.31, 1.89, 0.45, ...]
    ↓
NEGATIVO (baseado em textos similares)
```

---

## Instalação

### Requisitos

- PHP 7.4+
- MySQL 5.7+
- Composer
- Servidor web (Apache/Nginx)

### Passos

**1. Baixe e instale dependências**
```bash
git clone https://github.com/Edervenancio/rubix-ml-pesquisa-satisfacao.git
cd pesquisa-satisfacao
composer install
```

**2. Configure o banco**

```sql
CREATE DATABASE pesquisa_satisfacao;
USE pesquisa_satisfacao;

-- Tabela principal
CREATE TABLE pesquisa_satisfacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_pessoa VARCHAR(50),
    email VARCHAR(100),
    texto TEXT NOT NULL,
    sentimento VARCHAR(20) NOT NULL,
    confiabilidade DECIMAL(5,2),
    data_resposta DATETIME DEFAULT CURRENT_TIMESTAMP,
    revisado TINYINT(1) DEFAULT 0
);

-- Tabela de treinamento (histórico)
CREATE TABLE treinamento_feedbacks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_feedback INT,
    texto TEXT NOT NULL,
    sentimento VARCHAR(20) NOT NULL,
    data_inclusao DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

**3. Configure credenciais**

Edite os arquivos PHP e ajuste as credenciais do banco:
```php
$pdo = new PDO(
    "mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8",
    "seu_usuario",
    "sua_senha"
);
```

**4. Treine o modelo**
```bash
php train.php
```

**5. Acesse**
- Formulário: `http://localhost/pesquisa-satisfacao/index.php`
- Admin: `http://localhost/pesquisa-satisfacao/painel_admin.php`

---

## Uso

### Coleta de Feedback

1. Usuário acessa `index.php`
2. Digita o feedback
3. Sistema classifica automaticamente
4. Mostra resultado (positivo/neutro/negativo)

### Revisão (Administrador)

1. Acesse `painel_admin.php`
2. Revise classificações automáticas
3. Corrija se necessário
4. Marque "Treinar IA?" nos erros
5. Salve alterações
6. Sistema retreina automaticamente

### Estatísticas

O painel mostra:
- Total de feedbacks
- Confiabilidade média
- Distribuição por categoria
- Precisão do modelo

---

## Estrutura

```
├── index.php                    # Formulário público
├── predict.php                  # Análise e classificação
├── painel_admin.php            # Painel administrativo
├── salvar_feedbacks.php        # Processa correções
├── train.php                   # Treina/retreina modelo
├── satisfacao.csv              # Dataset
├── modelo_sentimento.rbx       # Modelo treinado
└── vendor/                     # Dependências
```

---

## Confiabilidade

O sistema calcula um índice de confiança para cada classificação (35-92%) baseado em:

- Tipo de sentimento (polar vs neutro)
- Tamanho do texto (mais palavras = mais confiança)
- Palavras-chave fortes (ex: excelente, péssimo)
- Histórico de acertos do modelo
- Pequena variação aleatória

## Treinamento

Quando você marca feedbacks para treinar:

1. Sistema coleta todos os marcados
2. Adiciona ao dataset (CSV)
3. Retreina o modelo do zero
4. Salva novo modelo
5. Próximas classificações já usam o modelo atualizado

O retreinamento é feito em lote para evitar sobrescrever dados.

---

## Métricas

### Dataset Inicial
- 10.000 exemplos
- 30% negativos, 30% neutros, 40% positivos
- Bem balanceado

### Acurácia Esperada
- Textos simples: 85-95%
- Textos complexos: 70-80%
- Melhora com treinamento contínuo

### Precisão Real
Calculada automaticamente no painel:
- Feedbacks corretos / Total revisado × 100%
- Atualizada em tempo real

---

## Problemas Comuns

**Modelo não encontrado**
```bash
php train.php
```

**Classificações erradas**
- Corrija 10-20 feedbacks no painel
- Marque todos para treinar
- Salve alterações

**Popup não aparece**
- Limpe cache (Ctrl+F5)
- Verifique console (F12)
- Confirme que marcou "Treinar IA?"

**Banco não conecta**
- Verifique credenciais
- Confirme que MySQL está rodando

---

## Referências

- [Rubix ML - Documentação](https://docs.rubixml.com/)
- [K-Nearest Neighbors](https://docs.rubixml.com/latest/classifiers/k-nearest-neighbors.html)
- [Exemplo Oficial de Sentiment Analysis](https://github.com/RubixML/Sentiment)

## Limitações

- Treinamento síncrono (5-15 segundos)
- Dataset em CSV (não ideal para grandes volumes)
- Confiabilidade é heurística, não probabilidade real

## Melhorias Futuras

- Treinamento assíncrono (filas)
- Armazenamento em banco ao invés de CSV
- Cache de predições
- Métricas mais detalhadas (precision, recall, F1)

---

Sistema desenvolvido com PHP e Rubix ML.

