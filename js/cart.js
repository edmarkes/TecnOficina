/* TecnOficina - Carrinho + Checkout */
var CART_KEY = 'tecnoficina-cart';
var ORDERS_KEY = 'tecnoficina-orders';
var MOCK_MODE = true;

var PC_PRODUTOS = [
  {id:'techstart',nome:'TechStart',nivel:'Basico',desc:'Ideal para uso doméstico, navegação, estudos e escritório.',preco:2250,pecas:1850,montagem:400,especs:[
    {label:'Processador',val:'Intel Core i3-12100 (4.3GHz, 4C/8T, UHD 730)'},
    {label:'Placa-mãe',val:'H610M DDR4 LGA 1700 (M.2 PCIe NVMe)'},
    {label:'Memória RAM',val:'8GB DDR4 3200MHz (expansível até 32GB)'},
    {label:'Armazenamento',val:'SSD 240GB SATA III'},
    {label:'Fonte',val:'450W 80 Plus Bronze PFC Ativo'},
    {label:'Gabinete',val:'Gabinete Office Micro-ATX + Cooler Box'}
  ],imagem:'fas fa-microchip'},
  {id:'techhome',nome:'TechHome',nivel:'Intermediario',desc:'Perfeito para multitarefa avançada, home office intenso e planilhas pesadas.',preco:3030,pecas:2630,montagem:400,especs:[
    {label:'Processador',val:'Intel Core i5-12400 (4.4GHz, 6C/12T, UHD 730)'},
    {label:'Placa-mãe',val:'B660M / B760M DDR4 LGA 1700 (2x M.2 NVMe)'},
    {label:'Memória RAM',val:'16GB DDR4 3200MHz Dual Channel (2x8GB)'},
    {label:'Armazenamento',val:'SSD 512GB M.2 NVMe PCIe 3.0/4.0 (~3000MB/s)'},
    {label:'Fonte',val:'550W 80 Plus Bronze PFC Ativo'},
    {label:'Gabinete',val:'Gabinete Mid-Tower Mesh + Air Cooler 120mm'}
  ],imagem:'fas fa-microchip'},
  {id:'techwork',nome:'TechWork',nivel:'Profissional',desc:'Para profissionais que precisam de desempenho em edição de vídeo, CAD, engenharia e desenvolvimento.',preco:5600,pecas:5200,montagem:400,especs:[
    {label:'Processador',val:'Intel Core i5-13400 (4.6GHz, 10C/16T, UHD 730)'},
    {label:'Placa-mãe',val:'B760M DDR4/DDR5 (4 slots, VRM robusto)'},
    {label:'Memória RAM',val:'32GB DDR5 5600MHz (2x16GB, expansível até 128GB)'},
    {label:'Armazenamento',val:'SSD 1TB M.2 NVMe PCIe 4.0 (~5000MB/s)'},
    {label:'Placa de Vídeo',val:'NVIDIA GeForce RTX 3050 6GB GDDR6'},
    {label:'Fonte',val:'600W 80 Plus Bronze PFC Ativo'},
    {label:'Gabinete',val:'Gabinete ATX Mesh 3x Fans + Air Cooler Dual-Fan'}
  ],imagem:'fas fa-microchip'},
  {id:'techpro',nome:'TechPro',nivel:'Gamer',desc:'Para gamers e entusiastas. Roda jogos AAA em alta taxa de quadros com Ray Tracing e DLSS.',preco:10620,pecas:10220,montagem:400,especs:[
    {label:'Processador',val:'Intel Core i7-13700F (5.4GHz, 16C/24T)'},
    {label:'Placa-mãe',val:'B760 / Z790 DDR5 LGA 1700 (Wi-Fi 6E, PCIe 5.0)'},
    {label:'Memória RAM',val:'64GB DDR5 5600MHz High-Speed (2x32GB)'},
    {label:'Armazenamento',val:'2x SSD 1TB M.2 NVMe PCIe 4.0 (~7000MB/s)'},
    {label:'Placa de Vídeo',val:'NVIDIA GeForce RTX 4060 Ti 8GB GDDR6'},
    {label:'Fonte',val:'750W 80 Plus Gold Modular (PCIe 5.0)'},
    {label:'Gabinete',val:'Gabinete Aquário ARGB + Water Cooler 240mm'}
  ],imagem:'fas fa-microchip'},
  {id:'techultra',nome:'TechUltra',nivel:'Servidor',desc:'Servidor de alto desempenho para pequenas e médias empresas.',preco:9160,pecas:8760,montagem:400,especs:[
    {label:'Processador',val:'Intel Core i7-13700 / Xeon E (5.2GHz, 16C/24T, vPro)'},
    {label:'Placa-mãe',val:'Workstation W680 / Z790 DDR5 (Dual LAN 2.5G)'},
    {label:'Memória RAM',val:'64GB DDR5 5200MHz Server Grade (2x32GB, ECC)'},
    {label:'Armazenamento 1',val:'2x SSD 1TB NVMe Datacenter (RAID 1 - espelhamento)'},
    {label:'Armazenamento 2',val:'HD 2TB SATA III Enterprise 7200RPM (Backup)'},
    {label:'Rede',val:'Placa PCIe Dual Port 2.5GbE / 1GbE Intel'},
    {label:'Fonte',val:'650W 80 Plus Gold Server Grade (24/7)'},
    {label:'Gabinete',val:'Gabinete Server 4U + Air Cooler Heavy Duty'}
  ],imagem:'fas fa-server'}
];

