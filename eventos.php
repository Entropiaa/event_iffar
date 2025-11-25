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

// ===== EXCLUSÃO DE EVENTO =====
if (isset($_GET["excluir"])) {
    $id = (int)$_GET["excluir"];
    $stmt = $conn->prepare("SELECT imagemDivulgacao FROM evento WHERE idEvento = ? AND servidor_id = ?");
    $stmt->bind_param("ii", $id, $idServidor);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (!empty($row["imagemDivulgacao"])) {
            $arquivo = "imagens_eventos/" . $row["imagemDivulgacao"];
            if (file_exists($arquivo)) unlink($arquivo);
        }
        $stmtDel = $conn->prepare("DELETE FROM evento WHERE idEvento = ?");
        $stmtDel->bind_param("i", $id);
        $stmtDel->execute();
        $stmtDel->close();
        $mensagem = "<p style='color:green;'>✅ Evento excluído com sucesso!</p>";
    }
    $stmt->close();
}

// ===== ATUALIZAÇÃO DE EVENTO =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"])) {
    if ($_POST["acao"] === "editar") {
        $idEvento = (int)$_POST["idEvento"];
        $nome = $_POST["nome"];
        $local = $_POST["localEvento"];
        $descricao = $_POST["descricao"];
        $upd = $conn->prepare("UPDATE evento SET nome=?, localEvento=?, descricao=? WHERE idEvento=? AND servidor_id=?");
        $upd->bind_param("sssii", $nome, $local, $descricao, $idEvento, $idServidor);
        $upd->execute();
        $mensagem = "<p style='color:green;'>✅ Evento atualizado!</p>";
    }

    if ($_POST["acao"] === "presenca") {
        $idEvento = (int)$_POST["idEvento"];
        $reset = $conn->prepare("UPDATE inscricao SET presente=0 WHERE idEvento=?");
        $reset->bind_param("i", $idEvento);
        $reset->execute();
        if (!empty($_POST["presenca"])) {
            $mark = $conn->prepare("UPDATE inscricao SET presente=1 WHERE idInscricao=?");
            foreach ($_POST["presenca"] as $idInscricao) {
                $idInscricao = (int)$idInscricao;
                $mark->bind_param("i", $idInscricao);
                $mark->execute();
            }
        }
        $mensagem = "<p style='color:green;'>✅ Presenças atualizadas!</p>";
    }
}

// ===== LISTAGEM DE EVENTOS =====
$stmt = $conn->prepare("SELECT idEvento, nome, dataEvento, localEvento, tipoEvento, descricao FROM evento WHERE servidor_id = ?");
$stmt->bind_param("i", $idServidor);
$stmt->execute();
$eventos = $stmt->get_result();
$stmt->close();

$pagina = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Meus Eventos</title>
<style>
body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #f5f7fa;
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 260px;
    background: #002d20;
    min-height: 100vh;
    padding-top: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.btn-sair {
    width: 180px;
    padding: 10px;
    border: 2px solid #00c46c;
    border-radius: 12px;
    text-align: center;
    color: white;
    font-size: 18px;
    font-style: italic;
    cursor: pointer;
    margin-bottom: 40px;
}
.menu-btn {
    width: 200px;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 8px;
    cursor: pointer;
    border: none;
    font-size: 16px;
    background: white;
    color: #000;
    transition: 0.3s;
}
.menu-btn:hover {
    background: #00c46c;
    color: white;
}
.menu-active {
    background: #00c46c !important;
    color: white !important;
    cursor: default;
}

/* Conteúdo */
.container {
    flex: 1;
    padding: 40px;
}
.titulo {
    font-size: 40px;
    text-align: center;
    margin-bottom: 20px;
}
.caixa {
    background: white;
    width: 90%; /* maior largura */
    margin: auto;
    padding: 40px;
    border-radius: 25px;
    border: 3px solid #0077ff;
}
.caixa h2 {
    text-align: center;
    font-size: 28px;
    margin-bottom: 25px;
    font-style: italic;
}
.lista-arquivos {
    font-size: 18px;
    line-height: 40px;
}

/* Botões */
button {
    padding: 8px 14px;
    margin-left: 8px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    transition: 0.3s;
}
button:hover {
    opacity: 0.85;
}
.btn-excluir {
    background: #d9534f;
    color: white;
}
.btn-ver {
    background: #6c757d;
    color: white;
}
.btn-editar {
    background: #007bff;
    color: white;
}
.btn-presenca {
    background: #28a745;
    color: white;
}

