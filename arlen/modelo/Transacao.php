<?php
class Transacao
{
    private string $tipo;
    private float $valor;
    private DateTime $data;
    private string $descricao;

    public function getTipo(): string
    {
        return $this->tipo;
    }
    public function setTipo(string $tipo): self
    {
        $this->tipo = $tipo;
        return $this;
    }
    public function getValor(): float
    {
        return $this->valor;
    }
    public function setValor(float $valor): self
    {
        $this->valor = $valor;
        return $this;
    }
    public function getData(): DateTime
    {
        return $this->data;
    }
    public function setData(DateTime $data): self
    {
        $this->data = $data;
        return $this;
    }
    public function getDescricao(): string
    {
        return $this->descricao;
    }
    public function setDescricao(string $descricao): self
    {
        $this->descricao = $descricao;
        return $this;
    }
}
