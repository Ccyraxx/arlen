<?php
require_once("modelo/Cliente.php");
require_once("modelo/Conta.php");
require_once("modelo/Transacao.php");
require_once("Util/Conexao.php");
require_once("DAO/ClienteDAO.php");
require_once("DAO/ContaDAO.php");
require_once("DAO/TransacaoDAO.php");

function registrarMovimento(int $clienteId, string $tipo, float $valor, string $descricao)
{
    $transacao = new Transacao();
    $transacao->setTipo($tipo);
    $transacao->setValor($valor);
    $transacao->setData(new DateTime());
    $transacao->setDescricao($descricao);
    $dao = new TransacaoDAO();
    $dao->inserir($transacao, $clienteId);
}

function cadastrarCliente()
{
    $cliente = new Cliente();
    echo "\n===== CADASTRO =====\n";
    $cliente->setNome(trim(readline("Nome: ")));
    $cliente->setCPF(trim(readline("CPF (somente numeros): ")));
    $cliente->setEmail(trim(readline("Email: ")));
    $senha = readline("Senha: ");
    $confirmar = readline("Confirmar senha: ");

    if ($senha !== $confirmar || $senha === '') {
        echo "As senhas nao correspondem ou estao vazias!\n";
        return;
    }
    $cliente->setSenha(password_hash($senha, PASSWORD_DEFAULT));

    try {
        $clienteDAO = new ClienteDAO();
        $id = $clienteDAO->inserir($cliente);

        $conta = new Conta();
        $conta->setNumero(1000 + $id);
        $conta->setAgencia("0001");
        $conta->setSaldo(0);
        $conta->setLimiteDeCredito(500);
        $conta->setStatus(true);
        (new ContaDAO())->inserir($conta, $id);

        echo "Cadastro realizado! Seu ID de cliente e: {$id}\n";
        echo "Sua conta foi criada. Numero: " . $conta->getNumero() . " | Agencia: 0001\n";
    } catch (PDOException $e) {
        echo "Nao foi possivel cadastrar. Verifique se o CPF ou email ja estao cadastrados.\n";
    }
}

function listarClientes()
{
    $clientes = (new ClienteDAO())->listar();
    echo "\n===== CLIENTES CADASTRADOS =====\n";
    if (!$clientes) {
        echo "Nenhum cliente cadastrado.\n";
        return;
    }
    foreach ($clientes as $cliente) {
        echo "ID: {$cliente->getId()} | Nome: {$cliente->getNome()} | CPF: {$cliente->getCPF()} | Email: {$cliente->getEmail()}\n";
    }
}

function buscarCliente()
{
    $id = (int) readline("Informe o ID do cliente: ");
    $cliente = (new ClienteDAO())->buscarPorId($id);
    if (!$cliente) {
        echo "Cliente nao encontrado.\n";
        return;
    }
    echo "ID: {$cliente->getId()}\nNome: {$cliente->getNome()}\nCPF: {$cliente->getCPF()}\nEmail: {$cliente->getEmail()}\n";
}

function excluirCliente()
{
    $id = (int) readline("ID do cliente que deseja excluir: ");
    if (!(new ClienteDAO())->buscarPorId($id)) {
        echo "Cliente nao encontrado.\n";
        return;
    }
    $confirmar = readline("Confirma a exclusao? (s/n): ");
    if (strtolower($confirmar) === 's') {
        (new ClienteDAO())->excluir($id);
        echo "Cliente excluido.\n";
    } else echo "Exclusao cancelada.\n";
}

function atualizarConta(int $clienteId)
{
    $dao = new ClienteDAO();
    $cliente = $dao->buscarPorId($clienteId);
    if (!$cliente) {
        echo "Cliente nao encontrado.\n";
        return;
    }
    $nome = trim(readline("Novo nome [Enter para manter]: "));
    $cpf = trim(readline("Novo CPF [Enter para manter]: "));
    $email = trim(readline("Novo email [Enter para manter]: "));
    if ($nome !== '') $cliente->setNome($nome);
    if ($cpf !== '') $cliente->setCPF($cpf);
    if ($email !== '') $cliente->setEmail($email);
    try {
        $dao->atualizar($cliente);
        echo "Dados atualizados!\n";
    } catch (PDOException $e) {
        echo "Nao foi possivel atualizar os dados.\n";
    }
}

