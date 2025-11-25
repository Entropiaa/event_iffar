<?php
session_start();
require_once "banco.php";

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$idUsuario = (int)$_SESSION["usuario"];

$sql = $conn->prepare("
    SELECT e.idEvento, e.nome, e.dataEvento, e.localEvento, e.emiteCertificado,
           i.idInscricao, i.codigoQr, COALESCE(i.presente,0) AS presente
    FROM inscricao i
    INNER JOIN evento e ON i.idEvento = e.idEvento
    WHERE i.idUsuario = ?
    ORDER BY e.dataEvento DESC
");
$sql->bind_param("i", $idUsuario);
$sql->execute();
$eventos = $sql->get_result();
$sql->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Meus Eventos</title>
<style>
body { font-family: Arial, sans-serif; background:#f5f7fa; padding:40px; }
h1 { text-align:center; margin-bottom:30px; }
.evento { background:white; border:1px solid #ccc; border-radius:10px; padding:20px; margin-bottom:20px; box-shadow:0 2px 8px rgba(0,0,0,0.1); }
.btn { padding:10px 16px; border:none; border-radius:8px; cursor:pointer; font-weight:bold; margin-right:10px; }
.btn-qr { background:#007bff; color:white; }
.btn-cert { background:#28a745; color:white; }
</style>
</head>
<body>
<h1>Meus Eventos Inscritos</h1>
<?php if ($eventos->num_rows > 0): ?>
    <?php while ($e = $eventos->fetch_assoc()): ?>
        <div class="evento">
            <h3><?= htmlspecialchars($e["nome"]) ?></h3>
            <p><strong>Data:</strong> <?= date("d/m/Y", strtotime($e["dataEvento"])) ?></p>
            <p><strong>Local:</strong> <?= htmlspecialchars($e["localEvento"]) ?></p>
            <a href="gerarQr.php?codigo=<?= urlencode($e['codigoQr']) ?>" target="_blank">
                <button class="btn btn-qr">Meu QR Code</button>
            </a>
            <?php if ((int)$e["emiteCertificado"] === 1 && (int)$e["presente"] === 1): ?>
                <a href="emitirCertificado.php?idInscricao=<?= $e['idInscricao'] ?>">
                    <button class="btn btn-cert">Emitir Certificado</button>
                </a>
            <?php elseif ((int)$e["emiteCertificado"] === 1): ?>
                <p style="color:red;">⚠ É necessário presença para emitir certificado.</p>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center;">Você não está inscrito em nenhum evento.</p>
<?php endif; ?>
</body>
</html>