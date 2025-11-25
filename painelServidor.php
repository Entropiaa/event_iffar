<?php
session_start();
require_once "banco.php";

// ===== PROCESSAMENTO DO FORMULÁRIO =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome              = $_POST['nome'];
    $descricao         = $_POST['descricao'];
    $localEvento       = $_POST['local'];
    $quantidadeVagas   = $_POST['quantidadeVagas'];
    $dataEvento        = $_POST['dataEvento'];
    $tipoEvento        = $_POST['tipo'];

    $pago              = isset($_POST['eventoPago']) ? 1 : 0;
    $chavePix          = $_POST['chavePix'] ?? null;

    $emiteCertificado  = isset($_POST['emiteCertificado']) ? 1 : 0;
    $cargaHoraria      = $_POST['cargaHoraria'] ?? null;
    $frequenciaMinima  = $_POST['frequenciaMin'] ?? null;
    $layout_id         = $_POST['layoutCertificado'] ?? null;

    $status            = "pendente";   
    // ✅ Agora pega o servidor logado corretamente
    $servidor_id       = isset($_SESSION['idServidor']) ? (int)$_SESSION['idServidor'] : 0;

    // Upload da imagem
    $imagemDivulgacao = null;
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === 0) {
        $pasta = "imagens_eventos/";
        if (!is_dir($pasta)) {
            mkdir($pasta, 0777, true);
        }
        $ext = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
        $imagemDivulgacao = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['imagem']['tmp_name'], $pasta . $imagemDivulgacao);
    }

    // Inserir no banco
    $sql = $conn->prepare("
        INSERT INTO evento
        (nome, quantidadeVagas, dataEvento, localEvento, descricao, tipoEvento, pago, chavePix, cargaHoraria, emiteCertificado, frequenciaMinima, imagemDivulgacao, layout_id, status, servidor_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $sql->bind_param(
        "sissssisssisssi",
        $nome,
        $quantidadeVagas,
        $dataEvento,
        $localEvento,
        $descricao,
        $tipoEvento,
        $pago,
        $chavePix,
        $cargaHoraria,
        $emiteCertificado,
        $frequenciaMinima,
        $imagemDivulgacao,
        $layout_id,
        $status,
        $servidor_id
    );

    if ($sql->execute()) {
        echo "<script>alert('Evento cadastrado com sucesso!'); window.location='painelServidor.php';</script>";
    } else {
        echo "<script>alert('Erro ao cadastrar o evento: " . $sql->error . "'); history.back();</script>";
    }

    exit;
}

// Buscar layouts de certificado cadastrados
$layouts = $conn->query("SELECT idLayout, nomeLayout FROM layout_certificado");

$pagina = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Servidor</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        /* SIDEBAR */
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
        }
        .menu-active {
            background: #00c46c !important;
            color: white !important;
        }
        /* CONTEÚDO */
        .conteudo {
            flex: 1;
            padding: 40px;
        }
        h1 { text-align: center; font-size: 40px; margin-bottom: 20px; }
        .card-form {
            background: white;
            width: 700px;
            margin: auto;
            padding: 30px;
            border-radius: 25px;
            border: 3px solid #0077ff;
        }
        .card-form h2 {
            text-align: center;
            font-size: 26px;
            margin-bottom: 25px;
            font-style: italic;
        }
        label { font-size: 14px; font-weight: bold; display: block; margin-bottom: 5px; }
        input[type="text"], input[type="file"], input[type="date"], select, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 18px;
            border: 1px solid #aaa;
        }
        textarea { height: 70px; resize: none; }
        input[type="checkbox"] { display: block; margin-top: 5px; margin-bottom: 15px; transform: scale(1.2); }
        .btn-submit { width: 100%; background: #111; color: white; padding: 14px; font-size: 17px; border: none; border-radius: 10px; cursor: pointer; }
    </style>
    <script>
        function togglePix() {
            let checkbox = document.getElementById("eventoPago");
            document.getElementById("divPix").style.display = checkbox.checked ? "block" : "none";
        }
        function toggleEmiteCer() {
            let checkbox = document.getElementById("emiteCertificado");
            document.getElementById("divCarga").style.display = checkbox.checked ? "block" : "none";
            document.getElementById("divFreq").style.display = checkbox.checked ? "block" : "none";
            document.getElementById("divLayout").style.display = checkbox.checked ? "block" : "none";
        }
    </script>
</head>

<body>

    <div class="sidebar">
        <div class="btn-sair">Sair</div>

        <button class="menu-btn <?php if($pagina=='painelServidor.php') echo 'menu-active'; ?>" onclick="location.href='painelServidor.php'">Cadastrar Evento</button>
        <button class="menu-btn" onclick="location.href='cadastraCertificado.php'">Layout de certificados</button>
        <button class="menu-btn" onclick="location.href='eventos.php'">Eventos</button>
    </div>

    <div class="conteudo">
        <h1>Painel Servidor</h1>

        <div class="card-form">
            <h2>Cadastrar Evento</h2>

            <!-- FORMULÁRIO -->
            <form method="POST" enctype="multipart/form-data">

                <label>Nome do Evento:</label>
                <input type="text" name="nome" required>

                <label>Descrição:</label>
                <textarea name="descricao" required></textarea>

                <label>Local:</label>
                <input type="text" name="local" required>

                <label>Quantidade de vagas:</label>
                <input type="text" name="quantidadeVagas" required>

                <label>Data do Evento:</label>
                <input type="date" name="dataEvento" required> 

                <label>Tipo de Evento:</label>
                <select name="tipo" required>
                    <option value="">Selecione o tipo</option>
                    <option value="Palestra">Palestra</option>
                    <option value="Minicurso">Minicurso</option>
                    <option value="Oficina">Oficina</option>
                    <option value="Seminário">Seminário</option>
                    <option value="Semana Acadêmica">Semana Acadêmica</option>
                    <option value="Outro">Outro</option>
                </select>

                <label>Evento pago:</label>
                <input type="checkbox" id="eventoPago" name="eventoPago" onclick="togglePix()">

                <div id="divPix" style="display:none;">
                    <label>Chave Pix:</label>
                    <input type="text" name="chavePix">
                </div>
                                <label>Emite Certificado:</label>
                <input type="checkbox" id="emiteCertificado" name="emiteCertificado" onclick="toggleEmiteCer()">

                <div id="divCarga" style="display:none;">
                    <label>Carga horária:</label>
                    <input type="text" name="cargaHoraria">
                </div>

                <div id="divFreq" style="display:none;">
                    <label>Frequência mínima (%):</label>
                    <input type="text" name="frequenciaMin">
                </div>

                <div id="divLayout" style="display:none;">
                    <label>Layout de Certificado:</label>
                    <select name="layoutCertificado">
                        <option value="">Selecione um layout</option>
                        <?php if ($layouts && $layouts->num_rows > 0): ?>
                            <?php while ($l = $layouts->fetch_assoc()): ?>
                                <option value="<?= $l['idLayout'] ?>"><?= htmlspecialchars($l['nomeLayout']) ?></option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="">Nenhum layout disponível</option>
                        <?php endif; ?>
                    </select>
                </div>

                <label>Imagem de divulgação:</label>
                <input type="file" name="imagem">

                <button type="submit" class="btn-submit">Cadastrar</button>
            </form>
        </div>
    </div>

</body>
</html>