function alterarSenha(int $clienteId)
{
    $cliente = (new ClienteDAO())->buscarPorId($clienteId);
    $atual = readline("Senha atual: ");
    if (!$cliente || !password_verify($atual, $cliente->getSenha())) {
        echo "Senha atual incorreta!\n";
        return;
    }
    $nova = readline("Nova senha: ");
    $confirmar = readline("Confirmar nova senha: ");
    if ($nova === '' || $nova !== $confirmar) {
        echo "As senhas nao correspondem!\n";
        return;
    }
    (new ClienteDAO())->alterarSenha($clienteId, $nova);
    echo "Senha alterada com sucesso!\n";
}

function depositar(int $clienteId)
{
    $dao = new ContaDAO();
    $conta = $dao->buscarPorCliente($clienteId);
    if (!$conta || !$conta->getStatus()) {
        echo "Conta inexistente ou desativada.\n";
        return;
    }
    $valor = (float) str_replace(',', '.', readline("Valor do deposito: R$ "));
    if ($valor <= 0) {
        echo "Valor invalido!\n";
        return;
    }
    $conta->setSaldo($conta->getSaldo() + $valor);
    $dao->atualizar($conta, $clienteId);
    registrarMovimento($clienteId, "Deposito", $valor, "Deposito em conta");
    echo "Deposito realizado! Novo saldo: R$ " . number_format($conta->getSaldo(), 2, ',', '.') . "\n";
}

function sacar(int $clienteId)
{
    $dao = new ContaDAO();
    $conta = $dao->buscarPorCliente($clienteId);
    if (!$conta || !$conta->getStatus()) {
        echo "Conta inexistente ou desativada.\n";
        return;
    }
    $valor = (float) str_replace(',', '.', readline("Valor do saque: R$ "));
    if ($valor <= 0) {
        echo "Valor invalido!\n";
        return;
    }
    if ($valor > $conta->getSaldo()) {
        echo "Saldo insuficiente!\n";
        return;
    }
    $conta->setSaldo($conta->getSaldo() - $valor);
    $dao->atualizar($conta, $clienteId);
    registrarMovimento($clienteId, "Saque", $valor, "Saque em conta");
    echo "Saque realizado! Novo saldo: R$ " . number_format($conta->getSaldo(), 2, ',', '.') . "\n";
}

function consultarSaldo(int $clienteId)
{
    $conta = (new ContaDAO())->buscarPorCliente($clienteId);
    if ($conta) echo "Seu saldo e: R$ " . number_format($conta->getSaldo(), 2, ',', '.') . "\n";
    else echo "Conta nao encontrada.\n";
}

function consultarLimiteDeCredito(int $clienteId)
{
    $conta = (new ContaDAO())->buscarPorCliente($clienteId);
    if ($conta) echo "Seu limite de credito e: R$ " . number_format($conta->getLimiteDeCredito(), 2, ',', '.') . "\n";
    else echo "Conta nao encontrada.\n";
}

function consultarStatus(int $clienteId)
{
    $conta = (new ContaDAO())->buscarPorCliente($clienteId);
    if (!$conta) {
        echo "Conta nao encontrada.\n";
        return;
    }
    echo "Seu status e: " . ($conta->getStatus() ? "Ativada" : "Desativada") . "\n";
}

function ativarConta(int $clienteId)
{
    $conta = (new ContaDAO())->buscarPorCliente($clienteId);
    if (!$conta) {
        echo "Conta nao encontrada.\n";
        return;
    }
    if ($conta->getStatus()) {
        echo "Sua conta ja esta ativada.\n";
        return;
    }
    (new ContaDAO())->atualizarStatus(true, $clienteId);
    echo "Conta ativada com sucesso!\n";
}

