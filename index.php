<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesquisa de Satisfação</title>
  <style>
    :root {
      --primary: #2563eb;
      --primary-dark: #1d4ed8;
      --primary-light: #dbeafe;
      --secondary: #10b981;
      --secondary-dark: #059669;
      --bg: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --bg-light: #f8fafc;
      --text: #1e293b;
      --text-light: #64748b;
      --border: #e2e8f0;
      --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
      --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 0;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.6;
    }

    .container {
      max-width: 700px;
      background: #fff;
      margin: 40px auto;
      padding: 0;
      border-radius: 24px;
      box-shadow: var(--shadow-lg);
      overflow: hidden;
      position: relative;
    }

    .header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: white;
      padding: 40px 50px;
      text-align: center;
      position: relative;
    }

    .header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
      opacity: 0.3;
    }

    .header h1 {
      margin: 0;
      font-size: 2.5rem;
      font-weight: 800;
      position: relative;
      z-index: 1;
    }

    .header .subtitle {
      margin: 12px 0 0 0;
      font-size: 1.1rem;
      opacity: 0.9;
      position: relative;
      z-index: 1;
    }

    .form-container {
      padding: 50px;
    }

    .form-group {
      margin-bottom: 30px;
    }

    label {
      display: block;
      margin-bottom: 12px;
      font-weight: 600;
      color: var(--text);
      font-size: 1rem;
    }

    input[type="text"],
    input[type="email"],
    textarea {
      width: 100%;
      padding: 16px 20px;
      border: 2px solid var(--border);
      border-radius: 12px;
      font-size: 1rem;
      transition: all 0.3s ease;
      background: #fff;
      font-family: inherit;
    }

    input:focus,
    textarea:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--primary-light);
      outline: none;
      transform: translateY(-1px);
    }

    textarea {
      resize: vertical;
      min-height: 120px;
      line-height: 1.6;
    }

    .checkbox-container {
      display: flex;
      align-items: flex-start;
      margin-bottom: 30px;
      background: var(--bg-light);
      border-radius: 12px;
      padding: 20px;
      border: 2px solid var(--border);
      transition: all 0.3s ease;
    }

    .checkbox-container:hover {
      border-color: var(--primary);
      background: #f0f9ff;
    }

    .checkbox-container input {
      margin-right: 16px;
      transform: scale(1.4);
      margin-top: 2px;
    }

    .checkbox-container label {
      margin: 0;
      font-weight: 500;
      color: var(--text);
      cursor: pointer;
      flex: 1;
    }

    .btn {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: #fff;
      border: none;
      padding: 18px 32px;
      font-size: 1.1rem;
      border-radius: 12px;
      cursor: pointer;
      width: 100%;
      font-weight: 700;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s;
    }

    .btn:hover::before {
      left: 100%;
    }

    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
    }

    .btn:active {
      transform: translateY(0);
    }

    .disabled {
      background: #f1f5f9;
      color: #94a3b8;
      cursor: not-allowed;
      opacity: 0.6;
    }

    .success-message {
      display: none;
      margin-top: 20px;
      background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
      border: 2px solid var(--secondary);
      padding: 20px;
      border-radius: 12px;
      color: var(--secondary-dark);
      text-align: center;
      font-weight: 600;
      animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .footer {
      text-align: center;
      margin-top: 40px;
      padding-top: 30px;
      border-top: 1px solid var(--border);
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
    }

    .link:hover {
      background: var(--primary);
      color: white;
      transform: translateY(-2px);
    }

    #consultaSection {
      display: none;
    }

    .loading {
      display: none;
      text-align: center;
      margin-top: 20px;
    }

    .spinner {
      border: 3px solid var(--border);
      border-top: 3px solid var(--primary);
      border-radius: 50%;
      width: 30px;
      height: 30px;
      animation: spin 1s linear infinite;
      margin: 0 auto 10px;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    @media (max-width: 768px) {
      .container {
        margin: 20px;
        border-radius: 16px;
      }
      
      .header {
        padding: 30px 30px;
      }
      
      .header h1 {
        font-size: 2rem;
      }
      
      .form-container {
        padding: 30px;
      }
      
      .checkbox-container {
        flex-direction: column;
        align-items: flex-start;
      }
      
      .checkbox-container input {
        margin-bottom: 10px;
        margin-right: 0;
      }
    }
  </style>
</head>
<body>

  <div class="container" id="formSection">
    <div class="header">
      <h1>Pesquisa de Satisfação</h1>
      <p class="subtitle">Conte-nos como foi seu atendimento ou envie uma sugestão</p>
    </div>

    <div class="form-container">
      <form id="feedbackForm">
        <div class="form-group">
          <label for="texto">Sua mensagem:</label>
          <textarea id="texto" required placeholder="Ex: O atendimento foi ótimo, resolveram tudo rapidamente."></textarea>
        </div>


        <button type="submit" class="btn">Enviar resposta</button>

        <div class="loading" id="loading">
          <div class="spinner"></div>
          <p>Processando sua mensagem...</p>
        </div>

        <div class="success-message" id="msgSucesso">
          ✅ Obrigado! Sua resposta foi registrada com sucesso.
        </div>
      </form>

    </div>
  </div>


  <script>
    const form = document.getElementById('feedbackForm');
    const msg = document.getElementById('msgSucesso');

    // envio real
    form.addEventListener('submit', async e => {
      e.preventDefault();

      const texto = document.getElementById('texto').value.trim();
      const loading = document.getElementById('loading');
      const submitBtn = form.querySelector('.btn');

      if (!texto) return alert('Por favor, preencha o campo de mensagem.');

      // Mostrar loading
      loading.style.display = 'block';
      submitBtn.disabled = true;
      submitBtn.style.opacity = '0.6';

      const formData = new FormData();
      formData.append('texto', texto);
      formData.append('quer_retorno', 0);
      formData.append('id_pessoa', '0');
      formData.append('email', '');

      try {
        const res = await fetch('predict.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();

        // Esconder loading
        loading.style.display = 'none';
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';

        if (data.status === 'ok') {
          const sentimentoEmoji = data.sentimento === 'positivo' ? '😊' : 
                                 data.sentimento === 'negativo' ? '😔' : '😐';
          msg.innerHTML = `${sentimentoEmoji} Obrigado! Seu feedback foi registrado.`;
          msg.style.display = 'block';
          form.reset();
          setTimeout(() => msg.style.display = 'none', 5000);
        } else {
          alert('Ocorreu um erro ao enviar. Tente novamente.');
        }
      } catch (err) {
        console.error(err);
        loading.style.display = 'none';
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        alert('Falha ao conectar com o servidor.');
      }
    });
  </script>

</body>
</html>
