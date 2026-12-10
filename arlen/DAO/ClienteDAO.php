<?php
require_once(__DIR__ . "/../modelo/Cliente.php");
require_once(__DIR__ . "/../Util/Conexao.php");

class ClienteDAO
{
    public function inserir(Cliente $cliente): int
    {
        $sql = "INSERT INTO clientes (nome, cpf, email, senha) VALUES (?, ?, ?, ?)";
        $conexao = Conexao::getConexao();
        $stm = $conexao->prepare($sql);
        $stm->execute([$cliente->getNome(), $cliente->getCPF(), $cliente->getEmail(), $cliente->getSenha()]);
        return (int) $conexao->lastInsertId();
    }

    public function fazerLogin(string $email, string $senha)
    {
        $sql = "SELECT * FROM clientes WHERE email = ?";
        $stm = Conexao::getConexao()->prepare($sql);
        $stm->execute([$email]);
        $dados = $stm->fetch();
        if (!$dados || !password_verify($senha, $dados['senha'])) return null;
        return $this->mapear($dados);
    }

    public function listar(): array
    {
        $stm = Conexao::getConexao()->query("SELECT * FROM clientes ORDER BY id");
        $clientes = [];
        foreach ($stm->fetchAll() as $dados) $clientes[] = $this->mapear($dados);
        return $clientes;
    }

    public function buscarPorId(int $id)
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM clientes WHERE id = ?");
        $stm->execute([$id]);
        $dados = $stm->fetch();
        return $dados ? $this->mapear($dados) : null;
    }

    public function atualizar(Cliente $cliente): void
    {
        $sql = "UPDATE clientes SET nome = ?, cpf = ?, email = ? WHERE id = ?";
        $stm = Conexao::getConexao()->prepare($sql);
        $stm->execute([$cliente->getNome(), $cliente->getCPF(), $cliente->getEmail(), $cliente->getId()]);
    }

    public function alterarSenha(int $id, string $senha): void
    {
        $stm = Conexao::getConexao()->prepare("UPDATE clientes SET senha = ? WHERE id = ?");
        $stm->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
    }

    public function excluir(int $id): void
    {
        $stm = Conexao::getConexao()->prepare("DELETE FROM clientes WHERE id = ?");
        $stm->execute([$id]);
    }

    private function mapear(array $dados): Cliente
    {
        $cliente = new Cliente();
        $cliente->setId((int)$dados['id']);
        $cliente->setNome($dados['nome']);
        $cliente->setCPF($dados['cpf']);
        $cliente->setEmail($dados['email']);
        $cliente->setSenha($dados['senha']);
        return $cliente;
    }
}
