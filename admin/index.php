<?php
// admin/index.php
$db = new PDO('sqlite:../database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Garante que a coluna 'tipo' existe
try {
    $db->exec("ALTER TABLE vouchers ADD COLUMN tipo TEXT DEFAULT 'colaborador'");
} catch (PDOException $e) {
    // já existe
}

// Determina o tipo da aba atual
$tipo = $_GET['tipo'] ?? 'colaborador';
if (!in_array($tipo, ['colaborador', 'paciente'])) {
    $tipo = 'colaborador';
}

// Exclusão individual
if (isset($_GET['excluir']) && is_numeric($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $db->prepare("DELETE FROM registros WHERE voucher_id = ?")->execute([$id]);
    $db->prepare("DELETE FROM vouchers WHERE id = ?")->execute([$id]);
    header("Location: index.php?tipo=$tipo");
    exit;
}

// Exclusão em massa
if (isset($_POST['excluir_todos']) && isset($_POST['tipo'])) {
    $tipoExcluir = $_POST['tipo'];
    if (!in_array($tipoExcluir, ['colaborador', 'paciente'])) $tipoExcluir = 'colaborador';

    $db->exec("DELETE FROM registros WHERE voucher_id IN (SELECT id FROM vouchers WHERE tipo = '$tipoExcluir')");
    $db->exec("DELETE FROM vouchers WHERE tipo = '$tipoExcluir'");

    header("Location: index.php?tipo=$tipoExcluir");
    exit;
}

// Importação
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['txtfile'], $_POST['tipovoucher'])) {
    $file = $_FILES['txtfile']['tmp_name'];
    $tipoUpload = $_POST['tipovoucher'];

    if (!in_array($tipoUpload, ['colaborador', 'paciente'])) {
        $mensagem = "Tipo inválido.";
    } elseif (is_uploaded_file($file)) {
        $handle = fopen($file, 'r');
        if ($handle) {
            $importados = 0;
            while (($linha = fgets($handle)) !== false) {
                $codigo = trim($linha);
                if ($codigo === '') continue;

                try {
                    $stmt = $db->prepare("INSERT INTO vouchers (codigo, status, tipo) VALUES (?, 'livre', ?)");
                    $stmt->execute([$codigo, $tipoUpload]);
                    $importados++;
                } catch (PDOException $e) {
                    continue;
                }
            }
            fclose($handle);
            $mensagem = "Importação concluída! Vouchers importados: $importados";
        } else {
            $mensagem = "Não foi possível abrir o arquivo.";
        }
    } else {
        $mensagem = "Erro no upload do arquivo.";
    }
}

// Filtro
$filtro = trim($_GET['filtro'] ?? '');
$temFiltro = ($filtro !== '');

// Busca
$sql = "
    SELECT vouchers.*, registros.nome, registros.cpf, registros.mac
    FROM vouchers
    LEFT JOIN registros ON vouchers.id = registros.voucher_id
    WHERE vouchers.tipo = :tipo
";
if ($temFiltro) {
    $sql .= " AND (registros.nome LIKE :filtro OR registros.cpf LIKE :filtro OR registros.mac LIKE :filtro)";
}
$sql .= " ORDER BY vouchers.id DESC";

