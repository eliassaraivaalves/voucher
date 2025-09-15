<?php
require_once '../db.php';

$mensagem = '';
$erro = false;
$voucher = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cpf = trim($_POST['cpf'] ?? '');

    if ($nome === '' || $cpf === '') {
        $mensagem = "Preencha todos os campos obrigatórios!";
        $erro = true;
    } else {
        $palavras = array_filter(explode(' ', $nome), fn($p) => trim($p) !== '');
        if (count($palavras) < 2) {
            $mensagem = "Informe o nome completo (nome e sobrenome).";
            $erro = true;
        } elseif (!preg_match('/^\d{3}\.\d{3}\.\d{3}\-\d{2}$/', $cpf)) {
            $mensagem = "CPF inválido. Use o formato 000.000.000-00.";
            $erro = true;
        } else {
            // Busca voucher livre do tipo paciente
            $voucher = getVoucherLivre('paciente');
            if ($voucher) {
                try {
                    // Passa string vazia para mac para evitar erro NOT NULL
                    reservarVoucher($voucher['id'], $nome, $cpf, '');
                    $mensagem = "Seu voucher é: <strong>" . htmlspecialchars($voucher['codigo']) . "</strong>";
                    $erro = false;
                } catch (Exception $e) {
                    $mensagem = "Erro ao reservar voucher: " . $e->getMessage();
                    $erro = true;
                }
            } else {
                $mensagem = "Sem vouchers disponíveis no momento.";
                $erro = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" />
<title>Solicitar Voucher</title>
<style>
  body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(to right, #f0f2f5, #e2e6ea);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
  }

  .container {
    background: #fff;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 400px;
  }

  h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
  }

  input[type="text"] {
    width: 100%;
    padding: 12px;
    margin-bottom: 18px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 15px;
    box-sizing: border-box;
    transition: border-color 0.3s;
  }

  input[type="text"]:focus {
    border-color: #007bff;
    outline: none;
  }

  button {
    width: 100%;
    padding: 12px;
    background-color: #007bff;
    color: white;
    font-weight: bold;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s;
  }

  button:hover {
    background-color: #0056b3;
  }

  .mensagem {
    text-align: center;
    margin: 20px 0;
    font-size: 14px;
    font-weight: bold;
  }

  .erro { color: #dc3545; }
  .sucesso { color: #28a745; }
</style>
<script>
  function mascaraCPF(cpf){
      cpf = cpf.replace(/\D/g,"");
      cpf = cpf.replace(/(\d{3})(\d)/,"$1.$2");
      cpf = cpf.replace(/(\d{3})(\d)/,"$1.$2");
      cpf = cpf.replace(/(\d{3})(\d{1,2})$/,"$1-$2");
      return cpf;
  }

  window.addEventListener('DOMContentLoaded', () => {
      const inputCPF = document.querySelector('input[name="cpf"]');
      inputCPF.addEventListener('input', e => {
          e.target.value = mascaraCPF(e.target.value);
      });
  });
</script>
</head>
<body>
  <div class="container">
    <h2>Voucher - Paciente</h2>
    
    <?php if ($mensagem): ?>
      <div class="mensagem <?= $erro ? 'erro' : 'sucesso' ?>">
          <?= $mensagem ?>
      </div>
    <?php endif; ?>

    <?php if (!$voucher || $erro): ?>
      <form method="post" action="">
        <input type="text" name="nome" placeholder="Nome completo" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required />
        <input type="text" name="cpf" placeholder="CPF (000.000.000-00)" maxlength="14" value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>" required />
        <button type="submit">Solicitar Voucher</button>
      </form>
    <?php else: ?>
      <form method="get" action="">
        <button type="submit">Voltar</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
