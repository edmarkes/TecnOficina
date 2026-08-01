<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$db_path = __DIR__ . '/db/downloads.sqlite';
$db = new SQLite3($db_path);

// Criar tabelas do forum
$db->exec("CREATE TABLE IF NOT EXISTS forum_categorias (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nome TEXT NOT NULL UNIQUE,
  slug TEXT UNIQUE,
  descricao TEXT,
  icon TEXT DEFAULT 'fas fa-comments'
)");

$db->exec("CREATE TABLE IF NOT EXISTS forum_topicos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  categoria_id INTEGER,
  usuario_id INTEGER,
  autor TEXT NOT NULL,
  titulo TEXT NOT NULL,
  descricao TEXT NOT NULL,
  tags TEXT DEFAULT '',
  visualizacoes INTEGER DEFAULT 0,
  status TEXT DEFAULT 'ativo',
  criado_em TEXT DEFAULT (datetime('now','-3 hours')),
  atualizado_em TEXT,
  FOREIGN KEY (categoria_id) REFERENCES forum_categorias(id)
)");

$db->exec("CREATE TABLE IF NOT EXISTS forum_respostas (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  topico_id INTEGER,
  usuario_id INTEGER,
  autor TEXT NOT NULL,
  conteudo TEXT NOT NULL,
  parent_id INTEGER DEFAULT NULL,
  votos INTEGER DEFAULT 0,
  criado_em TEXT DEFAULT (datetime('now','-3 hours')),
  FOREIGN KEY (topico_id) REFERENCES forum_topicos(id),
  FOREIGN KEY (parent_id) REFERENCES forum_respostas(id)
)");

$db->exec("CREATE TABLE IF NOT EXISTS forum_votos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  usuario_id INTEGER,
  resposta_id INTEGER,
  valor INTEGER DEFAULT 1,
  criado_em TEXT DEFAULT (datetime('now','-3 hours')),
  UNIQUE (usuario_id, resposta_id)
)");

// Inserir categorias padrão (se vazio)
$result = $db->querySingle("SELECT COUNT(*) as cnt FROM forum_categorias");
if ($result == 0) {
  $categorias = [
    ['Programação', 'programacao', 'Dúvidas e discussões sobre linguagens de programação', 'fas fa-code'],
    ['Hardware', 'hardware', 'Discusses sobre componentes e configurações de hardware', 'fas fa-microchip'],
    ['Redes', 'redes', 'Tópicos sobre redes, WiFi, internet e telecomunicações', 'fas fa-network-wired'],
    ['Servidor', 'servidor', 'Administração de servidores, deployment e DevOps', 'fas fa-server'],
    ['Geral', 'geral', 'Discussões gerais sobre tecnologia', 'fas fa-comments']
  ];
  
  foreach ($categorias as $cat) {
    $stmt = $db->prepare("INSERT INTO forum_categorias (nome, slug, descricao, icon) VALUES (?, ?, ?, ?)");
    $stmt->bindValue(1, $cat[0], SQLITE3_TEXT);
    $stmt->bindValue(2, $cat[1], SQLITE3_TEXT);
    $stmt->bindValue(3, $cat[2], SQLITE3_TEXT);
    $stmt->bindValue(4, $cat[3], SQLITE3_TEXT);
    $stmt->execute();
  }
}

