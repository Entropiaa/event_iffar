<?php
require_once "banco.php";

$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $idDel = intval($_POST['idservidor'] ?? 0);

    if ($idDel > 0) {
        // Desvincula o usuário associado
        $stmtUnlink = $conn->prepare("UPDATE servidor SET usuario_idUsuario = NULL WHERE idServidor = ?");
        $stmtUnlink->bind_param("i", $idDel);
        $stmtUnlink->execute();
        $stmtUnlink->close();

        // Exclui o servidor
        $stmtDel = $conn->prepare("DELETE FROM servidor WHERE idServidor = ?");
        $stmtDel->bind_param("i", $idDel);

        if ($stmtDel->execute()) {
            // Verifica se a tabela está vazia
            $res = $conn->query("SELECT COUNT(*) AS total FROM servidor");
            $row = $res->fetch_assoc();
            if ($row["total"] == 0) {
                $conn->query("ALTER TABLE servidor AUTO_INCREMENT = 1");
            }

            $mensagem = "<p style='color:green; text-align:center;'>✅ Servidor excluído com sucesso!</p>";
        } else {
            $mensagem = "<p style='color:red; text-align:center;'>❌ Erro ao excluir: " . htmlspecialchars($stmtDel->error) . "</p>";
        }

        $stmtDel->close();
    } else {
        $mensagem = "<p style='color:red; text-align:center;'>❌ ID inválido para exclusão.</p>";
    }
}

// Buscar todos os servidores
$stmt = $conn->prepare("SELECT idServidor, nomeCompleto, cargo, SIAP, emailInstitucional FROM servidor ORDER BY nomeCompleto ASC");
$stmt->execute();
$result = $stmt->get_result();
$servidores = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Visualizar Servidores</title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: white;
        display: flex;
    }

    .sidebar {
        width: 260px;
        background: #00301f;
        height: 100vh;
        padding-top: 20px;
        color: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        border-right: 4px solid #007bff;
    }

    .logout-btn {
        width: 80%;
        padding: 10px;
        background: #00301f;
        color: white;
        border: 2px solid #00e089;
        border-radius: 10px;
        cursor: pointer;
        margin-bottom: 40px;
        font-size: 16px;
    }

    .menu-btn {
        width: 80%;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 15px;
        cursor: pointer;
        text-align: center;
        font-size: 15px;
        border: none;
    }

    .menu-btn.active {
        background: #00b468;
        color: white;
    }

    .menu-btn:not(.active) {
        background: white;
        color: #00301f;
    }

    .content {
        flex: 1;
        padding: 40px;
    }

    h1 {
        font-size: 40px;
        font-weight: 500;
        margin-bottom: 20px;
        text-align: center;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        box-shadow: 0 0 0 1px #ddd;
    }

    th, td {
        padding: 12px 14px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }

    th {
        background: #f4f6f8;
        font-weight: 600;
    }

    .actions {
        display: flex;
        gap: 8px;
    }

    .btn {
        padding: 8px 12px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    .btn-edit {
        background: #007bff;
        color: white;
    }

    .btn-delete {
        background: #d9534f;
        color: white;
    }

    .mensagem {
        text-align: center;
        margin-bottom: 20px;
        font-weight: bold;
    }
</style>

<script>
function confirmarExcluir(id, nome) {
    if (confirm('Deseja realmente excluir o servidor: ' + nome + ' ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = window.location.href;

        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="idservidor" value="${id}">
        `;

        document.body.appendChild(form);
        form.submit();
    }
}
</script>

</head>
<body>

<div class="sidebar">
    <button class="logout-btn" onclick="window.location.href='logout.php'">Sair</button>
    <button class="menu-btn" onclick="window.location.href='painelAdm.php'">Cadastrar Servidor</button>
    <button class="menu-btn active" onclick="window.location.href='servidores.php'">Visualizar Servidores</button>
    <button class="menu-btn" onclick="window.location.href='usuarios.php'">Visualizar Usuários</button>
</div>

<div class="content">
    <h1>Servidores Cadastrados</h1>

    <div class="mensagem"><?= $mensagem ?></div>

    <table>
        <thead>
            <tr>
                <th>Nome completo</th>
                <th>Cargo</th>
                <th>SIAP</th>
                <th>E-mail institucional</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($servidores) === 0): ?>
            <tr>
                <td colspan="6" style="text-align:center; color:#888;">Nenhum servidor cadastrado.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($servidores as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['nomeCompleto']) ?></td>
                    <td><?= htmlspecialchars($s['cargo']) ?></td>
                    <td><?= htmlspecialchars($s['SIAP']) ?></td>
                    <td><?= htmlspecialchars($s['emailInstitucional']) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-edit" href="editar_servidor.php?id=<?= (int)$s['idServidor'] ?>">Editar</a>
                            <button class="btn btn-delete"
                                    onclick="confirmarExcluir(<?= (int)$s['idServidor'] ?>, '<?= addslashes($s['nomeCompleto']) ?>')">
                                Excluir
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>