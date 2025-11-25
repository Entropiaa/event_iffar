<?php
session_start();
require_once "banco.php";

// Verifica se o ID do evento foi passado
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    echo "Evento inválido.";
    exit;
}

$idEvento = (int)$_GET["id"];
$idUsuario = isset($_SESSION["usuario"]) ? (int)$_SESSION["usuario"] : null;

// Consulta dados do evento
$sql = $conn->prepare("SELECT * FROM evento WHERE idEvento = ?");
$sql->bind_param("i", $idEvento);
$sql->execute();
$resultado = $sql->get_result();

if ($resultado->num_rows === 0) {
    echo "Evento não encontrado.";
    exit;
}

$evento = $resultado->fetch_assoc();

// Verifica se já está inscrito
if ($idUsuario) {
    $verifica = $conn->prepare("SELECT 1 FROM inscricao WHERE idEvento = ? AND idUsuario = ?");
    $verifica->bind_param("ii", $idEvento, $idUsuario);
    $verifica->execute();
    $resVerifica = $verifica->get_result();
    if ($resVerifica->num_rows > 0) {
        $_SESSION["mensagem"] = "Você já está inscrito neste evento.";
        header("Location: detalhesEventos.php?id=$idEvento");
        exit;
    }
}

// Exibe o formulário
if ($_SERVER["REQUEST_METHOD"] === "GET") {
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Inscrição - Evento</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 40px; }
        .form-container { max-width: 600px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.2); }
        h2 { text-align: center; margin-bottom: 20px; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input[type="text"], input[type="file"] { width: 100%; padding: 10px; margin-top: 5px; border-radius: 6px; border: 1px solid #ccc; }
        .btn { margin-top: 20px; padding: 12px; background-color: #052B22; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; width: 100%; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Inscrição no Evento</h2>
        <form method="POST" enctype="multipart/form-data">
            <label>Nome completo:</label>
            <input type="text" name="nome" required>

            <label>Participante externo?</label>
            <input type="checkbox" name="externo" id="externo" onchange="toggleCurso()">

            <div id="cursoDiv">
                <label>Curso:</label>
                <input type="text" name="curso">
            </div>

            <?php if ((int)$evento["pago"] === 1): ?>
                <label>Comprovante de pagamento (PDF ou imagem):</label>
                <input type="file" name="comprovante" accept=".pdf,.jpg,.jpeg,.png" required>
            <?php endif; ?>

            <button type="submit" class="btn">Confirmar Inscrição</button>
        </form>
    </div>

    <script>
        function toggleCurso() {
            const externo = document.getElementById("externo").checked;
            document.getElementById("cursoDiv").style.display = externo ? "none" : "block";
        }
        window.onload = toggleCurso;
    </script>
</body>
</html>
<?php
exit;
}

// Processa inscrição
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"]);
    $curso = isset($_POST["curso"]) ? trim($_POST["curso"]) : "";
    $externo = isset($_POST["externo"]) ? 1 : 0;

    if (!$idUsuario) {
        $_SESSION["mensagem"] = "Você precisa estar logado para se inscrever.";
    } elseif (empty($nome)) {
        $_SESSION["mensagem"] = "O nome é obrigatório.";
    } elseif (!$externo && empty($curso)) {
        $_SESSION["mensagem"] = "O curso é obrigatório para participantes internos.";
    } else {
        // Gera código único para QR
        $codigoQr = uniqid("qr_");

        if ((int)$evento["pago"] === 1) {
            if (!isset($_FILES["comprovante"]) || $_FILES["comprovante"]["error"] !== UPLOAD_ERR_OK) {
                $_SESSION["mensagem"] = "É necessário enviar o comprovante de pagamento.";
            } else {
                $extensoesPermitidas = ["pdf", "jpg", "jpeg", "png"];
                $ext = strtolower(pathinfo($_FILES["comprovante"]["name"], PATHINFO_EXTENSION));
                if (!in_array($ext, $extensoesPermitidas)) {
                    $_SESSION["mensagem"] = "Formato inválido. Envie PDF ou imagem (jpg, jpeg, png).";
                } else {
                    $pasta = "comprovantes/";
                    if (!is_dir($pasta)) {
                        mkdir($pasta, 0777, true);
                    }
                    $nomeArquivo = uniqid() . "." . $ext;
                    move_uploaded_file($_FILES["comprovante"]["tmp_name"], $pasta . $nomeArquivo);

                    $sqlIns = $conn->prepare("INSERT INTO inscricao (idEvento, idUsuario, nome, curso, externo, comprovante, codigoQr) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $sqlIns->bind_param("iississ", $idEvento, $idUsuario, $nome, $curso, $externo, $nomeArquivo, $codigoQr);
                    $_SESSION["mensagem"] = $sqlIns->execute() ? "Inscrição realizada com sucesso!" : "Erro ao salvar inscrição.";
                }
            }
        } else {
            $sqlIns = $conn->prepare("INSERT INTO inscricao (idEvento, idUsuario, nome, curso, externo, codigoQr) VALUES (?, ?, ?, ?, ?, ?)");
            $sqlIns->bind_param("iissis", $idEvento, $idUsuario, $nome, $curso, $externo, $codigoQr);
            $_SESSION["mensagem"] = $sqlIns->execute() ? "Inscrição realizada com sucesso!" : "Erro ao salvar inscrição.";
        }
    }

    header("Location: detalhesEventos.php?id=$idEvento");
    exit;
}
?>