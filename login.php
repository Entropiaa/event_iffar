<?php
session_start();
require_once "banco.php";
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $senha = trim($_POST["senha"]);

    if (empty($email) || empty($senha)) {
        $erro = "Preencha todos os campos.";
    } else {
        $sql = $conn->prepare("SELECT idUsuario, nome, senha, tipo FROM usuario WHERE email = ?");
        $sql->bind_param("s", $email);
        $sql->execute();
        $resultado = $sql->get_result();

        if ($resultado->num_rows > 0) {
            $usuario = $resultado->fetch_assoc();

            if (password_verify($senha, $usuario["senha"])) {
                $_SESSION["idUsuario"] = $usuario["idUsuario"];
                $_SESSION["nome"] = $usuario["nome"];
                $_SESSION["usuario"] = $usuario["idUsuario"]; // ✅ agora guarda o ID

                // Verifica vínculo na tabela servidor
                $sqlServ = $conn->prepare("SELECT idServidor FROM servidor WHERE usuario_idUsuario = ?");
                $sqlServ->bind_param("i", $usuario["idUsuario"]);
                $sqlServ->execute();
                $resServ = $sqlServ->get_result();

                if ($resServ->num_rows > 0) {
                    $linhaServ = $resServ->fetch_assoc();
                    $_SESSION["idServidor"] = $linhaServ["idServidor"];

                    $_SESSION["tipo"] = "servidor";
                    header("Location: painelServidor.php");
                    exit;
                }

                if ($usuario["tipo"] === "admin") {
                    $_SESSION["tipo"] = "admin";
                    header("Location: admin.php");
                    exit;
                }

                $_SESSION["tipo"] = "participante";
                header("Location: index.php");
                exit;
            } else {
                $erro = "Senha incorreta.";
            }
        } else {
            $erro = "Usuário não encontrado.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - EventIFFAR</title>
    <style>
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
        .container { display: flex; height: 100vh; }
        .left { flex: 1; background: #052B22; color: white; display: flex; justify-content: center; align-items: center; }
        .logo { width: 350px; }
        .right { flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .titulo { font-size: 40px; }
        .form { width: 70%; display: flex; flex-direction: column; }
        .form label { margin-top: 15px; }
        .form input { padding: 12px; margin-top: 5px; border: 1px solid #aaa; border-radius: 6px; }
        .btn { margin-top: 20px; padding: 12px; border: none; background: #000; color: white; font-size: 16px; border-radius: 6px; cursor: pointer; }
        .erro { margin-top: 10px; color: red; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <div class="left">
        <img src="imagemSistema/logo1.png" class="logo">
    </div>
    <div class="right">
        <h1 class="titulo">Acesse sua Conta</h1>
        <?php if (!empty($erro)) echo "<div class='erro'>$erro</div>"; ?>
        <form method="POST" class="form">
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Senha</label>
            <input type="password" name="senha" required>
            <button type="submit" class="btn">Entrar</button>
        </form>
    </div>
</div>
</body>
</html>