var cart = JSON.parse(localStorage.getItem(CART_KEY) || '[]');

function saveCart() { localStorage.setItem(CART_KEY, JSON.stringify(cart)); updateCartUI(); }

function updateCartUI() {
  var cnt = cart.reduce(function(s,i){ return s+(i.qty||1); },0);
  var el = document.getElementById('cartCount');
  if (el) { el.textContent = cnt; el.style.display = cnt > 0 ? 'flex' : 'none'; }
}

function addToCart(p) {
  var ex = cart.find(function(i){ return i.id === p.id; });
  if (ex) ex.qty = (ex.qty||1)+1; else { p.qty = 1; cart.push(p); }
  saveCart(); showToast('Adicionado ao carrinho!');
}

function toggleCart() {
  var o = document.getElementById('cartOverlay'), d = document.getElementById('cartDrawer');
  var open = !d.classList.contains('open');
  if (open) { o.classList.add('open'); d.classList.add('open'); renderCartItems(); }
  else { o.classList.remove('open'); d.classList.remove('open'); }
}

function renderCartItems() {
  var el = document.getElementById('cartItems');
  if (!cart.length) { el.innerHTML = '<p style="text-align:center;padding:40px;color:var(--text-muted);">Seu carrinho está vazio</p>'; return; }
  var total = 0, html = '';
  cart.forEach(function(p,i){
    total += p.preco * (p.qty||1);
    html += '<div class="cart-item">'+
      '<div class="cart-item-info"><div class="cart-item-name">'+p.nome+'</div><div class="cart-item-qty">Qtd: '+(p.qty||1)+'</div></div>'+
      '<div class="cart-item-price">R$ '+(p.preco*(p.qty||1)).toFixed(2)+'</div>'+
      '<button class="cart-item-remove" onclick="removeCartItem('+i+')">&times;</button></div>';
  });
  html += '<div class="cart-total"><span>Total</span><span>R$ '+total.toFixed(2)+'</span></div>';
  html += '<div class="cart-actions">';
  html += '<button class="btn btn-success cart-btn-whats" onclick="checkoutWhatsApp()"><i class="fab fa-whatsapp"></i> WhatsApp</button>';
  html += '<button class="btn btn-primary cart-btn-pay" onclick="openCheckout()"><i class="fas fa-credit-card"></i> Pagar Online</button>';
  html += '</div>';
  el.innerHTML = html;
}

function removeCartItem(i) { cart.splice(i,1); saveCart(); renderCartItems(); }

function checkoutWhatsApp() {
  var msg = 'Olá! Gostaria de fazer um pedido:%0A%0A';
  cart.forEach(function(p){ msg += '- '+p.nome+' (x'+p.qty+') - R$ '+(p.preco*p.qty).toFixed(2)+'%0A'; });
  msg += '%0ATotal: R$ '+cart.reduce(function(s,p){return s+p.preco*p.qty;},0).toFixed(2)+'%0A%0AObrigado!';
  window.open('https://wa.me/5521989755488?text='+msg,'_blank');
}

