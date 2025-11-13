<?php
require 'vendor/autoload.php';

$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ======= Filtros =======
$sentimento = $_GET['sentimento'] ?? '';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

$where = [];
$params = [];

if ($sentimento) {
  $where[] = "sentimento = :sentimento";
  $params[':sentimento'] = $sentimento;
}

if ($data_inicio) {
  $where[] = "DATE(data_resposta) >= :data_inicio";
  $params[':data_inicio'] = $data_inicio;
}

if ($data_fim) {
  $where[] = "DATE(data_resposta) <= :data_fim";
  $params[':data_fim'] = $data_fim;
}

$sql = "SELECT id, email, texto, sentimento, data_resposta, revisado
        FROM pesquisa_satisfacao";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY data_resposta DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consulta de Feedbacks</title>
<style>
  :root{
    --primary:#2563eb;
    --primary-dark:#1d4ed8;
    --primary-light:#dbeafe;
    --secondary:#10b981;
    --secondary-dark:#059669;
    --text:#1e293b;
    --text-light:#64748b;
    --muted:#6b7280;
    --line:#e2e8f0;
    --bg:#f8fafc;
    --bg-light:#ffffff;
    --pos:#16a34a;
    --neu:#64748b;
    --neg:#dc2626;
    --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  }

  *{box-sizing:border-box}
  body{
    margin:0; background:var(--bg); color:var(--text);
    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    line-height: 1.6;
  }

  header{
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    position:sticky; top:0; z-index:5;
    box-shadow: var(--shadow);
  }
  .hero{
    max-width:1200px; margin:0 auto; padding:24px 20px;
    display:flex; align-items:center; justify-content:space-between; gap:16px;
  }
  .hero h1{
    margin:0; font-size: clamp(20px, 3vw, 24px); font-weight:800; color:white;
    display:flex; align-items:center; gap:12px;
  }
  .brand-dot{
    width:12px; height:12px; border-radius:50%; background:white;
    box-shadow: 0 0 0 4px rgba(255,255,255,.2);
  }

  /* Filtros */
  .filters{
    max-width:1200px; margin:0 auto; padding:20px;
    display:flex; flex-wrap:wrap; gap:16px 20px; align-items:flex-end;
    background:var(--bg-light); border-bottom:1px solid var(--line);
    box-shadow: var(--shadow);
  }
  .field{
    display:flex; flex-direction:column; gap:6px;
  }
  .field label{
    font-size:.9rem; color:#374151; font-weight:600;
  }

  select, input[type="date"]{
    background:var(--bg-light); color:var(--text); border:2px solid var(--line);
    border-radius:10px; padding:12px 16px; min-width:160px;
    outline:none; transition: all 0.2s ease; font-weight:500;
  }
  select:focus, input[type="date"]:focus{ 
    border-color: var(--primary); 
    box-shadow: 0 0 0 3px var(--primary-light);
  }

  .btn{
    border:none; cursor:pointer; padding:12px 20px; border-radius:10px; font-weight:700;
    color:#fff; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    transition: all 0.2s ease; position: relative; overflow: hidden;
  }
  .btn:hover{ 
    transform: translateY(-2px); 
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
  }
  .btn:active{ transform: translateY(0); }

  /* Card + tabela */
  .wrap{ max-width:1200px; margin:24px auto; padding:0 20px; }
  .card{
    background:var(--bg-light); border:1px solid var(--line); border-radius:16px;
    box-shadow: var(--shadow-lg); overflow: hidden;
  }
  .table-wrap{ overflow:auto; border-radius:16px }
  table{ width:100%; border-collapse: separate; border-spacing:0 }
  thead th{
    position:sticky; top:0; z-index:2;
    background:linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color:white; font-size:.9rem; text-transform:uppercase; letter-spacing:.5px;
    border-bottom:2px solid var(--primary-dark); padding:16px 12px; text-align:left;
    font-weight:700;
  }
  tbody td{
    padding:16px 12px; border-bottom:1px solid var(--line); vertical-align:top;
    transition: background-color 0.2s ease;
  }
  tbody tr:nth-child(odd){ background:#f8fafc }
  tbody tr:hover{ background:var(--primary-light); }

  .text{
    line-height:1.5; white-space: pre-wrap; word-break: break-word;
  }

  /* Badges */
  .badge{
    display:inline-flex; align-items:center; gap:8px; padding:8px 12px;
    border-radius:999px; font-weight:700; font-size:.85rem; border:2px solid transparent;
    transition: all 0.2s ease;
  }
  .dot{ width:8px; height:8px; border-radius:50% }
  .badge.pos{ color:#065f46; background:linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-color:#a7f3d0 }
  .badge.pos .dot{ background:var(--pos) }
  .badge.neu{ color:#1f2937; background:linear-gradient(135deg, #eef2f7 0%, #e2e8f0 100%); border-color:#cfd8e3 }
  .badge.neu .dot{ background:var(--neu) }
  .badge.neg{ color:#7f1d1d; background:linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-color:#fecaca }
  .badge.neg .dot{ background:var(--neg) }
  .badge.unk{ color:#7c2d12; background:linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-color:#fde68a }

  .footer{
    text-align: center;
    margin-top: 40px;
    padding: 30px;
  }

  .link {
    color: var(--primary);
    cursor: pointer;
    text-decoration: none;
    font-weight: 600;
    padding: 12px 24px;
    border: 2px solid var(--primary);
    border-radius: 8px;
    display: inline-block;
    transition: all 0.3s ease;
    margin: 0 10px;
  }

  .link:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
  }

  .stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
  }

  .stat-card {
    background: var(--bg-light);
    padding: 20px;
    border-radius: 12px;
    box-shadow: var(--shadow);
    text-align: center;
  }

  .stat-number {
    font-size: 2rem;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 5px;
  }

  .stat-label {
    color: var(--text-light);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  @media (max-width: 768px) {
    .filters {
      flex-direction: column;
      align-items: stretch;
    }
    
    .hero {
      flex-direction: column;
      text-align: center;
    }
    
    .stats {
      grid-template-columns: 1fr;
    }
  }
</style>
</head>
<body>

<header>
  <div class="hero">
    <h1><span class="brand-dot"></span>Consulta de Feedbacks</h1>
  </div>
  <form method="GET" class="filters">
    <div class="field">
      <label>Sentimento</label>
      <select name="sentimento">
        <option value="">Todos</option>
        <option value="positivo" <?= $sentimento === 'positivo' ? 'selected' : '' ?>>Positivos</option>
        <option value="neutro"   <?= $sentimento === 'neutro'   ? 'selected' : '' ?>>Neutros</option>
        <option value="negativo" <?= $sentimento === 'negativo' ? 'selected' : '' ?>>Negativos</option>
      </select>
    </div>

    <div class="field">
      <label>De</label>
      <input type="date" name="data_inicio" value="<?= htmlspecialchars($data_inicio) ?>">
    </div>

    <div class="field">
      <label>Até</label>
      <input type="date" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>">
    </div>

    <div class="field">
      <button type="submit" class="btn">Filtrar</button>
    </div>
  </form>
</header>

<div class="wrap">
  <?php
  // Calcular estatísticas
  $total = count($feedbacks);
  $positivos = count(array_filter($feedbacks, fn($f) => $f['sentimento'] === 'positivo'));
  $negativos = count(array_filter($feedbacks, fn($f) => $f['sentimento'] === 'negativo'));
  $neutros = count(array_filter($feedbacks, fn($f) => $f['sentimento'] === 'neutro'));
  ?>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-number"><?= $total ?></div>
      <div class="stat-label">Total de Feedbacks</div>
    </div>
    <div class="stat-card">
      <div class="stat-number" style="color: var(--pos)"><?= $positivos ?></div>
      <div class="stat-label">Positivos</div>
    </div>
    <div class="stat-card">
      <div class="stat-number" style="color: var(--neu)"><?= $neutros ?></div>
      <div class="stat-label">Neutros</div>
    </div>
    <div class="stat-card">
      <div class="stat-number" style="color: var(--neg)"><?= $negativos ?></div>
      <div class="stat-label">Negativos</div>
    </div>
  </div>

  <div class="card">
    <?php if (empty($feedbacks)): ?>
      <div style="padding:40px; color:var(--muted); text-align:center;">
        <h3>Nenhum feedback encontrado</h3>
        <p>Não há feedbacks que correspondam aos filtros selecionados.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="min-width:70px">ID</th>
              <th style="min-width:140px">Data</th>
              <th>Texto</th>
              <th style="min-width:160px">Sentimento</th>
              <th style="min-width:120px">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($feedbacks as $f):
              $sent = trim(strtolower($f['sentimento'] ?? ''));
              $badge = 'unk';
              if ($sent === 'positivo') $badge = 'pos';
              elseif ($sent === 'neutro') $badge = 'neu';
              elseif ($sent === 'negativo') $badge = 'neg';
            ?>
              <tr>
                <td>#<?= htmlspecialchars($f['id']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($f['data_resposta'])) ?></td>
                <td class="text"><?= nl2br(htmlspecialchars($f['texto'])) ?></td>
                <td>
                  <span class="badge <?= $badge ?>">
                    <span class="dot"></span>
                    <?= htmlspecialchars($f['sentimento'] ?? 'desconhecido') ?>
                  </span>
                </td>
                <td>
                  <?php if ($f['revisado']): ?>
                    <span style="color: var(--secondary); font-weight: 600;">✓ Revisado</span>
                  <?php else: ?>
                    <span style="color: var(--muted);">Pendente</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="footer">
  <a href="index.php" class="link">Voltar para Pesquisa</a>
  <a href="painel_admin.php" class="link">Painel Administrativo</a>
</div>

</body>
</html>

