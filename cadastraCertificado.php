<?php
session_start();
require_once "banco.php";

// Verifica se o servidor está logado
if (!isset($_SESSION["idServidor"])) {
    header("Location: login.php");
    exit;
}

$idServidor = $_SESSION["idServidor"];
$mensagem = "";

// ===== EXCLUSÃO DE CERTIFICADO =====
if (isset($_GET["excluir"])) {
    $id = (int)$_GET["excluir"];

    $stmt = $conn->prepare("SELECT arquivo FROM layout_certificado WHERE idLayout = ? AND servidor_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $id, $idServidor);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $arquivo = "uploads/" . $row["arquivo"];
            if (file_exists($arquivo)) unlink($arquivo);

            $stmtDel = $conn->prepare("DELETE FROM layout_certificado WHERE idLayout = ?");
            if ($stmtDel) {
                $stmtDel->bind_param("i", $id);
                $stmtDel->execute();
                $stmtDel->close();
                $mensagem = "<p style='color:green;'>✅ Certificado excluído com sucesso!</p>";
            } else {
                $mensagem = "<p style='color:red;'>Erro na query de exclusão: " . $conn->error . "</p>";
            }
        }
        $stmt->close();
    } else {
        $mensagem = "<p style='color:red;'>Erro na query de busca: " . $conn->error . "</p>";
    }
}

// ===== CADASTRO DE CERTIFICADO =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["arquivo"])) {
    $nomeLayout = trim($_POST["nome"]);
    $arquivo = $_FILES["arquivo"];

    if (empty($nomeLayout)) {
        $mensagem = "<p style='color:red;'>❌ Nome do layout é obrigatório.</p>";
    } elseif ($arquivo["error"] !== UPLOAD_ERR_OK) {
        $mensagem = "<p style='color:red;'>❌ Erro no upload do arquivo.</p>";
    } else {
        $ext = pathinfo($arquivo["name"], PATHINFO_EXTENSION);
        $novoNome = uniqid("layout_") . "." . $ext;
        $destino = "uploads/" . $novoNome;

        if (move_uploaded_file($arquivo["tmp_name"], $destino)) {
            $stmt = $conn->prepare("INSERT INTO layout_certificado (nomeLayout, arquivo, servidor_id) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssi", $nomeLayout, $novoNome, $idServidor);
                $stmt->execute();
                $stmt->close();
                $mensagem = "<p style='color:green;'>✅ Certificado cadastrado com sucesso!</p>";
            } else {
                $mensagem = "<p style='color:red;'>Erro na query de inserção: " . $conn->error . "</p>";
            }
        } else {
            $mensagem = "<p style='color:red;'>❌ Falha ao salvar o arquivo.</p>";
        }
    }
}

// ===== LISTAGEM DE CERTIFICADOS =====
$stmt = $conn->prepare("SELECT idLayout, nomeLayout, arquivo FROM layout_certificado WHERE servidor_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $idServidor);
    $stmt->execute();
    $certificados = $stmt->get_result();
    $stmt->close();
} else {
    $mensagem = "<p style='color:red;'>Erro na query de listagem: " . $conn->error . "</p>";
    $certificados = null;
}

$pagina = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Layout de Certificados</title>
<style>
body { margin:0; font-family:Arial,Helvetica,sans-serif; background:#f5f7fa; display:flex; min-height:100vh; }
.sidebar { width:260px; background:#002d20; min-height:100vh; padding-top:20px; display:flex; flex-direction:column; align-items:center; }
.btn-sair { width:180px; padding:10px; border:2px solid #00c46c; border-radius:12px; text-align:center; color:white; font-size:18px; font-style:italic; cursor:pointer; margin-bottom:40px; }
.menu-btn { width:200px; padding:12px; margin-bottom:20px; border-radius:8px; cursor:pointer; border:none; font-size:16px; background:white; color:#000; }
.menu-active { background:#00c46c !important; color:white !important; cursor:default; }
.container { flex:1; padding:40px; }
.titulo { font-size:40px; text-align:center; margin-bottom:20px; }
.caixa { background:white; width:700px; margin:auto; padding:30px; border-radius:25px; border:3px solid #0077ff; }
.caixa h2 { text-align:center; font-size:26px; margin-bottom:25px; font-style:italic; }
.form-layout { text-align:center; margin-bottom:30px; }
.form-layout input[type="text"] { width:350px; padding:10px; border:1px solid #aaa; border-radius:10px; margin-right:10px; }
.importar-btn { padding:10px 15px; background:#e1e1e1; border:1px solid #aaa; border-radius:10px; cursor:pointer; }
input[type="file"] { display:none; }
.lista-arquivos { font-size:18px; line-height:32px; }
.lista-arquivos a { color:#0a197a; font-weight:bold; text-decoration:none; }
.btn-excluir { margin-left:15px; padding:6px 10px; background:#d9534f; color:white; border:none; border-radius:6px; cursor:pointer; font-size:14px; }
.mensagem { text-align:center; margin-bottom:20px; font-weight:bold; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="btn-sair" onclick="location.href='logout.php'">Sair</div>
    <button class="menu-btn <?php if($pagina=='painelServidor.php') echo 'menu-active'; ?>" onclick="location.href='painelServidor.php'">Cadastrar Evento</button>
    <button class="menu-btn <?php if($pagina=='cadastraCertificado.php') echo 'menu-active'; ?>" onclick="location.href='cadastraCertificado.php'">Layout de certificados</button>
    <button class="menu-btn <?php if($pagina=='eventos.php') echo 'menu-active'; ?>" onclick="location.href='eventos.php'">Eventos</button>
</div>

<!-- CONTEÚDO -->
<div class="container">
    <div class="titulo">Painel Servidor</div>
    <div class="caixa">
        <h2>Layout de Certificados</h2>

        <div class="mensagem"><?= $mensagem ?></div>

        <form class="form-layout" method="post" enctype="multipart/form-data">
            <input type="text" name="nome" placeholder="Nome do Layout" required>
            <label class="importar-btn" for="fileInput">Importar Arquivo</label>
            <input type="file" id="fileInput" name="arquivo" accept="image/*" required>
            <button type="submit" class="importar-btn" style="margin-left:10px;">Salvar</button>
        </form>

        <div class="lista-arquivos">
            <?php if ($certificados && $certificados->num_rows > 0): ?>
                <?php while ($c = $certificados->fetch_assoc()): ?>
                    <div>
                        <?= htmlspecialchars($c["nomeLayout"]) ?> —
                        <a href="uploads/<?= $c["arquivo"] ?>" download><?= $c["arquivo"] ?></a>
                        <a href="?excluir=<?= $c["idLayout"] ?>" onclick="return confirm('Excluir este certificado?')">
                            <button class="btn-excluir">Excluir</button>
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Nenhum layout enviado.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>