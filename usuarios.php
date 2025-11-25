<?php
include "banco.php";

$mensagem = "";

// Excluir usuário se solicitado
if (isset($_GET["excluir"])) {
    $id = (int)$_GET["excluir"];

    // Primeiro desvincula o servidor associado
    $stmtUnlink = $conn->prepare("UPDATE servidor SET usuario_idUsuario = NULL WHERE usuario_idUsuario = ?");
    $stmtUnlink->bind_param("i", $id);
    $stmtUnlink->execute();
    $stmtUnlink->close();

    // Agora exclui o usuário
    $sql = $conn->prepare("DELETE FROM usuario WHERE idUsuario = ?");
    $sql->bind_param("i", $id);
    if ($sql->execute()) {
        $mensagem = "<p style='color: green;'>✅ Usuário excluído com sucesso!</p>";
    } else {
        $mensagem = "<p style='color: red;'>❌ Erro ao excluir usuário.</p>";
    }
    $sql->close();
}

// Buscar todos os usuários junto com vínculo de servidor
$resultado = $conn->query("
    SELECT u.idUsuario, u.nome, u.email,
           CASE 
             WHEN s.usuario_idUsuario IS NOT NULL THEN 'servidor'
             ELSE u.tipo
           END AS tipo
    FROM usuario u
    LEFT JOIN servidor s ON u.idUsuario = s.usuario_idUsuario
    ORDER BY u.nome ASC
");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Usuários - EventIFFAR</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f4f4; display: flex; }
        .sidebar { width: 260px; background: #00301f; height: 100vh; padding-top: 20px; color: white; display: flex; flex-direction: column; align-items: center; border-right: 4px solid #007bff; }
        .logout-btn { width: 80%; padding: 10px; background: #00301f; color: white; border: 2px solid #00e089; border-radius: 10px; cursor: pointer; margin-bottom: 40px; font-size: 16px; }
        .menu-btn { width: 80%; padding: 10px; border-radius: 6px; margin-bottom: 15px; cursor: pointer; text-align: center; font-size: 15px; border: none; }
        .menu-btn.active { background: #00b468; color: white; }
        .menu-btn:not(.active) { background: white; color: #00301f; }
        .content { flex: 1; padding: 40px; }
        h1 { text-align: center; margin-bottom: 30px; font-size: 40px; font-weight: 500; }
        table { width: 80%; margin: auto; border-collapse: collapse; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: center; }
        th { background: #00301f; color: white; }
        .btn-excluir { padding: 6px 12px; background: #d9534f; color: white; border: none; border-radius: 6px; cursor: pointer; }
        .mensagem { text-align: center; margin-bottom: 20px; font-weight: bold; }
    </style>
</head>
<body>

<div class="sidebar">
    <button class="logout-btn" onclick="window.location.href='logout.php'">Sair</button>
    <button class="menu-btn" onclick="window.location.href='painelAdm.php'">Cadastrar Servidor</button>
    <button class="menu-btn" onclick="window.location.href='servidores.php'">Visualizar Servidores</button>
    <button class="menu-btn active">Visualizar Usuários</button>
</div>

<div class="content">
    <h1>Lista de Usuários</h1>
    <div class="mensagem"><?= $mensagem ?></div>

    <table>
        <tr>
            <th>Nome</th>
            <th>Email</th>
            <th>Tipo</th>
            <th>Ações</th>
        </tr>
        <?php if ($resultado->num_rows === 0): ?>
            <tr><td colspan="5" style="color:#888; text-align:center;">Nenhum usuário cadastrado.</td></tr>
        <?php else: ?>
            <?php while ($usuario = $resultado->fetch_assoc()) { ?>
                <tr>
                    <td><?= htmlspecialchars($usuario["nome"]) ?></td>
                    <td><?= htmlspecialchars($usuario["email"]) ?></td>
                    <td><?= $usuario["tipo"] ?></td>
                    <td>
                        <a href="usuarios.php?excluir=<?= $usuario["idUsuario"] ?>" onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
                            <button class="btn-excluir">Excluir</button>
                        </a>
                    </td>
                </tr>
            <?php } ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>