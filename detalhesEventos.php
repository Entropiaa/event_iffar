<?php
session_start();
require_once "banco.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    echo "Evento inválido.";
    exit;
}

$idEvento = (int)$_GET["id"];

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

// Consulta número de inscritos
$sqlInscritos = $conn->prepare("SELECT COUNT(*) AS total FROM inscricao WHERE idEvento = ?");
$sqlInscritos->bind_param("i", $idEvento);
$sqlInscritos->execute();
$resInscritos = $sqlInscritos->get_result();
$dadosInscritos = $resInscritos->fetch_assoc();
$totalInscritos = $dadosInscritos["total"];

// Verifica se usuário já está inscrito (se estiver logado)
$jaInscrito = false;
if (isset($_SESSION["idUsuario"])) {
    $idUsuario = (int)$_SESSION["idUsuario"];
    $sqlVerifica = $conn->prepare("SELECT 1 FROM inscricao WHERE idEvento = ? AND idUsuario = ?");
    $sqlVerifica->bind_param("ii", $idEvento, $idUsuario);
    $sqlVerifica->execute();
    $resVerifica = $sqlVerifica->get_result();
    if ($resVerifica->num_rows > 0) {
        $jaInscrito = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Detalhes do Evento - EVENTIFFAR</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f4f4; }
        header { background-color: #052B22; color: white; display: flex; justify-content: space-between; align-items: center; padding: 10px 35px; }
        .logo img { height: 130px; }
        nav .btn { margin-left: 10px; padding: 14px 28px; background-color: white; color: #052B22; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 18px; }
        main { padding: 40px; display: flex; justify-content: center; }
        .card { width: 90%; background: white; border-radius: 15px; box-shadow: 0 0 25px rgba(0,0,0,0.3); padding: 70px; display: flex; gap: 70px; }
        .card img { width: 700px; height: auto; border-radius: 15px; object-fit: cover; background-color: #eee; }
        .info { flex: 1; }
        .info h1 { margin-top: 0; font-size: 48px; color: #052B22; }
        .info p { margin: 14px 0; font-size: 22px; color: #333; line-height: 1.6; }
        .btn-inscrever { margin-top: 50px; padding: 20px 40px; background-color: #052B22; color: white; text-decoration: none; border-radius: 10px; font-size: 24px; font-weight: bold; display: inline-block; }
        .mensagem { margin-top: 20px; font-weight: bold; color: green; }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <img src="imagemSistema/logo1.png" alt="Logo EVENTIFFAR">
    </div>
    <nav>
        <?php if (isset($_SESSION["usuario"]) && $_SESSION["usuario"] !== null && $_SESSION["usuario"] !== ""): ?>
            <a href="logout.php" class="btn">Sair</a>
        <?php else: ?>
            <a href="login.php" class="btn">Login</a>
            <a href="cadastroUser.php" class="btn">Cadastre-se</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <div class="card">
        <?php
        $img = !empty($evento['imagemDivulgacao']) ? 'imagens_eventos/' . htmlspecialchars($evento['imagemDivulgacao']) : 'imagens/evento_padrao.jpg';
        echo "<img src='{$img}' alt='Imagem do evento'>";
        ?>
        <div class="info">
            <h1><?php echo htmlspecialchars($evento["nome"]); ?></h1>
            <p><strong>Local:</strong> <?php echo htmlspecialchars($evento["localEvento"]); ?></p>
            <p><strong>Data:</strong> <?php echo date("d/m/Y", strtotime($evento["dataEvento"])); ?></p>

            <?php if (!empty($evento["descricao"])): ?>
                <p><strong>Descrição:</strong><br><?php echo nl2br(htmlspecialchars($evento["descricao"])); ?></p>
            <?php endif; ?>

            <?php if (!empty($evento["status"])): ?>
                <p><strong>Status:</strong> <?php echo htmlspecialchars($evento["status"]); ?></p>
            <?php endif; ?>

            <p><strong>Evento:</strong> <?php echo ((int)$evento["pago"] === 1) ? "Pago" : "Gratuito"; ?></p>

            <?php if ((int)$evento["pago"] === 1 && !empty($evento["chavePix"])): ?>
                <p><strong>Chave Pix:</strong> <?php echo htmlspecialchars($evento["chavePix"]); ?></p>
            <?php endif; ?>

            <p><strong>Emite certificado:</strong> <?php echo ((int)$evento["emiteCertificado"] === 1) ? "Sim" : "Não"; ?></p>

            <?php if ((int)$evento["emiteCertificado"] === 1): ?>
                <?php if (!empty($evento["cargaHoraria"])): ?>
                    <p><strong>Carga horária:</strong> <?php echo (int)$evento["cargaHoraria"]; ?> horas</p>
                <?php endif; ?>
                <?php if (!empty($evento["frequenciaMinima"])): ?>
                    <p><strong>Frequência mínima:</strong> <?php echo (int)$evento["frequenciaMinima"]; ?>%</p>
                <?php endif; ?>
            <?php endif; ?>

            <p><strong>Inscritos:</strong> <?php echo $totalInscritos; ?> participante(s)</p>

            <!-- Mensagem de inscrição -->
            <?php if (isset($_SESSION["mensagem"])): ?>
                <p class="mensagem"><?php echo $_SESSION["mensagem"]; unset($_SESSION["mensagem"]); ?></p>
            <?php endif; ?>

            <!-- Botão de inscrição -->
            <?php if (!isset($_SESSION["idUsuario"])): ?>
                <a href="login.php" class="btn-inscrever">Faça login para se inscrever</a>
            <?php elseif (!$jaInscrito): ?>
                <a href="inscricao.php?id=<?php echo $idEvento; ?>" class="btn-inscrever">Inscrever-se</a>
            <?php else: ?>
                <p style="color:red; font-weight:bold;">Você já está inscrito neste evento.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>