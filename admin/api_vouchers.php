<?php
$db = new PDO('sqlite:../database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tipo = $_GET['tipo'] ?? 'colaborador';
if (!in_array($tipo, ['colaborador', 'paciente', 'visitante'])) {
    $tipo = 'colaborador';
}

$sql = "
    SELECT vouchers.*, registros.nome, registros.cpf, registros.mac
    FROM vouchers
    LEFT JOIN registros ON vouchers.id = registros.voucher_id
    WHERE vouchers.tipo = :tipo
    ORDER BY vouchers.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([':tipo' => $tipo]);
$vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($vouchers);
?>