/* ============ CHECKOUT MODAL ============ */
function openCheckout() {
  if (!cart.length) { showToast('Carrinho vazio'); return; }
  var modal = document.getElementById('checkoutModal');
  var overlay = document.getElementById('checkoutOverlay');
  if (!modal || !overlay) return;
  overlay.classList.add('open');
  modal.classList.add('open');
  renderCheckoutSummary();
  switchTab('pix');
  document.body.style.overflow = 'hidden';
}

function closeCheckout() {
  var modal = document.getElementById('checkoutModal');
  var overlay = document.getElementById('checkoutOverlay');
  if (modal) modal.classList.remove('open');
  if (overlay) overlay.classList.remove('open');
  document.body.style.overflow = '';
}

function renderCheckoutSummary() {
  var el = document.getElementById('checkoutSummary');
  if (!el) return;
  var total = 0, html = '';
  cart.forEach(function(p){
    total += p.preco * (p.qty||1);
    html += '<div class="chk-item"><span class="chk-item-name">'+p.nome+' <small>x'+p.qty+'</small></span><span class="chk-item-price">R$ '+(p.preco*(p.qty||1)).toFixed(2)+'</span></div>';
  });
  html += '<div class="chk-total"><span>Total</span><span>R$ '+total.toFixed(2)+'</span></div>';
  el.innerHTML = html;
}

function switchTab(method) {
  document.querySelectorAll('.chk-tab').forEach(function(t){ t.classList.remove('active'); });
  document.querySelectorAll('.chk-panel').forEach(function(p){ p.classList.remove('active'); });
  var tab = document.querySelector('.chk-tab[data-method="'+method+'"]');
  var panel = document.getElementById('chkPanel'+method.charAt(0).toUpperCase()+method.slice(1));
  if (tab) tab.classList.add('active');
  if (panel) panel.classList.add('active');
  if (method === 'pix') gerarMockPix();
  if (method === 'card') calcularParcelas();
  if (method === 'boleto') gerarMockBoleto();
}

function gerarMockPix() {
  var total = cart.reduce(function(s,p){ return s + p.preco*(p.qty||1); }, 0);
  var pixCode = '00020126580014BR.GOV.BCB.PIX0136'+Math.random().toString(36).substring(2,15)+'tecnoficina'+'52040000530398654'+total.toFixed(2).replace('.','')+'5802BR5925TecnOficina Ltda6008BRASILIA62070503***6304ABCD';
  document.getElementById('pixCodeDisplay').value = pixCode;
  document.getElementById('pixValue').textContent = 'R$ '+total.toFixed(2);
  var qrContainer = document.getElementById('pixQRCode');
  qrContainer.innerHTML = '<div style="width:180px;height:180px;margin:0 auto;background:var(--bg-card);border:2px solid var(--border-color);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted);flex-direction:column;gap:8px"><i class="fas fa-qrcode" style="font-size:56px;color:var(--text-muted)"></i><span>QR Code Simulado</span></div>';
  document.getElementById('pixStatus').innerHTML = '<span style="color:var(--text-muted);font-size:13px"><i class="fas fa-clock"></i> Aguardando pagamento...</span>';
}

function copiarPix() {
  var el = document.getElementById('pixCodeDisplay');
  if (!el) return;
  navigator.clipboard.writeText(el.value).then(function(){ showToast('Código PIX copiado!'); }).catch(function(){ el.select(); document.execCommand('copy'); showToast('Código PIX copiado!'); });
}

function simularPagamentoPix() {
  document.getElementById('pixStatus').innerHTML = '<span style="color:var(--success);font-size:14px;font-weight:600"><i class="fas fa-check-circle"></i> Pagamento confirmado!</span>';
  showToast('Pagamento confirmado!');
  finalizarPedido('PIX', 'MOCK-'+Date.now());
}

var selectedParcela = 1;

