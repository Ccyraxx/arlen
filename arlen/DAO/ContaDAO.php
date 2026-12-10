<?php
require_once(__DIR__ . "/../modelo/Conta.php");
require_once(__DIR__ . "/../Util/Conexao.php");

class ContaDAO
{
    public function inserir(Conta $conta, int $clienteId): void
    {
        $sql = "INSERT INTO conta (cliente_id, numero, agencia, saldo, limiteDeCredito, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stm = Conexao::getConexao()->prepare($sql);
        $stm->execute([$clienteId, $conta->getNumero(), $conta->getAgencia(), $conta->getSaldo(), $conta->getLimiteDeCredito(), $conta->getStatus()]);
    }

    public function buscarPorCliente(int $clienteId)
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM conta WHERE cliente_id = ?");
        $stm->execute([$clienteId]);
        $dados = $stm->fetch();
        if (!$dados) return null;
        $conta = new Conta();
        $conta->setNumero((int)$dados['numero']);
        $conta->setAgencia($dados['agencia']);
        $conta->setSaldo((float)$dados['saldo']);
        $conta->setLimiteDeCredito((float)$dados['limiteDeCredito']);
        $conta->setStatus((bool)$dados['status']);
        return $conta;
    }

    public function atualizar(Conta $conta, int $clienteId): void
    {
        $sql = "UPDATE conta SET saldo = ?, status = ? WHERE cliente_id = ?";
        $stm = Conexao::getConexao()->prepare($sql);
        $stm->execute([$conta->getSaldo(), $conta->getStatus(), $clienteId]);
    }

    public function atualizarStatus(bool $status, int $clienteId): void
    {
        $stm = Conexao::getConexao()->prepare("UPDATE conta SET status = ? WHERE cliente_id = ?");
        $stm->execute([$status, $clienteId]);
    }
}
