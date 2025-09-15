<?php
require_once '../db.php';

$mensagem = '';
$erro = false;
$voucher = null;

function formatMac($mac) {
    // Remove tudo que não é hexadecimal
    $mac = preg_replace('/[^a-fA-F0-9]/', '', $mac);
    // Coloca ":" a cada 2 caracteres
    return strtoupper(implode(':', str_split($mac, 2)));
}

// Verifica se MAC já foi usado (case insensitive)
function macUsado($mac) {
    global $db;
    $macFormatado = formatMac($mac);
    $stmt = $db->prepare("SELECT COUNT(*) FROM registros WHERE UPPER(mac) = ?");
    $stmt->execute([strtoupper($macFormatado)]);
    return $stmt->fetchColumn() > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cpf = trim($_POST['cpf'] ?? '');
    $mac = trim($_POST['mac'] ?? '');

    if ($nome === '' || $cpf === '' || $mac === '') {
        $mensagem = "Preencha todos os campos!";
        $erro = true;
    } else {
        // Valida nome completo (2 ou mais palavras)
        $palavras = array_filter(explode(' ', $nome), fn($p) => trim($p) !== '');
        if (count($palavras) < 2) {
            $mensagem = "Informe o nome completo (pelo menos nome e sobrenome).";
            $erro = true;
        } else {
            // Valida CPF formato básico (ex: 000.000.000-00)
            if (!preg_match('/^\d{3}\.\d{3}\.\d{3}\-\d{2}$/', $cpf)) {
                $mensagem = "CPF inválido. Use o formato 000.000.000-00";
                $erro = true;
            } else {
                // Formata e valida MAC
                $macFormatado = formatMac($mac);
                if (!preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $macFormatado)) {
                    $mensagem = "MAC inválido. Use o formato 00:11:22:33:44:55";
                    $erro = true;
                } else {
                    // Checa se MAC já usado
                    if (macUsado($macFormatado)) {
                        $mensagem = "Este MAC já foi utilizado para solicitar voucher.";
                        $erro = true;
                    } else {
                        // Tudo ok, tenta reservar voucher
                        $voucher = getVoucherLivre();
                        if ($voucher) {
                            try {
                                reservarVoucher($voucher['id'], $nome, $cpf, $macFormatado);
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
  body { font-family: Arial; background: #f0f0f0; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0;}
  .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.2); width: 350px; }
  h2 { text-align: center; margin-bottom: 20px; }
  input[type=text] { width: 100%; padding: 8px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc; font-size: 14px; }
  button { width: 100%; padding: 10px; background-color: #007bff; color: white; font-weight: bold; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
  .mensagem { margin: 15px 0; text-align: center; font-weight: bold; font-size: 14px; }
  .erro { color: red; }
  .sucesso { color: green; }
</style>
<script>
// Função para aplicar máscara no CPF
function mascaraCPF(cpf){
    cpf = cpf.replace(/\D/g,"");
    cpf = cpf.replace(/(\d{3})(\d)/,"$1.$2");
    cpf = cpf.replace(/(\d{3})(\d)/,"$1.$2");
    cpf = cpf.replace(/(\d{3})(\d{1,2})$/,"$1-$2");
    return cpf;
}

// Função para aplicar máscara no MAC
function mascaraMAC(mac){
    mac = mac.replace(/[^a-fA-F0-9]/g,"").toUpperCase();
    let res = '';
    for(let i=0; i < mac.length; i++){
        if(i > 0 && i%2 == 0) res += ':';
        res += mac[i];
    }
    return res;
}

window.addEventListener('DOMContentLoaded', () => {
    const inputCPF = document.querySelector('input[name="cpf"]');
    const inputMAC = document.querySelector('input[name="mac"]');

    inputCPF.addEventListener('input', e => {
        e.target.value = mascaraCPF(e.target.value);
    });

    inputMAC.addEventListener('input', e => {
        e.target.value = mascaraMAC(e.target.value);
    });
});
</script>
</head>
<body>
  <div class="container">
    <h2>Voucher - Colaborador</h2>
    <?php if ($mensagem): ?>
        <div class="mensagem <?= $erro ? 'erro' : 'sucesso' ?>">
            <?= $mensagem ?>
        </div>
    <?php endif; ?>

    <?php if (!$voucher || $erro): ?>
      <form method="post" action="">
        <input type="text" name="nome" placeholder="Nome completo (ex: João Silva)" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required />
        <input type="text" name="cpf" placeholder="CPF (ex: 123.456.789-00)" value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>" maxlength="14" required />
        <input type="text" name="mac" placeholder="MAC (ex: 00:11:22:33:44:55)" value="<?= htmlspecialchars($_POST['mac'] ?? '') ?>" maxlength="17" required />
        <button type="submit">Solicitar Voucher</button>
      </form>
    <?php else: ?>
      <form method="get" action="">
        <button type="submit">Voltar ao formulário</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
