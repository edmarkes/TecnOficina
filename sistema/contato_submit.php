<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Criar tabela de contatos
$db->exec("CREATE TABLE IF NOT EXISTS contatos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL,
  email TEXT NOT NULL,
  telefone TEXT DEFAULT '',
  assunto TEXT NOT NULL,
  mensagem TEXT NOT NULL,
  status TEXT DEFAULT 'novo',
  data_envio TEXT DEFAULT (datetime('now','-3 hours')),
  data_resposta TEXT DEFAULT NULL,
  resposta_texto TEXT DEFAULT NULL
)");

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = trim($_POST['nome'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $telefone = trim($_POST['telefone'] ?? '');
  $assunto = trim($_POST['assunto'] ?? '');
  $mensagem = trim($_POST['mensagem'] ?? '');
  $aceita = $_POST['aceita'] ?? '';
  
  // Validação
  if (!$nome || !$email || !$assunto || !$mensagem) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Preencha todos os campos obrigatórios']);
    exit;
  }
  
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'E-mail inválido']);
    exit;
  }
  
  if (!$aceita) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Você precisa aceitar receber comunicações']);
    exit;
  }
  
  if (strlen($mensagem) < 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Mensagem muito curta (mínimo 10 caracteres)']);
    exit;
  }
  
  // Escapar dados
  $nome = SQLite3::escapeString($nome);
  $email = SQLite3::escapeString($email);
  $telefone = SQLite3::escapeString($telefone);
  $assunto = SQLite3::escapeString($assunto);
  $mensagem = SQLite3::escapeString($mensagem);
  $newsletter = $aceita ? 1 : 0;

  // Adicionar coluna newsletter se nao existir
  @$db->exec("ALTER TABLE contatos ADD COLUMN newsletter INTEGER DEFAULT 0");

  // Inserir no banco
  $stmt = $db->prepare("
    INSERT INTO contatos (nome, email, telefone, assunto, mensagem, newsletter)
    VALUES (?, ?, ?, ?, ?, ?)
  ");
  $stmt->bindValue(1, $nome, SQLITE3_TEXT);
  $stmt->bindValue(2, $email, SQLITE3_TEXT);
  $stmt->bindValue(3, $telefone, SQLITE3_TEXT);
  $stmt->bindValue(4, $assunto, SQLITE3_TEXT);
  $stmt->bindValue(5, $mensagem, SQLITE3_TEXT);
  $stmt->bindValue(6, $newsletter, SQLITE3_INTEGER);
  
  if ($stmt->execute()) {
    $contato_id = $db->lastInsertRowid();
    
    // Enviar email de confirmação
    $para = $email;
    $assunto_email = "Confirmação: Mensagem recebida - TecnOficina";
    
    $corpo = "
    <html>
    <head>
    <meta charset='UTF-8'>
    <style>
      body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
      .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f5f5f5; border-radius: 8px; }
      .header { background: #00E5FF; color: #000; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
      .content { background: #fff; padding: 20px; }
      .footer { background: #333; color: #fff; padding: 15px; text-align: center; font-size: 12px; border-radius: 0 0 8px 8px; }
      .campo { margin-bottom: 15px; }
      .label { font-weight: bold; color: #00E5FF; }
    </style>
    </head>
    <body>
    <div class='container'>
      <div class='header'>
        <h1>✓ Mensagem Recebida!</h1>
      </div>
      <div class='content'>
        <p>Olá <strong>" . htmlspecialchars(substr($nome, 0, 50)) . "</strong>,</p>
        
        <p>Obrigado por entrar em contato conosco! Recebemos sua mensagem e en breve um membro da nossa equipe responderá.</p>
        
        <div style='background: #f9f9f9; padding: 15px; border-radius: 6px; margin: 20px 0;'>
          <p class='label'>Resumo da sua mensagem:</p>
          <div class='campo'>
            <strong>ID:</strong> #" . $contato_id . "
          </div>
          <div class='campo'>
            <strong>Assunto:</strong> " . htmlspecialchars($assunto) . "
          </div>
          <div class='campo'>
            <strong>Data:</strong> " . date('d/m/Y H:i') . "
          </div>
        </div>
        
        <p><strong>Tempo de resposta:</strong> Geralmente respondemos em até 24 horas úteis.</p>
        
        <p style='color: #666; font-size: 12px; margin-top: 30px;'>
          Se você não enviou essa mensagem, por favor ignore este email.
        </p>
      </div>
      <div class='footer'>
        <p>TecnOficina © 2024 | www.tecnoficina.com.br</p>
      </div>
    </div>
    </body>
    </html>
    ";
    
    // Headers para email HTML
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: contato@tecnoficina.com.br\r\n";
    $headers .= "Reply-To: contato@tecnoficina.com.br\r\n";
    
    // Enviar email (descomente quando tiver email configurado no servidor)
    // mail($para, $assunto_email, $corpo, $headers);
    
    // Enviar email para admin também
    $admin_email = "admin@tecnoficina.com.br";
    $assunto_admin = "Novo Contato: " . $assunto;
    $corpo_admin = "
    <html>
    <head><meta charset='UTF-8'></head>
    <body>
    <h2>Novo Contato Recebido</h2>
    <p><strong>Nome:</strong> " . htmlspecialchars($nome) . "</p>
    <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
    <p><strong>Telefone:</strong> " . htmlspecialchars($telefone ?: 'Não informado') . "</p>
    <p><strong>Assunto:</strong> " . htmlspecialchars($assunto) . "</p>
    <p><strong>Mensagem:</strong></p>
    <blockquote>" . nl2br(htmlspecialchars($mensagem)) . "</blockquote>
    <p><strong>ID:</strong> #" . $contato_id . "</p>
    <p><a href='admin-painel.php?tab=contatos'>Ver no Painel Admin</a></p>
    </body>
    </html>
    ";
    
    // mail($admin_email, $assunto_admin, $corpo_admin, $headers);
    
    echo json_encode([
      'success' => true,
      'message' => 'Mensagem enviada com sucesso! Responderemos em breve.',
      'contato_id' => $contato_id
    ]);
  } else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao enviar mensagem. Tente novamente.']);
  }
} else {
  http_response_code(405);
  echo json_encode(['success' => false, 'message' => 'Método não permitido']);
}
?>