$stmt = $db->prepare($sql);
$params = [':tipo' => $tipo];
if ($temFiltro) $params[':filtro'] = "%$filtro%";
$stmt->execute($params);
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($vouchers);
$usados = count(array_filter($vouchers, fn($v) => $v['status'] === 'usado'));
$livres = $total - $usados;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <title>Painel de Vouchers - <?= ucfirst($tipo) ?></title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background:#f4f6f8;
      margin:0; 
      padding:20px;
      font-size: 14px;
    }
    .container {
      max-width: 1000px;
      margin: auto;
      background: #fff;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    h1 {
      text-align:center;
      color:#333;
      font-size: 22px;
      margin-bottom: 20px;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    form.upload-form, form.busca-form {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    input[type="file"], input[type="text"], select {
      padding: 6px 10px;
      font-size: 13px;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    input[type="text"] { width: 190px; }
    button {
      padding: 8px 14px;
      font-weight: bold;
      background: #007BFF;
      border:none;
      color:#fff;
      cursor:pointer;
      border-radius: 5px;
      font-size: 14px;
    }
    button:hover {
      background: #0056b3;
    }
    .btn-excluir {
      background-color: red;
    }
    .mensagem {
      text-align:center;
      margin-bottom: 20px;
      font-weight: bold;
      color: green;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }
    th, td {
      padding: 10px;
      border-bottom: 1px solid #ddd;
      text-align: left;
    }
    th {
      background-color: #007BFF;
      color: #fff;
    }
    tr.livre {
      background-color: #ddffdd;
    }
    tr.usado {
      background-color: #ffdddd;
    }
    .info {
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      font-weight: bold;
      margin-bottom: 10px;
    }
    .info div {
      padding: 2px 10px;
    }
    .nav-tabs {
      display: flex;
      justify-content: center;
      margin-bottom: 20px;
      gap: 10px;
    }
    .nav-tabs a {
      padding: 8px 16px;
      background-color: #007BFF;
      color: white;
      text-decoration: none;
      border-radius: 5px;
      font-weight: bold;
    }
    .nav-tabs a.active {
      background-color: #0056b3;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Painel de Vouchers - <?= ucfirst($tipo) ?></h1>

    <div class="nav-tabs">
      <a href="index.php?tipo=colaborador" class="<?= $tipo === 'colaborador' ? 'active' : '' ?>">Colaboradores</a>
      <a href="index.php?tipo=paciente" class="<?= $tipo === 'paciente' ? 'active' : '' ?>">Pacientes</a>
    </div>

    <?php if ($mensagem): ?>
      <div class="mensagem"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <div class="top-bar">
      <form class="upload-form" method="post" enctype="multipart/form-data">
        <input type="file" name="txtfile" accept=".txt" required>
        <select name="tipovoucher" required>
          <option value="colaborador" <?= $tipo === 'colaborador' ? 'selected' : '' ?>>Colaborador</option>
          <option value="paciente" <?= $tipo === 'paciente' ? 'selected' : '' ?>>Paciente</option>
        </select>
        <button type="submit">Importar TXT</button>
      </form>

      <form class="busca-form" method="get">
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
        <input type="text" name="filtro" placeholder="Nome, CPF ou MAC" value="<?= htmlspecialchars($filtro) ?>">
        <button type="submit">Buscar</button>
        <button type="button" onclick="window.location.href='index.php?tipo=<?= $tipo ?>'">Limpar</button>
      </form>

      <form method="post" onsubmit="return confirm('Tem certeza que deseja excluir todos os vouchers?');">
        <input type="hidden" name="tipo" value="<?= $tipo ?>">
        <button type="submit" name="excluir_todos" class="btn-excluir">Excluir todos os vouchers</button>
      </form>
    </div>

    <div class="info">
      <div>Total: <span id="total-count"><?= $total ?></span></div>
      <div style="color: green;">Livres: <span id="livres-count"><?= $livres ?></span></div>
      <div style="color: red;">Usados: <span id="usados-count"><?= $usados ?></span></div>
    </div>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Código</th>
          <th>Status</th>
          <th>Nome</th>
          <th>CPF</th>
          <th>MAC</th>
          <th>Ação</th>
        </tr>
      </thead>
      <tbody id="voucher-list">
        <?php foreach ($vouchers as $v): ?>
          <tr class="<?= $v['status'] === 'usado' ? 'usado' : 'livre' ?>">
            <td><?= $v['id'] ?></td>
            <td><?= htmlspecialchars($v['codigo']) ?></td>
            <td><?= ucfirst($v['status']) ?></td>
            <td><?= htmlspecialchars($v['nome'] ?? '') ?></td>
            <td><?= htmlspecialchars($v['cpf'] ?? '') ?></td>
            <td><?= htmlspecialchars($v['mac'] ?? '') ?></td>
            <td>
              <a href="?excluir=<?= $v['id'] ?>&tipo=<?= $tipo ?>" onclick="return confirm('Excluir este voucher?')">
                <button class="btn-excluir">Excluir</button>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <script>
    const temFiltro = <?= $temFiltro ? 'true' : 'false' ?>;

    if (!temFiltro) {
      setInterval(atualizarVouchers, 10000);
      atualizarVouchers();
    }

    async function atualizarVouchers() {
      try {
        const response = await fetch('api_vouchers.php?tipo=<?= $tipo ?>');
        const vouchers = await response.json();

        const tbody = document.getElementById('voucher-list');
        tbody.innerHTML = '';

        vouchers.forEach(v => {
          const tr = document.createElement('tr');
          tr.className = v.status === 'usado' ? 'usado' : 'livre';

          tr.innerHTML = `
            <td>${v.id}</td>
            <td>${escapeHtml(v.codigo)}</td>
            <td>${capitalize(v.status)}</td>
            <td>${escapeHtml(v.nome || '')}</td>
            <td>${escapeHtml(v.cpf || '')}</td>
            <td>${escapeHtml(v.mac || '')}</td>
            <td>
              <a href="?excluir=${v.id}&tipo=<?= $tipo ?>" onclick="return confirm('Excluir este voucher?')">
                <button class="btn-excluir">Excluir</button>
              </a>
            </td>
          `;
          tbody.appendChild(tr);
        });

        document.getElementById('total-count').textContent = vouchers.length;
        const usados = vouchers.filter(v => v.status === 'usado').length;
        document.getElementById('usados-count').textContent = usados;
        document.getElementById('livres-count').textContent = vouchers.length - usados;
      } catch (e) {
        console.error('Erro ao atualizar vouchers:', e);
      }
    }

    function escapeHtml(text) {
      return text.replace(/[&<>"']/g, function(m) {
        return {
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m];
      });
    }

    function capitalize(str) {
      return str.charAt(0).toUpperCase() + str.slice(1);
    }
  </script>
</body>
</html>
