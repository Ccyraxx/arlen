<?php
class Conta
{
    private int $numero;
    private string $agencia;
    private float $saldo;
    private float $limiteDeCredito;
    private bool $status = true;

    public function getNumero(): int
    {
        return $this->numero;
    }
    public function setNumero(int $numero): self
    {
        $this->numero = $numero;
        return $this;
    }
    public function getAgencia(): string
    {
        return $this->agencia;
    }
    public function setAgencia(string $agencia): self
    {
        $this->agencia = $agencia;
        return $this;
    }
    public function getSaldo(): float
    {
        return $this->saldo;
    }
    public function setSaldo(float $saldo): self
    {
        $this->saldo = $saldo;
        return $this;
    }
    public function getLimiteDeCredito(): float
    {
        return $this->limiteDeCredito;
    }
    public function setLimiteDeCredito(float $limiteDeCredito): self
    {
        $this->limiteDeCredito = $limiteDeCredito;
        return $this;
    }
    public function getStatus(): bool
    {
        return $this->status;
    }
    public function setStatus(bool $status): self
    {
        $this->status = $status;
        return $this;
    }
}
