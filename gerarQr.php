<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>QR Code da Inscrição</title>
<style>
body {
    background: #0B6E24;
    font-family: Arial, sans-serif;
    text-align: center;
    color: white;
    padding-top: 30px;
}
.qr {
    margin: 20px auto;
}
.token {
    font-size: 22px;
    font-weight: bold;
    margin-top: 10px;
    background: #fff;
    color: #000;
    padding: 8px 16px;
    border-radius: 8px;
    display: inline-block;
}
.msg {
    width: 80%;
    margin: 30px auto;
    font-size: 18px;
}
.evento {
    font-size: 20px;
    margin-top: 15px;
}
</style>
</head>
<body>

<h2>Inscrição Realizada com Sucesso!</h2>

<div class="evento">
    <strong>Evento:</strong> Evento Exemplo<br>
    <strong>Participante:</strong> João da Silva
</div>

<div class="qr">
    <!-- QR Code fixo da pasta imagemSistema -->
    <img src="imagemSistema/qrCode.png" alt="QR Code">
</div>

<div class="token">
    TOKEN123456
</div>

<div class="msg">
    Apresente este QR Code ou token no evento para validar sua presença.
</div>

</body>
</html>