function calcularParcelas() {
  var total = cart.reduce(function(s,p){ return s + p.preco*(p.qty||1); }, 0);
  var container = document.getElementById('chkParcelas');
  if (!container) return;
  var maxParcelas = 6;
  var pixTotal = total * 0.95;
  var html = '';
  for (var i = 1; i <= maxParcelas; i++) {
    var val = (total / i);
    var ativo = i === 1 ? ' active' : '';
    html += '<div class="chk-parc-row'+ativo+'" data-parc="'+i+'" onclick="selectParcela('+i+')">'+
      '<span class="chk-parc-qty">'+i+'x</span>'+
      '<span class="chk-parc-val">R$ '+val.toFixed(2)+'</span>'+
      '<span class="chk-parc-total">R$ '+total.toFixed(2)+'</span>'+
      (i === 1 ? '<span class="chk-parc-badge">à vista</span>' : '<span class="chk-parc-badge">s/ juros</span>')+
    '</div>';
  }
  html += '<div class="chk-parc-row chk-parc-pix" onclick="selectParcela(0)" data-parc="0">'+
    '<span class="chk-parc-qty"><i class="fas fa-qrcode"></i></span>'+
    '<span class="chk-parc-val">R$ '+pixTotal.toFixed(2)+'</span>'+
    '<span class="chk-parc-total">R$ '+pixTotal.toFixed(2)+'</span>'+
    '<span class="chk-parc-badge">PIX 5% off</span>'+
  '</div>';
  container.innerHTML = html;
  selectedParcela = 1;
}

function selectParcela(parc) {
  document.querySelectorAll('.chk-parc-row').forEach(function(r){ r.classList.remove('active'); });
  var el = document.querySelector('.chk-parc-row[data-parc="'+parc+'"]');
  if (el) el.classList.add('active');
  selectedParcela = parc;
}

function processarCartao() {
  var nome = document.getElementById('chkCardName').value.trim();
  var num = document.getElementById('chkCardNumber').value.replace(/\s/g,'');
  var val = document.getElementById('chkCardExpiry').value.trim();
  var cvv = document.getElementById('chkCardCVV').value.trim();
  if (!nome || num.length < 16 || !val || cvv.length < 3) {
    showToast('Preencha todos os dados do cartão'); return;
  }
  if (MOCK_MODE) {
    var parcela = selectedParcela;
    if (parcela === 0) {
      document.getElementById('cardStatus').innerHTML = '<div style="text-align:center;padding:20px"><i class="fas fa-check-circle" style="font-size:48px;color:var(--success);margin-bottom:12px;display:block"></i><h4 style="color:var(--success);margin-bottom:6px">Pagamento PIX aprovado!</h4><p style="color:var(--text-secondary);font-size:13px">Pagamento no PIX com 5% de desconto confirmado.</p><p style="color:var(--text-muted);font-size:11px">Transação: MOCK-'+Date.now()+'</p></div>';
      showToast('Pagamento PIX aprovado!');
      setTimeout(function(){ finalizarPedido('PIX (cartão)', 'MOCK-'+Date.now()); }, 2000);
      return;
    }
    document.getElementById('cardStatus').innerHTML = '<div style="text-align:center;padding:20px"><i class="fas fa-check-circle" style="font-size:48px;color:var(--success);margin-bottom:12px;display:block"></i><h4 style="color:var(--success);margin-bottom:6px">Cartão aprovado!</h4><p style="color:var(--text-secondary);font-size:13px">Pagamento em '+parcela+'x de R$ '+(cart.reduce(function(s,p){return s+p.preco*(p.qty||1);},0)/parcela).toFixed(2)+' aprovado.</p><p style="color:var(--text-muted);font-size:11px">Transação: MOCK-'+Date.now()+'</p></div>';
    showToast('Cartão aprovado!');
    setTimeout(function(){ finalizarPedido('Cartão', 'MOCK-'+Date.now()); }, 2000);
  }
}

function gerarMockBoleto() {
  var total = cart.reduce(function(s,p){ return s + p.preco*(p.qty||1); }, 0);
  var boletoCode = '34191.23456 67890.123456 78901.234567 1 '+Date.now().toString().slice(-8);
  document.getElementById('boletoCode').textContent = boletoCode;
  document.getElementById('boletoValue').textContent = 'R$ '+total.toFixed(2);
  document.getElementById('boletoDueDate').textContent = new Date(Date.now()+3*86400000).toLocaleDateString('pt-BR');
  document.getElementById('boletoStatus').innerHTML = '<span style="color:var(--text-muted);font-size:13px"><i class="fas fa-clock"></i> Aguardando pagamento...</span>';
}

function downloadBoleto() { showToast('Boleto gerado (simulação)'); }

