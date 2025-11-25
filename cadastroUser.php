<?php
require_once "banco.php";
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = isset($_POST["nome"]) ? trim($_POST["nome"]) : "";
    $cpf = isset($_POST["cpf"]) ? trim($_POST["cpf"]) : "";
    $email = isset($_POST["email"]) ? strtolower(trim($_POST["email"])) : "";
    $senha = isset($_POST["senha"]) ? trim($_POST["senha"]) : "";
    $confirma = isset($_POST["confirma"]) ? trim($_POST["confirma"]) : "";

    function validarCPF($cpf) {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) return false;
        return true;
    }

    if (empty($nome)) {
        $erro = "O nome é obrigatório.";
    } elseif (empty($cpf)) {
        $erro = "O CPF é obrigatório.";
    } elseif (!validarCPF($cpf)) {
        $erro = "CPF inválido.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Formato de e-mail inválido.";
    } elseif ($senha !== $confirma) {
        $erro = "As senhas não coincidem.";
    } else {
        $checkEmail = $conn->prepare("SELECT idUsuario FROM usuario WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $resultadoEmail = $checkEmail->get_result();

        $checkCpf = $conn->prepare("SELECT idUsuario FROM usuario WHERE cpf = ?");
        $checkCpf->bind_param("s", $cpf);
        $checkCpf->execute();
        $resultadoCpf = $checkCpf->get_result();

        if ($resultadoEmail->num_rows > 0) {
            $erro = "Este e-mail já está cadastrado.";
        } elseif ($resultadoCpf->num_rows > 0) {
            $erro = "Este CPF já está cadastrado.";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $sql = $conn->prepare("INSERT INTO usuario (nome, cpf, email, senha, tipo) VALUES (?, ?, ?, ?, 'participante')");
            $sql->bind_param("ssss", $nome, $cpf, $email, $hash);

            if ($sql->execute()) {
                $idUsuario = $sql->insert_id;

                // Se for admin
                if ($email === "admin@gmail.com") {
                    $update = $conn->prepare("UPDATE usuario SET tipo='admin' WHERE idUsuario=?");
                    $update->bind_param("i", $idUsuario);
                    $update->execute();
                }

                // Verifica se já existe vínculo na tabela servidor
                $verifica = $conn->prepare("SELECT idServidor FROM servidor WHERE LOWER(emailInstitucional) = ?");
                $verifica->bind_param("s", $email);
                $verifica->execute();
                $resultado = $verifica->get_result();

                if ($resultado->num_rows > 0) {
                    $linha = $resultado->fetch_assoc();

                    // Atualiza tipo do usuário
                    $updateTipo = $conn->prepare("UPDATE usuario SET tipo='servidor' WHERE idUsuario=?");
                    $updateTipo->bind_param("i", $idUsuario);
                    $updateTipo->execute();

                    // Vincula usuário ao servidor
                    $updateVinculo = $conn->prepare("UPDATE servidor SET usuario_idUsuario=? WHERE idServidor=?");
                    $updateVinculo->bind_param("ii", $idUsuario, $linha["idServidor"]);
                    $updateVinculo->execute();
                }

                header("Location: login.php");
                exit;
            } else {
                $erro = "Erro ao cadastrar usuário.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro - EventIFFAR</title>
    <style>
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
        .container { display: flex; height: 100vh; }
        .left { flex: 1; background: #052B22; color: white; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .logo { width: 350px; margin-bottom: 20px; }
        .right { flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .titulo { font-size: 40px; }
        .form { width: 70%; display: flex; flex-direction: column; }
        .form label { margin-top: 15px; }
        .form input { padding: 12px; margin-top: 5px; border: 1px solid #aaa; border-radius: 6px; }
        .btn { margin-top: 20px; padding: 12px; border: none; background: #000; color: white; font-size: 16px; border-radius: 6px; cursor: pointer; }
        .link { margin-top: 5px; text-align: right; }
        .link a { color: #0055ff; font-size: 13px; }
        .erro { margin-top: 10px; color: red; font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="left">
        <img src="imagemSistema/logo1.png" class="logo">
    </div>

    <div class="right">
        <h1 class="titulo">Crie sua Conta</h1>

        <?php if (!empty($erro)) { echo "<div class='erro'>$erro</div>"; } ?>

        <form method="POST" class="form">
            <label>Nome</label>
            <input type="text" name="nome" required>

            <label>CPF</label>
            <input type="text" name="cpf" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Senha</label>
            <input type="password" name="senha" required>

            <label>Confirme a Senha</label>
            <input type="password" name="confirma" required>

            <div class="link">
                <a href="login.php">Já tem cadastro? Faça login</a>
            </div>

            <button type="submit" class="btn">Cadastrar</button>
        </form>
    </div>
</div>

</body>
</html>