function desativarConta(int $clienteId)
{
    $conta = (new ContaDAO())->buscarPorCliente($clienteId);
    if (!$conta) {
        echo "Conta nao encontrada.\n";
        return;
    }
    if (!$conta->getStatus()) {
        echo "Sua conta ja esta desativada.\n";
        return;
    }
    (new ContaDAO())->atualizarStatus(false, $clienteId);
    echo "Conta desativada com sucesso!\n";
}

function transferir(int $clienteId)
{
    $contaDAO = new ContaDAO();
    $origem = $contaDAO->buscarPorCliente($clienteId);
    if (!$origem || !$origem->getStatus()) {
        echo "Sua conta esta indisponivel.\n";
        return;
    }
    $destinoId = (int) readline("ID do cliente que vai receber: ");
    if ($destinoId === $clienteId) {
        echo "Nao e possivel transferir para sua propria conta.\n";
        return;
    }
    $destino = $contaDAO->buscarPorCliente($destinoId);
    if (!$destino || !$destino->getStatus()) {
        echo "Conta de destino nao encontrada ou desativada.\n";
        return;
    }
    $valor = (float) str_replace(',', '.', readline("Valor da transferencia: R$ "));
    if ($valor <= 0 || $valor > $origem->getSaldo()) {
        echo "Valor invalido ou saldo insuficiente.\n";
        return;
    }
    $conexao = Conexao::getConexao();
    try {
        $conexao->beginTransaction();
        $origem->setSaldo($origem->getSaldo() - $valor);
        $destino->setSaldo($destino->getSaldo() + $valor);
        $contaDAO->atualizar($origem, $clienteId);
        $contaDAO->atualizar($destino, $destinoId);
        registrarMovimento($clienteId, "Transferencia enviada", $valor, "Transferencia para cliente {$destinoId}");
        registrarMovimento($destinoId, "Transferencia recebida", $valor, "Transferencia recebida do cliente {$clienteId}");
        $conexao->commit();
        echo "Transferencia realizada com sucesso!\n";
    } catch (Exception $e) {
        if ($conexao->inTransaction()) $conexao->rollBack();
        echo "Nao foi possivel realizar a transferencia.\n";
    }
}

function mostrarTransacoes(array $transacoes)
{
    if (!$transacoes) {
        echo "Nenhuma transacao encontrada.\n";
        return;
    }
    foreach ($transacoes as $t) {
        echo "\nID: {$t['id']} | Tipo: {$t['tipo']} | Valor: R$ " . number_format((float)$t['valor'], 2, ',', '.') . "\n";
        echo "Data: {$t['data']} | Descricao: {$t['descricao']}\n";
    }
}

function registrarTransacao(int $clienteId)
{
    echo "1 - Deposito\n2 - Saque\n3 - Transferencia\n";
    $opcao = (int) readline("Tipo: ");
    $tipos = [1 => "Deposito", 2 => "Saque", 3 => "Transferencia"];
    if (!isset($tipos[$opcao])) {
        echo "Opcao invalida.\n";
        return;
    }
    $valor = (float) str_replace(',', '.', readline("Valor: R$ "));
    if ($valor <= 0) {
        echo "Valor invalido.\n";
        return;
    }
    $descricao = readline("Descricao: ");
    registrarMovimento($clienteId, $tipos[$opcao], $valor, $descricao);
    echo "Transacao registrada. (Esse registro manual nao altera o saldo.)\n";
}

function consultarTransacao(int $clienteId)
{
    $id = (int) readline("ID da transacao: ");
    $t = (new TransacaoDAO())->buscarPorId($id, $clienteId);
    if (!$t) {
        echo "Transacao nao encontrada.\n";
        return;
    }
    mostrarTransacoes([$t]);
}

function mostrarExtrato(int $clienteId)
{
    echo "\n===== EXTRATO BANCARIO =====\n";
    mostrarTransacoes((new TransacaoDAO())->listar($clienteId));
}

