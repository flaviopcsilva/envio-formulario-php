<?php

$envPath = __DIR__ . '/.env';
if (!is_file($envPath)) {
    exit('Arquivo .env não encontrado.');
}

$env = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
$smtpUsername = trim((string) ($env['MAIL_USERNAME'] ?? ''));
$smtpPassword = trim((string) ($env['MAIL_PASSWORD'] ?? ''));
$destinatario = trim((string) ($env['MAIL_TO'] ?? $smtpUsername));

if ($smtpUsername === '' || $smtpPassword === '') {
    exit('Configure MAIL_USERNAME e MAIL_PASSWORD no arquivo .env.');
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$sexo = trim($_POST['sexo'] ?? '');
$cidade = trim($_POST['cidade'] ?? '');
$idade = filter_input(INPUT_POST, 'idade', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 120],
]);
$mensagem = trim($_POST['mensagem'] ?? '');

// Aceita tanto name="temas[]" (array) quanto name="temas" (string única)
$temasBrutos = $_POST['temas'] ?? [];
if (!is_array($temasBrutos)) {
    $temasBrutos = $temasBrutos !== '' ? [$temasBrutos] : [];
}
$temas = array_map(static fn($item) => trim((string) $item), $temasBrutos);
$temas = array_filter($temas, static fn($item) => $item !== '');

$cidadesValidas = [
    'sao_paulo' => 'São Paulo',
    'rio_de_janeiro' => 'Rio de Janeiro',
    'belo_horizonte' => 'Belo Horizonte',
    'curitiba' => 'Curitiba',
    'porto_alegre' => 'Porto Alegre',
];

$sexosValidos = [
    'masculino' => 'Masculino',
    'feminino' => 'Feminino',
];

$temasLabels = [
    'historia' => 'História e personagens',
    'curiosidades' => 'Curiosidades e bastidores',
    'eventos' => 'Eventos e lançamentos',
];

$erros = [];

if ($nome === '') {
    $erros[] = 'O campo Nome é obrigatório.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um endereço de e-mail válido.';
}
if (!array_key_exists($sexo, $sexosValidos)) {
    $erros[] = 'Selecione um sexo válido.';
}
if (!array_key_exists($cidade, $cidadesValidas)) {
    $erros[] = 'Selecione uma cidade válida.';
}
if ($idade === false || $idade === null) {
    $erros[] = 'Informe uma idade válida entre 1 e 120.';
}

if (!empty($erros)) {
    echo '<h2>Corrija os erros abaixo:</h2><ul>';
    foreach ($erros as $erro) {
        echo '<li>' . e($erro) . '</li>';
    }
    echo '</ul><p><a href="javascript:history.back()">Voltar ao formulário</a></p>';
    exit;
}

$sexoTexto = $sexosValidos[$sexo];
$cidadeTexto = $cidadesValidas[$cidade];
$temasTexto = !empty($temas)
    ? implode(', ', array_map(static fn($t) => $temasLabels[$t] ?? $t, $temas))
    : 'Nenhum selecionado';
$mensagemTexto = $mensagem !== '' ? $mensagem : '(Não informada)';

$mail = new PHPMailer(true);

try {
    // Configure com os dados do seu servidor SMTP
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUsername;
    $mail->Password = $smtpPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($smtpUsername, 'Harry Potter Fã');
    // Cópia (CC) para o e-mail preenchido no formulário
    
    $mail->addAddress($destinatario);
    $mail->addCC($email, $nome);
    $mail->addReplyTo($email, $nome);

    $mail->isHTML(true);
    $mail->Subject = 'Novo cadastro de fã: ' . $nome;

    $mail->Body = '
        <h2>Novo envio - Harry Potter Fã</h2>
        <p><strong>Nome:</strong> ' . e($nome) . '</p>
        <p><strong>Email:</strong> ' . e($email) . '</p>
        <p><strong>Sexo:</strong> ' . e($sexoTexto) . '</p>
        <p><strong>Cidade:</strong> ' . e($cidadeTexto) . '</p>
        <p><strong>Idade:</strong> ' . e((string) $idade) . '</p>
        <p><strong>Temas de interesse:</strong> ' . e($temasTexto) . '</p>
        <p><strong>Sugestões:</strong><br>' . nl2br(e($mensagemTexto)) . '</p>
    ';

    $mail->AltBody = "Novo envio - Harry Potter Fã\n"
        . "Nome: {$nome}\n"
        . "Email: {$email}\n"
        . "Sexo: {$sexoTexto}\n"
        . "Cidade: {$cidadeTexto}\n"
        . "Idade: {$idade}\n"
        . "Temas de interesse: {$temasTexto}\n"
        . "Sugestões:\n{$mensagemTexto}\n";

    $mail->send();
    echo '<h2>Dados enviados por e-mail com sucesso!</h2>';
    echo '<p><a href="javascript:history.back()">Voltar</a></p>';
} catch (Exception $ex) {
    error_log('Erro ao enviar e-mail: ' . $mail->ErrorInfo);
    echo '<h2>Não foi possível enviar o e-mail no momento.</h2>';
    echo '<p><a href="javascript:history.back()">Voltar</a></p>';
}