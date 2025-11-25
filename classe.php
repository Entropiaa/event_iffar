<?php
class user {
    public $email;
    private $senha;
    private $cpf;
    private $tipo; 

    public function __construct($email, $senha, $cpf, $tipo = "usuario") {
        $this->email = $email;
        $this->senha = password_hash($senha, PASSWORD_DEFAULT);
        $this->cpf   = $cpf;
        $this->tipo  = $tipo;
    }

    public function getEmail() { return $this->email; }
    public function getSenha() { return $this->senha; }
    public function getCpf()   { return $this->cpf; }
    public function getTipo()  { return $this->tipo; }

    public function setEmail($email) { $this->email = $email; }
    public function setCpf($cpf)     { $this->cpf = $cpf; }
    public function setTipo($tipo)   { $this->tipo = $tipo; }

    public function create($conn) {

        $sql = "INSERT INTO usuarios (email, senha, cpf, tipo) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return "Erro no prepare: " . $conn->error;
        }

        $stmt->bind_param("ssss",
            $this->email,
            $this->senha,
            $this->cpf,
            $this->tipo
        );

        if ($stmt->execute()) {
            return "Usuário criado com sucesso!";
        } else {
            return "Erro ao criar usuário: " . $stmt->error;
        }
    }

    public function createServidor($conn) {

        $this->tipo = "servidor"; 

        $sql = "INSERT INTO usuarios (email, senha, cpf, tipo) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return "Erro no prepare: " . $conn->error;
        }

        $stmt->bind_param("ssss",
            $this->email,
            $this->senha,
            $this->cpf,
            $this->tipo
        );

        if ($stmt->execute()) {
            return "Servidor cadastrado com sucesso!";
        } else {
            return "Erro ao cadastrar servidor: " . $stmt->error;
        }
    }

    public static function login($conn, $email, $senha) {

        $sql = "SELECT * FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $dados = $resultado->fetch_assoc();

            if (password_verify($senha, $dados['senha'])) {
                return $dados;
            }
        }

        return false;
    }
}
?>
