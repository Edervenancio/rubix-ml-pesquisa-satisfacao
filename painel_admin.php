<?php
require 'vendor/autoload.php';

$pdo = new PDO("mysql:host=localhost;dbname=pesquisa_satisfacao;charset=utf8", "root", "1234");

// ======= Filtros =======
$revisado = isset($_GET['revisado']) ? (int)$_GET['revisado'] : null;
$sentimento = $_GET['sentimento'] ?? '';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 10;

$where = [];
$params = [];

if ($revisado !== null && ($revisado === 0 || $revisado === 1)) {
  $where[] = "revisado = :revisado";
  $params[':revisado'] = $revisado;
}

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

$sql = "SELECT id, email, texto, sentimento, confiabilidade, data_resposta, revisado
        FROM pesquisa_satisfacao";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY data_resposta DESC LIMIT " . $limite;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel de Satisfação</title>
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
    font-family: "Segoe UI", Roboto, Arial, sans-serif;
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
  .chips{
    display:flex; gap:10px; flex-wrap:wrap;
  }
  .chip{
    display:inline-flex; align-items:center; gap:8px; padding:10px 16px;
    border:2px solid var(--line); border-radius:999px; background:var(--bg-light); color:var(--text);
    transition: all 0.2s ease; cursor: pointer;
  }
  .chip:hover{ border-color: var(--primary); background: var(--primary-light); }
  .chip input{ transform: scale(1.2); }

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

  select.inline{ 
    min-width:140px; 
    border:2px solid var(--line); 
    border-radius:8px; 
    padding:8px 12px;
    background:var(--bg-light);
    transition: all 0.2s ease;
  }
  select.inline:focus{
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-light);
  }

  .train-check{
    display:flex; justify-content:center; align-items:center;
  }
  .train-check input{
    width:20px; height:20px;
    transform: scale(1.2);
  }

  .footer-actions{
    display:flex; justify-content:flex-end; gap:12px; padding:20px;
    border-top:1px solid var(--line);
    background:var(--bg-light); border-radius:0 0 16px 16px;
  }

  .msg{
    display:none; text-align:center; margin:16px 20px; font-weight:700;
    color:var(--secondary-dark); background:linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); 
    border:2px solid var(--secondary); padding:16px; border-radius:12px;
    animation: slideIn 0.3s ease;
  }

  @keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Barra de Confiabilidade */
  .confidence-bar {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 100px;
  }

  .confidence-value {
    font-weight: 700;
    font-size: 0.85rem;
    text-align: center;
  }

  .confidence-value.high { color: var(--pos); }
  .confidence-value.medium { color: #f59e0b; }
  .confidence-value.low { color: var(--neg); }

  .confidence-bar-bg {
    width: 100%;
    height: 6px;
    background: #e5e7eb;
    border-radius: 3px;
    overflow: hidden;
  }

  .confidence-bar-fill {
    height: 100%;
    border-radius: 3px;
    transition: width 0.3s ease;
  }

  .confidence-bar-fill.high { background: linear-gradient(90deg, var(--pos), #22c55e); }
  .confidence-bar-fill.medium { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
  .confidence-bar-fill.low { background: linear-gradient(90deg, var(--neg), #ef4444); }

  /* Loading Overlay - Popup Centralizado */
  .loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.75);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.2s ease;
  }
  
  .loading-overlay.active {
    display: flex;
  }
  
  .loading-popup {
    background: white;
    padding: 50px 70px;
    border-radius: 20px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    text-align: center;
    animation: scaleIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    max-width: 90%;
  }
  
  .loading-spinner {
    width: 70px;
    height: 70px;
    border: 7px solid var(--primary-light);
    border-top-color: var(--primary);
    border-radius: 50%;
    margin: 0 auto 24px;
    animation: spin 1s linear infinite;
  }
  
  .loading-text {
    font-size: 24px;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 8px;
  }
  
  .loading-subtext {
    font-size: 15px;
    color: var(--text-light);
    line-height: 1.4;
  }
  
  @keyframes spin {
    to { transform: rotate(360deg); }
  }
  
  @keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }
  
  @keyframes scaleIn {
    from { transform: scale(0.8); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
  }
</style>
</head>
<body>

<header>
  <div class="hero">
    <h1><span class="brand-dot"></span>Painel de Análise de Satisfação</h1>
  </div>
  <form method="GET" class="filters">
    <div class="field" style="min-width:260px">
      <label>Revisão</label>
      <div class="chips">
        <label class="chip">
          <input type="checkbox" name="revisado" value="0" <?= $revisado === 0 ? 'checked' : '' ?>>
          Somente não revisados
        </label>
        <label class="chip">
          <input type="checkbox" name="revisado" value="1" <?= $revisado === 1 ? 'checked' : '' ?>>
          Somente revisados
        </label>
      </div>
    </div>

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
      <label>Registros</label>
      <select name="limite">
        <option value="5" <?= $limite === 5 ? 'selected' : '' ?>>5 registros</option>
        <option value="10" <?= $limite === 10 ? 'selected' : '' ?>>10 registros</option>
        <option value="20" <?= $limite === 20 ? 'selected' : '' ?>>20 registros</option>
      </select>
    </div>

    <div class="field">
      <button type="submit" class="btn">Filtrar</button>
    </div>
  </form>
</header>

<div class="wrap">
  <!-- Estatísticas de Confiabilidade -->
  <div class="card" style="margin-bottom: 20px;">
    <div style="padding: 20px; border-bottom: 1px solid var(--line);">
      <h3 style="margin: 0; color: var(--primary); display: flex; align-items: center; gap: 10px;">
        📊 Estatísticas de Confiabilidade da IA
      </h3>
    </div>
    <div id="confiabilidadeStats" style="padding: 20px; text-align: center;">
      <div class="spinner" style="margin: 20px auto;"></div>
      <p>Carregando estatísticas...</p>
    </div>
  </div>

  <div class="card">
    <?php if (empty($feedbacks)): ?>
      <div style="padding:24px; color:var(--muted); text-align:center;">
        Nenhum feedback encontrado com esses filtros.
      </div>
    <?php else: ?>
      <form id="formFeedbacks">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="min-width:70px">ID</th>
                <th style="min-width:140px">Data</th>
                <th>Texto</th>
                <th style="min-width:160px">Sentimento IA</th>
                <th style="min-width:120px">Confiabilidade</th>
                <th style="min-width:170px">Corrigir</th>
                <th style="min-width:120px; text-align:center">Treinar IA?</th>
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
                    <span class="badge <?= $badge ?>"><span class="dot"></span><?= htmlspecialchars($f['sentimento'] ?? 'desconhecido') ?></span>
                  </td>
                  <td>
                    <?php 
                    $conf = $f['confiabilidade'] ?? 0;
                    $confClass = $conf >= 80 ? 'high' : ($conf >= 60 ? 'medium' : 'low');
                    ?>
                    <div class="confidence-bar">
                      <div class="confidence-value <?= $confClass ?>">
                        <?= number_format($conf, 1) ?>%
                      </div>
                      <div class="confidence-bar-bg">
                        <div class="confidence-bar-fill <?= $confClass ?>" style="width: <?= $conf ?>%"></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <select class="inline" name="sentimento_corrigido[<?= $f['id'] ?>]">
                      <option value="">-- manter --</option>
                      <option value="positivo">positivo</option>
                      <option value="neutro">neutro</option>
                      <option value="negativo">negativo</option>
                    </select>
                  </td>
                  <td class="train-check">
                    <input type="checkbox" name="treinar[]" value="<?= $f['id'] ?>">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="footer-actions">
          <button type="submit" class="btn">Salvar Alterações</button>
        </div>
        <div class="msg" id="msgSucesso">Alterações salvas com sucesso ✅</div>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Loading Popup -->
<div class="loading-overlay" id="loadingOverlay">
  <div class="loading-popup">
    <div class="loading-spinner"></div>
    <div class="loading-text">Treinando IA...</div>
    <div class="loading-subtext">Aguarde enquanto o modelo é retreinado</div>
  </div>
</div>

<script>
// Carregar estatísticas de confiabilidade
async function carregarEstatisticas() {
  try {
    const res = await fetch('estatisticas_confiabilidade.php');
    const stats = await res.json();
    
    const statsDiv = document.getElementById('confiabilidadeStats');
    statsDiv.innerHTML = `
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
        <div class="stat-card">
          <div class="stat-number">${stats.total_feedbacks}</div>
          <div class="stat-label">Total de Feedbacks</div>
        </div>
        <div class="stat-card">
          <div class="stat-number" style="color: var(--primary);">${stats.media_confiabilidade}%</div>
          <div class="stat-label">Conf. Média</div>
        </div>
        <div class="stat-card">
          <div class="stat-number" style="color: var(--pos);">${stats.distribuicao.alta}</div>
          <div class="stat-label">Alta Confiabilidade</div>
        </div>
        <div class="stat-card">
          <div class="stat-number" style="color: #f59e0b;">${stats.distribuicao.media}</div>
          <div class="stat-label">Média Confiabilidade</div>
        </div>
        <div class="stat-card">
          <div class="stat-number" style="color: var(--neg);">${stats.distribuicao.baixa}</div>
          <div class="stat-label">Baixa Confiabilidade</div>
        </div>
        <div class="stat-card">
          <div class="stat-number" style="color: var(--secondary);">${stats.precisao_real}%</div>
          <div class="stat-label">Precisão Real</div>
        </div>
      </div>
      <div style="background: var(--bg-light); padding: 15px; border-radius: 8px; border-left: 4px solid var(--primary);">
        <strong>📈 Precisão Real:</strong> ${stats.precisao_real}% dos feedbacks revisados foram classificados corretamente pela IA.
        <br><small style="color: var(--text-light);">Baseado nos últimos 30 dias (${stats.feedbacks_recentes} feedbacks) - Apenas registros ID ≥ 10000</small>
      </div>
    `;
  } catch (error) {
    document.getElementById('confiabilidadeStats').innerHTML = `
      <div style="color: var(--neg); padding: 20px;">
        ❌ Erro ao carregar estatísticas
      </div>
    `;
  }
}

// Carregar estatísticas ao carregar a página
document.addEventListener('DOMContentLoaded', carregarEstatisticas);

document.getElementById('formFeedbacks')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  
  // Verificar se há checkboxes marcados para treinar
  const checkboxesTreinar = e.target.querySelectorAll('input[name="treinar[]"]:checked');
  const temTreinamento = checkboxesTreinar.length > 0;
  
  const btn = e.target.querySelector('.btn');
  const loadingOverlay = document.getElementById('loadingOverlay');
  const msgSucesso = document.getElementById('msgSucesso');
  
  btn.disabled = true;
  btn.style.opacity = '.85';
  
  // Mostrar loading apenas se houver treinamento
  if (temTreinamento) {
    loadingOverlay.classList.add('active');
  }
  
  const formData = new FormData(e.target);
  
  try {
    const res = await fetch('salvar_feedbacks.php', { method: 'POST', body: formData });
    const data = await res.json();
    
    // Esconder loading
    loadingOverlay.classList.remove('active');
    
    // Mostrar mensagem
    msgSucesso.textContent = data.mensagem;
    msgSucesso.style.display = 'block';
    
    // Recarregar página após 2 segundos
    setTimeout(() => location.reload(), 2000);
  } catch (error) {
    loadingOverlay.classList.remove('active');
    alert('Erro ao salvar alterações: ' + error.message);
    btn.disabled = false;
    btn.style.opacity = '1';
  }
});

</script>

</body>
</html>
