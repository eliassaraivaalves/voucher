<?php
// db.php

try {
    // Banco SQLite no arquivo "database.sqlite" na raiz do projeto
    $db = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Cria as tabelas se não existirem, e adiciona coluna 'tipo' na tabela vouchers, se não existir
    $db->exec("
        CREATE TABLE IF NOT EXISTS vouchers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codigo TEXT UNIQUE,
            status TEXT DEFAULT 'livre' CHECK(status IN ('livre','usado')),
            tipo TEXT DEFAULT 'colaborador' CHECK(tipo IN ('colaborador', 'paciente', 'visitante'))
        );

        CREATE TABLE IF NOT EXISTS registros (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            cpf TEXT NOT NULL,
            mac TEXT NOT NULL DEFAULT '',
            voucher_id INTEGER NOT NULL,
            FOREIGN KEY (voucher_id) REFERENCES vouchers(id)
        );
    ");

    // Tenta adicionar coluna tipo caso não exista (em caso de banco antigo)
    try {
        $db->exec("ALTER TABLE vouchers ADD COLUMN tipo TEXT DEFAULT 'colaborador' CHECK(tipo IN ('colaborador', 'paciente', 'visitante'))");
    } catch (PDOException $e) {
        // Coluna já existe, ignora
    }

} catch (PDOException $e) {
    die("Erro no banco: " . $e->getMessage());
}

// Busca todos os vouchers com os registros (se usados), opcionalmente filtrando pelo tipo
function getVouchers($tipo = null) {
    global $db;
    $sql = "SELECT vouchers.*, registros.nome, registros.cpf, registros.mac 
            FROM vouchers 
            LEFT JOIN registros ON vouchers.id = registros.voucher_id";

    if ($tipo !== null) {
        $sql .= " WHERE vouchers.tipo = :tipo";
    }

    $sql .= " ORDER BY vouchers.id DESC";

    $stmt = $db->prepare($sql);
    if ($tipo !== null) {
        $stmt->execute([':tipo' => $tipo]);
    } else {
        $stmt->execute();
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Pega um voucher livre para reservar, filtrando pelo tipo (default 'colaborador')
function getVoucherLivre($tipo = 'colaborador') {
    global $db;
    $stmt = $db->prepare("SELECT * FROM vouchers WHERE status = 'livre' AND tipo = ? LIMIT 1");
    $stmt->execute([$tipo]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Reserva o voucher para um usuário
function reservarVoucher($voucherId, $nome, $cpf, $mac) {
    global $db;
    $db->beginTransaction();

    try {
        $stmt1 = $db->prepare("UPDATE vouchers SET status = 'usado' WHERE id = ?");
        $stmt1->execute([$voucherId]);

        $stmt2 = $db->prepare("INSERT INTO registros (nome, cpf, mac, voucher_id) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$nome, $cpf, $mac, $voucherId]);

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        throw $e;
    }
}
?>
