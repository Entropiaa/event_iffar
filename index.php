<?php
session_start();
require_once "banco.php";

// NÃO redefina $_SESSION["usuario"] aqui!

$sql = "SELECT idEvento, nome, localEvento, descricao, dataEvento, imagemDivulgacao 
        FROM evento 
        ORDER BY dataEvento DESC 
        LIMIT 999999";
$resultado = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>EVENTIFFAR</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f4f4; }
        header { background-color: #052B22; color: white; display: flex; justify-content: space-between; align-items: center; padding: 10px 35px; }
        .logo img { height: 130px; }
        nav .btn { margin-left: 10px; padding: 14px 28px; background-color: white; color: #052B22; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 18px; }
        main { padding: 40px; }
        .eventos-container { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .evento { width: 300px; background: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15px; text-align: center; }
        .evento img { width: 100%; height: 180px; object-fit: cover; border-radius: 6px; background-color: #eee; }
        .evento h3 { margin: 10px 0 5px; font-size: 18px; }
        .evento p { font-size: 14px; color: #333; }
        .btn-ver { display: inline-block; margin-top: 10px; padding: 10px 20px; background-color: #052B22; color: white; text-decoration: none; border-radius: 6px; font-size: 14px; }
        .btn-inscritos { margin-left: 10px; padding: 14px 28px; background-color: #00c46c; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 18px; }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <img src="imagemSistema/logo1.png" alt="Logo EVENTIFFAR">
    </div>
    <nav>
        <?php
        // Verifica se o usuário está logado corretamente
        if (isset($_SESSION["usuario"]) && $_SESSION["usuario"] !== null && $_SESSION["usuario"] !== "") {
            echo '<a href="meusEventos.php" class="btn-inscritos">Meus Eventos</a>';
            echo '<a href="logout.php" class="btn">Sair</a>';
        } else {
            echo '<a href="login.php" class="btn">Login</a>';
            echo '<a href="cadastroUser.php" class="btn">Cadastre-se</a>';
        }
        ?>
    </nav>
</header>

<main>
    <div class="eventos-container">
        <?php
        if ($resultado->num_rows > 0) {
            while ($evento = $resultado->fetch_assoc()) {
                $id = (int)$evento['idEvento'];
                $img = !empty($evento['imagemDivulgacao']) ? 'imagens_eventos/' . htmlspecialchars($evento['imagemDivulgacao']) : 'imagens/evento_padrao.jpg';

                echo "<div class='evento'>";
                echo "<img src='{$img}' alt='Imagem do evento'>";
                echo "<h3>" . htmlspecialchars($evento['nome']) . "</h3>";
                echo "<p><strong>Local:</strong> " . htmlspecialchars($evento['localEvento']) . "</p>";
                echo "<p><strong>Data:</strong> " . date("d/m/Y", strtotime($evento['dataEvento'])) . "</p>";
                echo "<p>" . nl2br(htmlspecialchars($evento['descricao'])) . "</p>";
                echo "<a href='detalhesEventos.php?id={$id}' class='btn-ver'>Ver mais</a>";
                echo "</div>";
            }
        } else {
            echo "<p style='text-align:center;'>Nenhum evento encontrado.</p>";
        }
        ?>
    </div>
</main>

</body>
</html>