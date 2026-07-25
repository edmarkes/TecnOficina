# _Controls - Componentes Reutilizáveis

## 📖 Índice

Biblioteca de componentes HTML/CSS/JS prontos para usar em qualquer página do TecnOficina.

### Componentes Disponíveis

1. **Botões** (`buttons/`)
   - Botão primário, secundário, sucesso, perigo
   - Botões com ícones
   - Estados: normal, hover, disabled

2. **Badges** (`badges/`)
   - Badge para status (premium, gratuito, contribuidor, moderador)
   - Cores padronizadas
   - Tamanhos variados

3. **Formulários** (`forms/`)
   - Grupos de input
   - Validação em tempo real
   - Mensagens de erro/sucesso

4. **Tabelas** (`tables/`)
   - Tabela responsiva
   - Linha ativa/hover
   - Paginação

5. **Cards** (`cards/`)
   - Card básico (header, body, footer)
   - Card com imagem
   - Card interativo

6. **Modais** (`modals/`)
   - Modal simples
   - Modal com confirmação
   - Modal com formulário

---

## 🎯 Como Usar

### 1. Copiar HTML
Abra o arquivo `.html` do componente que quer usar:
```bash
_Controls/buttons/buttons.html
```

Copie a estrutura desejada.

### 2. Incluir CSS
Adicione no `<head>` da sua página:
```html
<link rel="stylesheet" href="../_Controls/buttons/buttons.css">
```

### 3. Adaptar Classes
Modifique as classes conforme necessário para seu layout.

### 4. Adicionar JavaScript (se necessário)
Alguns componentes usam JS. Copie do arquivo correspondente.

---

## 📋 Exemplo Prático

### Antes
```html
<button>Clique aqui</button>
```

### Depois
```html
<!-- Include CSS -->
<link rel="stylesheet" href="../_Controls/buttons/buttons.css">

<!-- Use componente -->
<button class="btn btn-primary">
  <i class="fas fa-check"></i> Salvar
</button>
```

---

## 🎨 Paleta de Cores

| Classe | Cor | Uso |
|--------|-----|-----|
| `.btn-primary` | Ciano (#00E5FF) | Ações principais |
| `.btn-success` | Verde (#4CAF50) | Confirmação/Sucesso |
| `.btn-warning` | Laranja (#FF9800) | Avisos |
| `.btn-danger` | Vermelho (#F44336) | Exclusão/Erro |
| `.btn-outline` | Transparente | Ações secundárias |

---

## 🔧 Customização

Cada componente tem variáveis CSS que podem ser sobrescrevidas:

```css
:root {
  --primary: #00E5FF;
  --success: #4CAF50;
  --warning: #FF9800;
  --danger: #F44336;
  --text-primary: #e0e0e0;
  --text-secondary: #999;
  --bg-primary: #0f0f1a;
  --bg-card: #1a1a2e;
}
```

---

## 📝 Notas

- Todos os componentes usam Font Awesome 6.5.0
- Suporta tema escuro/claro (data-theme)
- Responsivo para mobile (media queries)
- Acessível (ARIA labels, semantic HTML)

---

**Última atualização:** July 20, 2026