function consultarPorData(int $clienteId)
{
    $data = readline("Data (AAAA-MM-DD): ");
    $dt = DateTime::createFromFormat('Y-m-d', $data);
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        echo "Data invalida.\n";
        return;
    }
    mostrarTransacoes((new TransacaoDAO())->buscarPorData($data, $clienteId));
}

function consultarPorTipo(int $clienteId)
{
    echo "1 - Deposito\n2 - Saque\n3 - Transferencia enviada\n4 - Transferencia recebida\n";
    $opcao = (int) readline("Tipo: ");
    $tipos = [1 => "Deposito", 2 => "Saque", 3 => "Transferencia enviada", 4 => "Transferencia recebida"];
    if (!isset($tipos[$opcao])) {
        echo "Opcao invalida.\n";
        return;
    }
    mostrarTransacoes((new TransacaoDAO())->buscarPorTipo($tipos[$opcao], $clienteId));
}

function novoMenu(int $clienteId)
{
    do {
        echo "\n===== MENU DA CONTA =====\n";
        echo "1 - Atualizar dados\n2 - Alterar senha\n3 - Depositar\n4 - Sacar\n5 - Transferir\n6 - Consultar saldo\n7 - Consultar limite de credito\n8 - Consultar status\n9 - Ativar conta\n10 - Desativar conta\n11 - Registrar transacao manual\n12 - Consultar transacao\n13 - Mostrar extrato\n14 - Consultar por data\n15 - Consultar por tipo\n0 - Sair da conta\n";
        $opcao = (int) readline("Opcao: ");
        switch ($opcao) {
            case 1:
                atualizarConta($clienteId);
                break;
            case 2:
                alterarSenha($clienteId);
                break;
            case 3:
                depositar($clienteId);
                break;
            case 4:
                sacar($clienteId);
                break;
            case 5:
                transferir($clienteId);
                break;
            case 6:
                consultarSaldo($clienteId);
                break;
            case 7:
                consultarLimiteDeCredito($clienteId);
                break;
            case 8:
                consultarStatus($clienteId);
                break;
            case 9:
                ativarConta($clienteId);
                break;
            case 10:
                desativarConta($clienteId);
                break;
            case 11:
                registrarTransacao($clienteId);
                break;
            case 12:
                consultarTransacao($clienteId);
                break;
            case 13:
                mostrarExtrato($clienteId);
                break;
            case 14:
                consultarPorData($clienteId);
                break;
            case 15:
                consultarPorTipo($clienteId);
                break;
            case 0:
                echo "Saindo da conta...\n";
                break;
            default:
                echo "Opcao invalida!\n";
        }
    } while ($opcao !== 0);
}

try {
    $opcao = 0;
    do {
        echo "\n===== SISTEMA BANCARIO =====\n";
        echo "1 - Cadastrar cliente\n2 - Login\n3 - Listar clientes\n4 - Buscar cliente por ID\n5 - Excluir cliente\n0 - Sair\n";
        $opcao = (int) readline("Opcao: ");
        switch ($opcao) {
            case 1:
                cadastrarCliente();
                break;
            case 2:
                $email = trim(readline("Email: "));
                $senha = readline("Senha: ");
                $cliente = (new ClienteDAO())->fazerLogin($email, $senha);
                if ($cliente) {
                    echo "Login realizado! Bem-vindo(a), {$cliente->getNome()}.\n";
                    novoMenu($cliente->getId());
                } else echo "Email ou senha incorretos.\n";
                break;
            case 3:
                listarClientes();
                break;
            case 4:
                buscarCliente();
                break;
            case 5:
                excluirCliente();
                break;
            case 0:
                echo "Encerrando sistema...\n";
                break;
            default:
                echo "Opcao invalida!\n";
        }
    } while ($opcao !== 0);
} catch (PDOException $e) {
    echo "Erro ao acessar o banco de dados. Confira o banco, usuario e senha no arquivo Util/Conexao.php.\n";
}
