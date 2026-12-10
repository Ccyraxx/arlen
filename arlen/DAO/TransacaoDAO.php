<?php
require_once(__DIR__ . "/../modelo/Transacao.php");
require_once(__DIR__ . "/../Util/Conexao.php");

class TransacaoDAO
{
    public function inserir(Transacao $transacao, int $clienteId): void
    {
        $sql = "INSERT INTO transacao (cliente_id, tipo, valor, data, descricao) VALUES (?, ?, ?, ?, ?)";
        $stm = Conexao::getConexao()->prepare($sql);
        $stm->execute([$clienteId, $transacao->getTipo(), $transacao->getValor(), $transacao->getData()->format("Y-m-d H:i:s"), $transacao->getDescricao()]);
    }

    public function buscarPorId(int $id, int $clienteId)
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM transacao WHERE id = ? AND cliente_id = ?");
        $stm->execute([$id, $clienteId]);
        return $stm->fetch();
    }

    public function listar(int $clienteId): array
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM transacao WHERE cliente_id = ? ORDER BY data DESC");
        $stm->execute([$clienteId]);
        return $stm->fetchAll();
    }

    public function buscarPorData(string $data, int $clienteId): array
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM transacao WHERE DATE(data) = ? AND cliente_id = ? ORDER BY data DESC");
        $stm->execute([$data, $clienteId]);
        return $stm->fetchAll();
    }

    public function buscarPorTipo(string $tipo, int $clienteId): array
    {
        $stm = Conexao::getConexao()->prepare("SELECT * FROM transacao WHERE tipo = ? AND cliente_id = ? ORDER BY data DESC");
        $stm->execute([$tipo, $clienteId]);
        return $stm->fetchAll();
    }
}