function finalizarPedido(metodo, transacaoId) {
  var total = cart.reduce(function(s,p){ return s + p.preco*(p.qty||1); }, 0);
  var order = { id: 'P'+(Date.now()+'').slice(-8), date: new Date().toLocaleString('pt-BR'), items: JSON.parse(JSON.stringify(cart)), total: total, metodo: metodo, transacao: transacaoId };
  var orders = JSON.parse(localStorage.getItem(ORDERS_KEY) || '[]');
  orders.push(order);
  localStorage.setItem(ORDERS_KEY, JSON.stringify(orders));
  var msg = 'Pedido confirmado!%0A%0A';
  msg += 'Pedido #'+order.id+'%0A';
  msg += 'Pagamento: '+metodo+'%0A';
  msg += 'Transação: '+transacaoId+'%0A%0A';
  cart.forEach(function(p){ msg += '- '+p.nome+' (x'+p.qty+') - R$ '+(p.preco*p.qty).toFixed(2)+'%0A'; });
  msg += '%0ATotal: R$ '+total.toFixed(2)+'%0A%0AObrigado por comprar na TecnOficina!';
  window.open('https://wa.me/5521989755488?text='+msg,'_blank');
  cart = []; saveCart();
  closeCheckout();
}

function maskCardNumber(el) { var v = el.value.replace(/\D/g,'').substring(0,16); el.value = v.replace(/(\d{4})(?=\d)/g,'$1 '); }
function maskExpiry(el) { var v = el.value.replace(/\D/g,'').substring(0,4); if (v.length > 2) v = v.substring(0,2)+'/'+v.substring(2); el.value = v; }
function maskCVV(el) { el.value = el.value.replace(/\D/g,'').substring(0,4); }

function showToast(msg) {
  var existing = document.querySelector('.toast-cart');
  if (existing) existing.remove();
  var el = document.createElement('div'); el.className = 'toast-cart';
  el.innerHTML = '<i class="fas fa-check-circle"></i><span>'+msg+'</span>';
  document.body.appendChild(el);
  setTimeout(function(){ el.classList.add('show'); }, 10);
  setTimeout(function(){ el.classList.remove('show'); setTimeout(function(){ if (el.parentNode) el.parentNode.removeChild(el); }, 300); }, 3000);
}

function renderProdutos() {
  var grid = document.getElementById('pcGrid');
  if (!grid) return;
  var html = '';
  PC_PRODUTOS.forEach(function(p){
    var tagClass = 'tag-entrada';
    if (p.nivel === 'Intermediario') tagClass = 'tag-basico';
    else if (p.nivel === 'Profissional') tagClass = 'tag-intermediario';
    else if (p.nivel === 'Gamer') tagClass = 'tag-avancado';
    else if (p.nivel === 'Servidor') tagClass = 'tag-performance';
    html += '<div class="pc-card">'+
      '<div class="pc-header"><span class="pc-tag disponivel">Disponível</span><span class="pc-nivel '+tagClass+'">'+p.nivel+'</span></div>'+
      '<h3 class="pc-nome">'+p.nome+'</h3>'+
      '<p class="pc-desc">'+p.desc+'</p>'+
      '<div class="pc-especs">';
    p.especs.forEach(function(e){
      html += '<div class="spec-item"><span class="spec-label">'+e.label+'</span><span class="spec-value">'+e.val+'</span></div>';
    });
    html += '</div>'+
      '<div class="pc-preco-breakdown"><span>Peças: R$ '+p.pecas.toLocaleString('pt-BR')+'</span><span>Montagem: R$ '+p.montagem.toLocaleString('pt-BR')+'</span><span class="total">Total: R$ '+p.preco.toLocaleString('pt-BR')+'</span></div>'+
      '<div class="pc-footer">'+
      '<button class="btn btn-primary" onclick="addToCart({id:\''+p.id+'\',nome:\''+p.nome+'\',preco:'+p.preco+'})"><i class="fas fa-cart-plus"></i> Adicionar</button>'+
      '<a href="https://wa.me/5521989755488?text=Ol%C3%A1%21+Gostaria+de+adquirir+o+'+encodeURIComponent(p.nome)+'" target="_blank" class="btn btn-success"><i class="fab fa-whatsapp"></i> WhatsApp</a>'+
      '</div></div>';
  });
  grid.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function(){
  renderProdutos();
  updateCartUI();
  var cartBtn = document.getElementById('cartBtn');
  if (cartBtn) cartBtn.addEventListener('click', toggleCart);
});