/* Mensagem */
.mensagem {
    text-align: center;
    margin-bottom: 20px;
    font-weight: bold;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.6);
}
.modal-conteudo {
    background: white;
    margin: auto;
    margin-top: 5%;
    padding: 30px;
    border-radius: 12px;
    width: 50%;
    box-shadow: 0px 4px 20px rgba(0,0,0,0.4);
    position: relative;
    animation: aparecer 0.3s ease;
}
@keyframes aparecer {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}
.fechar {
    position: absolute;
    top: 10px;
    right: 16px;
    font-size: 28px;
    cursor: pointer;
    color: #333;
}
.fechar:hover {
    color: #d9534f;
}
</style>
<script>
function abrirModal(id){ document.getElementById(id).style.display="block"; }
function fecharModal(id){ document.getElementById(id).style.display="none"; }
</script>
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
        <h2>Meus Eventos</h2>
        <div class="mensagem"><?= $mensagem ?></div>

        <div class="lista-arquivos">
            <?php if ($eventos && $eventos->num_rows > 0): ?>
                <?php while ($e = $eventos->fetch_assoc()): ?>
                    <div>
                        <?= htmlspecialchars($e["nome"]) ?> — <?= date("d/m/Y", strtotime($e["dataEvento"])) ?> — <?= htmlspecialchars($e["localEvento"]) ?> — <?= htmlspecialchars($e["tipoEvento"]) ?>
                        <button onclick="abrirModal('ver-<?= $e['idEvento'] ?>')">🔍 Ver</button>
                        <button onclick="abrirModal('editar-<?= $e['idEvento'] ?>')">✏️ Editar</button>
                        <button onclick="abrirModal('presenca-<?= $e['idEvento'] ?>')">✅ Presença</button>
                        <a href="?excluir=<?= $e["idEvento"] ?>" onclick="return confirm('Excluir este evento?')"><button class="btn-excluir">Excluir</button></a>
                    </div>

                    <!-- Modal Ver -->
                    <div id="ver-<?= $e['idEvento'] ?>" class="modal">
                        <div class="modal-conteudo">
                            <span class="fechar" onclick="fecharModal('ver-<?= $e['idEvento'] ?>')">&times;</span>
                            <h2>Detalhes do Evento</h2>
                            <p><strong>Nome:</strong> <?= htmlspecialchars($e["nome"]) ?></p>
                            <p><strong>Local:</strong> <?= htmlspecialchars($e["localEvento"]) ?></p>
                            <p><strong>Data:</strong> <?= date("d/m/Y", strtotime($e["dataEvento"])) ?></p>
                            <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($e["descricao"])) ?></p>
                            <p><strong>Tipo:</strong> <?= htmlspecialchars($e["tipoEvento"]) ?></p>
                        </div>
                    </div>

                                        <!-- Modal Editar -->
                    <div id="editar-<?= $e['idEvento'] ?>" class="modal">
                        <div class="modal-conteudo">
                            <span class="fechar" onclick="fecharModal('editar-<?= $e['idEvento'] ?>')">&times;</span>
                            <h2>Editar Evento</h2>
                            <form method="post">
                                <input type="hidden" name="acao" value="editar">
                                <input type="hidden" name="idEvento" value="<?= $e['idEvento'] ?>">
                                <label>Nome:</label>
                                <input type="text" name="nome" value="<?= htmlspecialchars($e["nome"]) ?>" required>
                                <label>Local:</label>
                                <input type="text" name="localEvento" value="<?= htmlspecialchars($e["localEvento"]) ?>" required>
                                <label>Descrição:</label>
                                <textarea name="descricao"><?= htmlspecialchars($e["descricao"]) ?></textarea>
                                <button type="submit">Salvar alterações</button>
                            </form>
                        </div>
                    </div>

                    <!-- Modal Presença -->
                    <div id="presenca-<?= $e['idEvento'] ?>" class="modal">
                        <div class="modal-conteudo">
                            <span class="fechar" onclick="fecharModal('presenca-<?= $e['idEvento'] ?>')">&times;</span>
                            <h2>Presença dos Inscritos</h2>
                            <?php
                            $sqlInscritos = $conn->prepare("SELECT idInscricao, nome, COALESCE(presente,0) AS presente FROM inscricao WHERE idEvento=?");
                            $sqlInscritos->bind_param("i", $e["idEvento"]);
                            $sqlInscritos->execute();
                            $resInscritos = $sqlInscritos->get_result();
                            ?>
                            <form method="post">
                                <input type="hidden" name="acao" value="presenca">
                                <input type="hidden" name="idEvento" value="<?= $e['idEvento'] ?>">
                                <?php if ($resInscritos->num_rows === 0): ?>
                                    <p>Nenhum inscrito neste evento.</p>
                                <?php else: ?>
                                    <?php while ($inscrito = $resInscritos->fetch_assoc()): ?>
                                        <label>
                                            <input type="checkbox" name="presenca[]" value="<?= $inscrito["idInscricao"] ?>"
                                                <?= ((int)$inscrito["presente"] === 1) ? "checked" : "" ?>>
                                            <?= htmlspecialchars($inscrito["nome"]) ?>
                                        </label><br>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                                <button type="submit">Salvar presença</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Nenhum evento cadastrado.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>