// Obter ação
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// LISTAR tópicos
if ($action === 'listar') {
  $categoria = $_GET['categoria'] ?? 'todas';
  
  if ($categoria === 'todas') {
    $result = $db->query("
      SELECT 
        t.id, t.titulo, t.descricao, t.autor, 
        SUBSTR(t.autor, 1, 1) as autor_inicial,
        t.criado_em, t.visualizacoes,
        COUNT(r.id) as respostas_count
      FROM forum_topicos t
      LEFT JOIN forum_respostas r ON t.id = r.topico_id
      WHERE t.status = 'ativo'
      GROUP BY t.id
      ORDER BY t.criado_em DESC
      LIMIT 50
    ");
  } else {
    $stmt = $db->prepare("
      SELECT 
        t.id, t.titulo, t.descricao, t.autor,
        SUBSTR(t.autor, 1, 1) as autor_inicial,
        t.criado_em, t.visualizacoes,
        COUNT(r.id) as respostas_count
      FROM forum_topicos t
      LEFT JOIN forum_categorias c ON t.categoria_id = c.id
      LEFT JOIN forum_respostas r ON t.id = r.topico_id
      WHERE t.status = 'ativo' AND c.slug = ?
      GROUP BY t.id
      ORDER BY t.criado_em DESC
      LIMIT 50
    ");
    $stmt->bindValue(1, $categoria, SQLITE3_TEXT);
    $result = $stmt->execute();
  }
  
  $topicos = [];
  while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $topicos[] = $row;
  }
  
  echo json_encode(['success' => true, 'topicos' => $topicos]);
  exit;
}

// CRIAR novo tópico
if ($action === 'criar_topico') {
  if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Você precisa estar logado']);
    exit;
  }
  
  $categoria = $_POST['categoria'] ?? 'geral';
  $titulo = $_POST['titulo'] ?? '';
  $descricao = $_POST['descricao'] ?? '';
  $tags = $_POST['tags'] ?? '';
  
  if (!$titulo || !$descricao) {
    echo json_encode(['success' => false, 'message' => 'Título e descrição são obrigatórios']);
    exit;
  }
  
  // Obter categoria_id
  $stmt = $db->prepare("SELECT id FROM forum_categorias WHERE slug = ?");
  $stmt->bindValue(1, $categoria, SQLITE3_TEXT);
  $catResult = $stmt->execute();
  $catRow = $catResult->fetchArray(SQLITE3_ASSOC);
  $categoria_id = $catRow['id'] ?? 1;
  
  // Inserir tópico
  $stmt = $db->prepare("
    INSERT INTO forum_topicos (categoria_id, usuario_id, autor, titulo, descricao, tags)
    VALUES (?, ?, ?, ?, ?, ?)
  ");
  $stmt->bindValue(1, $categoria_id, SQLITE3_INTEGER);
  $stmt->bindValue(2, $_SESSION['usuario_id'], SQLITE3_INTEGER);
  $stmt->bindValue(3, $_SESSION['usuario_nome'] ?? 'Anônimo', SQLITE3_TEXT);
  $stmt->bindValue(4, $titulo, SQLITE3_TEXT);
  $stmt->bindValue(5, $descricao, SQLITE3_TEXT);
  $stmt->bindValue(6, $tags, SQLITE3_TEXT);
  
  if ($stmt->execute()) {
    $topico_id = $db->lastInsertRowid();
    echo json_encode(['success' => true, 'message' => 'Tópico criado com sucesso', 'topico_id' => $topico_id]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Erro ao criar tópico']);
  }
  exit;
}

// OBTER tópico específico
if ($action === 'obter_topico') {
  $topico_id = (int)($_GET['topico_id'] ?? 0);
  
  // Incrementar visualizações
  $db->exec("UPDATE forum_topicos SET visualizacoes = visualizacoes + 1 WHERE id = $topico_id");
  
  // Obter tópico
  $stmt = $db->prepare("SELECT * FROM forum_topicos WHERE id = ?");
  $stmt->bindValue(1, $topico_id, SQLITE3_INTEGER);
  $result = $stmt->execute();
  $topico = $result->fetchArray(SQLITE3_ASSOC);
  
  if (!$topico) {
    echo json_encode(['success' => false, 'message' => 'Tópico não encontrado']);
    exit;
  }
  
  // Obter respostas
  $result = $db->query("
    SELECT * FROM forum_respostas 
    WHERE topico_id = $topico_id
    ORDER BY criado_em ASC
  ");
  
  $respostas = [];
  while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $respostas[] = $row;
  }
  
  echo json_encode(['success' => true, 'topico' => $topico, 'respostas' => $respostas]);
  exit;
}

// CRIAR resposta
if ($action === 'criar_resposta') {
  if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Você precisa estar logado']);
    exit;
  }
  
  $topico_id = (int)($_POST['topico_id'] ?? 0);
  $conteudo = $_POST['conteudo'] ?? '';
  $parent_id = (int)($_POST['parent_id'] ?? 0);
  
  if (!$conteudo) {
    echo json_encode(['success' => false, 'message' => 'Conteúdo é obrigatório']);
    exit;
  }
  
  $stmt = $db->prepare("
    INSERT INTO forum_respostas (topico_id, usuario_id, autor, conteudo, parent_id)
    VALUES (?, ?, ?, ?, ?)
  ");
  $stmt->bindValue(1, $topico_id, SQLITE3_INTEGER);
  $stmt->bindValue(2, $_SESSION['usuario_id'], SQLITE3_INTEGER);
  $stmt->bindValue(3, $_SESSION['usuario_nome'] ?? 'Anônimo', SQLITE3_TEXT);
  $stmt->bindValue(4, $conteudo, SQLITE3_TEXT);
  $stmt->bindValue(5, $parent_id === 0 ? null : $parent_id, SQLITE3_INTEGER);
  
  if ($stmt->execute()) {
    $resposta_id = $db->lastInsertRowid();
    echo json_encode(['success' => true, 'message' => 'Resposta criada', 'resposta_id' => $resposta_id]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Erro ao criar resposta']);
  }
  exit;
}

// VOTAR em resposta
if ($action === 'votar') {
  if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Você precisa estar logado']);
    exit;
  }
  
  $resposta_id = (int)($_POST['resposta_id'] ?? 0);
  $valor = (int)($_POST['valor'] ?? 1);
  
  // Verificar se já votou
  $stmt = $db->prepare("SELECT id FROM forum_votos WHERE usuario_id = ? AND resposta_id = ?");
  $stmt->bindValue(1, $_SESSION['usuario_id'], SQLITE3_INTEGER);
  $stmt->bindValue(2, $resposta_id, SQLITE3_INTEGER);
  $result = $stmt->execute();
  
  if ($result->fetchArray(SQLITE3_ASSOC)) {
    echo json_encode(['success' => false, 'message' => 'Você já votou nessa resposta']);
    exit;
  }
  
  $stmt = $db->prepare("INSERT INTO forum_votos (usuario_id, resposta_id, valor) VALUES (?, ?, ?)");
  $stmt->bindValue(1, $_SESSION['usuario_id'], SQLITE3_INTEGER);
  $stmt->bindValue(2, $resposta_id, SQLITE3_INTEGER);
  $stmt->bindValue(3, $valor, SQLITE3_INTEGER);
  
  if ($stmt->execute()) {
    // Atualizar votos da resposta
    $db->exec("UPDATE forum_respostas SET votos = votos + $valor WHERE id = $resposta_id");
    echo json_encode(['success' => true,'message' => 'Voto registrado']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Erro ao registrar voto']);
  }
  exit;
}

echo json_encode(['success' => false, 'message' => 'Ação não reconhecida']);
?>
