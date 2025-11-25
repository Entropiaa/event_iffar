<?php
include "banco.php";
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = $_POST["nome"];
    $cargo = $_POST["cargo"];
    $siape = $_POST["siape"];
    $email = strtolower($_POST["email"]);

    // Verifica se já existe um usuário com esse e-mail
    $sqlUsuario = "SELECT idUsuario FROM usuario WHERE email = ?";
    $stmtUsuario = $conn->prepare($sqlUsuario);
    $stmtUsuario->bind_param("s", $email);
    $stmtUsuario->execute();
    $resUsuario = $stmtUsuario->get_result();

    if ($resUsuario->num_rows === 0) {
        $mensagem = "<p style='color: red; text-align:center;'>❌ Este e-mail ainda não está cadastrado como usuário!</p>";
        $stmtUsuario->close();
    } else {
        $usuario = $resUsuario->fetch_assoc();
        $idUsuario = $usuario["idUsuario"];
        $stmtUsuario->close();

        // Verifica se já existe servidor com esse SIAPE ou e-mail
        $sqlCheck = "SELECT * FROM servidor WHERE SIAP = ? OR emailInstitucional = ?";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->bind_param("ss", $siape, $email);
        $stmtCheck->execute();
        $resultCheck = $stmtCheck->get_result();

        if ($resultCheck->num_rows > 0) {
            $mensagem = "<p style='color: red; text-align:center;'>❌ Já existe um servidor cadastrado com este SIAPE ou E-mail!</p>";
            $stmtCheck->close();
        } else {
            $stmtCheck->close();

            // Cadastra servidor vinculado ao usuário
            $sql = "INSERT INTO servidor (nomeCompleto, cargo, SIAP, emailInstitucional, usuario_idUsuario)
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $nome, $cargo, $siape, $email, $idUsuario);

            if ($stmt->execute()) {
                // Atualiza tipo do usuário para servidor
                $updateTipo = $conn->prepare("UPDATE usuario SET tipo='servidor' WHERE idUsuario=?");
                $updateTipo->bind_param("i", $idUsuario);
                $updateTipo->execute();
                $updateTipo->close();

                $mensagem = "<p style='color: green; text-align:center;'>✅ Servidor cadastrado e vinculado com sucesso!</p>";
                $_POST = [];
            } else {
                $mensagem = "<p style='color: red; text-align:center;'>Erro ao cadastrar: " . $conn->error . "</p>";
            }

            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Painel Administrador</title>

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
        text-align: center;
    }

    h1 {
        font-size: 40px;
        font-weight: 500;
        margin-bottom: 40px;
    }

    .form-card {
        width: 380px;
        margin: auto;
        padding: 25px;
        border: 2px solid #ccc;
        border-radius: 20px;
        text-align: left;
    }

    .form-card h2 {
        text-align: center;
        margin-bottom: 20px;
        font-size: 22px;
    }

    .form-card label {
        font-size: 15px;
    }

    .form-card input {
        width: 100%;
        padding: 8px;
        margin: 6px 0 15px 0;
        border: 1px solid #aaa;
        border-radius: 5px;
    }

    .submit-btn {
        width: 100%;
        padding: 10px;
        background: #1a1a1a;
        color: white;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-size: 15px;
    }
</style>

</head>
<body>

<div class="sidebar">
    <button class="logout-btn" onclick="window.location.href='logout.php'">Sair</button>

    <button class="menu-btn active">Cadastrar Servidor</button>
    <button class="menu-btn" onclick="window.location.href='servidores.php'">Visualizar Servidores</button>
    <button class="menu-btn" onclick="window.location.href='usuarios.php'">Visualizar Usuários</button>
</div>

<div class="content">
    <h1>Painel Administrador</h1>

    <?= $mensagem ?>

    <form method="POST">
        <div class="form-card">
            <h2>Cadastrar Servidor</h2>

            <label>Nome completo:</label>
            <input type="text" name="nome" required />

            <label>Cargo:</label>
            <input type="text" name="cargo" required />

            <label>SIAPE:</label>
            <input type="text" name="siape" required />

            <label>E-mail vinculado ao Servidor:</label>
            <input type="email" name="email" required />

            <button class="submit-btn" type="submit">Cadastrar</button>
        </div>
    </form>
</div>

</body>
</html>