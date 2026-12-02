/* TechBancada scripts do site (HTML + CSS + JS puros, comunicação AJAX com a API em PHP) */

/* #### 1. AJAX (fetch) #### */
const API = (document.body.dataset.page === 'home' ? '' : '../') + 'api/';

async function api(url, { method = 'GET', body } = {}) {
  let r;
  try {
    r = await fetch(API + url, {
      method,
      headers: body ? { 'Content-Type': 'application/json' } : {},
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin'
    });
  } catch (e) {
    throw { erro: 'Não foi possível conectar ao servidor. Abra o site por http://localhost/ (Apache e MySQL ligados).' };
  }
  let json = null;
  try { json = await r.json(); } catch (e) {}
  if (!r.ok || json === null) throw json || { erro: 'Resposta inválida do servidor (o PHP está rodando?).' };
  return json;
}

/* #### 2. Utilitários #### */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const brl = v => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const dados = f => Object.fromEntries(new FormData(f));
const base = () => (document.body.dataset.page === 'home' ? 'pages/' : '');
const erroHtml = e => `<p class="empty">${esc(e.erro || 'Erro ao carregar os dados.')}</p>`;

let _sessao = null;
const sessao = () => (_sessao ||= api('auth.php?acao=sessao').then(r => r.usuario).catch(() => null));

/* #### 3. Validação de formulários (lado do cliente) #### */
function cpfValido(c) {
  c = c.replace(/\D/g, '');
  if (c.length !== 11 || /^(\d)\1+$/.test(c)) return false;
  for (let t = 9; t < 11; t++) {
    let s = 0;
    for (let i = 0; i < t; i++) s += c[i] * (t + 1 - i);
    if ((s * 10) % 11 % 10 !== +c[t]) return false;
  }
  return true;
}
const regras = {
  required: v => v.trim() !== '' || 'Campo obrigatório.',
  min: (v, n) => v.trim().length >= +n || `Use pelo menos ${n} caracteres.`,
  email: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) || 'E-mail inválido.',
  cpf: v => cpfValido(v) || 'CPF inválido.',
  tel: v => /^\(\d{2}\) 9?\d{4}-\d{4}$/.test(v.trim()) || 'Telefone inválido. Ex.: (41) 99999-0000',
  num: (v, n) => Number(v) >= +n || `Informe um número maior ou igual a ${n}.`,
  int: v => Number.isInteger(Number(v)) || 'Use um número inteiro.',
  match: (v, id, f) => v === $('#' + id, f).value || 'As senhas não coincidem.'
};
const mascaras = {
  cpf: v => v.replace(/\D/g, '').slice(0, 11).replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
  tel: v => {
    v = v.replace(/\D/g, '').slice(0, 11);
    if (v.length < 3) return v;
    const n = v.length > 10 ? 5 : 4, r = v.slice(2);
    return `(${v.slice(0, 2)}) ${r.slice(0, n)}${r.length > n ? '-' + r.slice(n) : ''}`;
  }
};

function setErro(el, msg) {
  let e = document.getElementById('err-' + el.id);
  if (!e) {
    if (!msg) return;
    e = document.createElement('div');
    e.className = 'error'; e.id = 'err-' + el.id; e.setAttribute('role', 'alert');
    el.insertAdjacentElement('afterend', e);
  }
  e.textContent = msg || '';
  el.classList.toggle('invalid', !!msg);
  el.setAttribute('aria-invalid', !!msg);
  el.setAttribute('aria-describedby', e.id);
}
function validarCampo(el) {
  const v = el.value, lista = el.dataset.rules.split('|').filter(Boolean);
  if (v.trim() === '' && !lista.includes('required')) { setErro(el, ''); return true; }
  for (const r of lista) {
    const [nome, arg] = r.split(':');
    if (!regras[nome]) continue;
    const res = regras[nome](v, arg, el.form);
    if (res !== true) { setErro(el, res); return false; }
  }
  setErro(el, ''); return true;
}
function validarForm(f) {
  let primeiro = null;
  $$('[data-rules]', f).forEach(el => { if (!validarCampo(el) && !primeiro) primeiro = el; });
  if (primeiro) primeiro.focus();
  return !primeiro;
}
function limparErros(f) {
  $$('[data-rules]', f).forEach(el => setErro(el, ''));
  const m = $('.msg', f); if (m) m.classList.remove('show', 'err');
}
function mostrar(f, texto, ok = true) {
  const m = $('.msg', f);
  m.textContent = texto;
  m.classList.add('show');
  m.classList.toggle('err', !ok);
}
// ERRO VINDO DO SERVIDOR: MOSTRA A MENSAGEM GERAL E MARCA OS CAMPOS INDICADOS
function tratarErro(f, e) {
  let primeiro = null;
  Object.entries(e.erros || {}).forEach(([nome, msg]) => {
    const el = f.elements[nome];
    if (el && el.id) { setErro(el, msg); primeiro = primeiro || el; }
  });
  if (primeiro) primeiro.focus();
  mostrar(f, e.erro || 'Erro de comunicação com o servidor.', false);
}
function ativarForms() {
  $$('form[novalidate]').forEach(f => {
    $$('[data-mask]', f).forEach(el => el.addEventListener('input', () => { el.value = mascaras[el.dataset.mask](el.value); }));
    $$('[data-rules]', f).forEach(el => {
      el.addEventListener('blur', () => validarCampo(el));
      el.addEventListener('input', () => { if (el.getAttribute('aria-invalid') === 'true') validarCampo(el); });
    });
  });
}

/* #### 4. Menu e sessão #### */
async function iniciarMenu() {
  const btn = $('.menu-btn'), menu = $('.menu');
  btn.addEventListener('click', () => {
    const aberto = menu.classList.toggle('open');
    btn.setAttribute('aria-expanded', aberto);
  });
  const s = await sessao(), link = $('.menu a[href$="login.html"]');
  if (s && link) {
    const destino = link.href;
    link.textContent = 'Sair (' + s.nome.split(' ')[0] + ')';
    link.addEventListener('click', async e => {
      e.preventDefault();
      try { await api('auth.php?acao=logout', { method: 'POST' }); } catch (err) {}
      location.href = destino;
    });
  }
}

/* #### 5. Páginas #### */
const card = p => `<article class="product"><div class="img">Imagem do produto</div><div class="info">
  <span class="tag">${esc(p.categoria_nome)}</span><h3>${esc(p.nome)}</h3>
  <span class="price">${brl(p.preco)}</span>
  <span class="tag">${p.estoque > 0 ? p.estoque + ' em estoque' : 'Esgotado'}</span>
  <a class="btn" href="${base()}contato.html?produto=${encodeURIComponent(p.nome)}">Pedir orçamento</a></div></article>`;

async function paginaHome() {
  try {
    const [cats, destaques] = await Promise.all([api('categorias.php'), api('produtos.php?destaques=1')]);
    $('#cats').innerHTML = cats.map(c => `<article class="product"><div class="info"><h3>${esc(c.nome)}</h3>
      <p class="muted">${esc(c.descricao)}</p><a class="btn alt" href="pages/produtos.html?cat=${c.id}">Ver ${esc(c.nome)}</a></div></article>`).join('');
    $('#destaques').innerHTML = destaques.map(card).join('');
  } catch (e) {
    $('#cats').innerHTML = erroHtml(e);
    $('#destaques').innerHTML = '';
  }
}

async function paginaProdutos() {
  const est = { cat: +new URLSearchParams(location.search).get('cat') || 0, busca: '', ordem: 'nome' };
  let cats = [];
  try { cats = await api('categorias.php'); } catch (e) { $('#lista').innerHTML = erroHtml(e); return; }
  if (!cats.some(c => c.id === est.cat)) est.cat = 0;

  $('#filtros').innerHTML = [{ id: 0, nome: 'Todos' }, ...cats]
    .map(c => `<button class="chip" data-cat="${c.id}" aria-pressed="${c.id === est.cat}">${esc(c.nome)}</button>`).join('');

  let seq = 0;   // EVITA QUE UMA RESPOSTA ANTIGA SOBRESCREVA UMA MAIS NOVA
  async function desenhar() {
    const meu = ++seq;
    const p = new URLSearchParams({ ordem: est.ordem });
    if (est.busca) p.set('q', est.busca);
    if (est.cat) p.set('categoria', est.cat);
    try {
      const l = await api('produtos.php?' + p);
      if (meu !== seq) return;
      $('#lista').innerHTML = l.map(card).join('') || '<p class="empty">Nenhum produto encontrado.</p>';
      $('#contagem').textContent = l.length + (l.length === 1 ? ' produto' : ' produtos');
    } catch (e) {
      if (meu !== seq) return;
      $('#lista').innerHTML = erroHtml(e); $('#contagem').textContent = '';
    }
  }
  $('#filtros').addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    est.cat = +b.dataset.cat;
    $$('#filtros .chip').forEach(x => x.setAttribute('aria-pressed', x === b));
    desenhar();
  });
  let timer;
  $('#busca').addEventListener('input', e => {
    clearTimeout(timer);
    timer = setTimeout(() => { est.busca = e.target.value.trim(); desenhar(); }, 300);
  });
  $('#ordem').addEventListener('change', e => { est.ordem = e.target.value; desenhar(); });
  desenhar();
}

function paginaCadastro() {
  const f = $('#form-cadastro');
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validarForm(f)) return;
    const b = $('button[type=submit]', f); b.disabled = true;
    try {
      await api('auth.php?acao=cadastro', { method: 'POST', body: dados(f) });
      limparErros(f); f.reset();
      mostrar(f, 'Cadastro realizado! Redirecionando para o login...');
      setTimeout(() => { location.href = 'login.html'; }, 1500);
    } catch (err) { tratarErro(f, err); }
    b.disabled = false;
  });
}

function paginaLogin() {
  const f = $('#form-login');
  if (new URLSearchParams(location.search).has('restrito')) mostrar(f, 'Acesso restrito: entre como administrador.', false);
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validarForm(f)) return;
    const b = $('button[type=submit]', f); b.disabled = true;
    try {
      const { usuario } = await api('auth.php?acao=login', { method: 'POST', body: dados(f) });
      mostrar(f, 'Bem-vindo(a), ' + usuario.nome.split(' ')[0] + '!');
      setTimeout(() => { location.href = usuario.perfil === 'admin' ? 'admin.html' : '../index.html'; }, 800);
    } catch (err) { tratarErro(f, err); b.disabled = false; }
  });
}

function paginaContato() {
  const f = $('#form-contato'), txt = $('#mensagem'), cont = $('#contador');
  const atualizar = () => { cont.textContent = txt.value.length + '/500'; };
  txt.addEventListener('input', atualizar);
  const prod = new URLSearchParams(location.search).get('produto');
  if (prod) {
    $('#assunto').value = 'Orçamento';
    txt.value = `Olá! Tenho interesse no produto: ${prod}. Gostaria de um orçamento.`;
  }
  atualizar();
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validarForm(f)) return;
    const b = $('button[type=submit]', f); b.disabled = true;
    try {
      await api('contato.php', { method: 'POST', body: dados(f) });
      limparErros(f); f.reset(); atualizar();
      mostrar(f, 'Mensagem enviada! Responderemos em até 1 dia útil.');
    } catch (err) { tratarErro(f, err); }
    b.disabled = false;
  });
}

/* #### 6. Administração: CRUD via AJAX #### */
function iniciarCrud(c) {
  const f = $(c.form), tb = $(c.tbody), salvarBtn = $('.salvar', f), cancelarBtn = $('.cancelar', f);
  let lista = [], editando = null;

  function desenhar() {
    tb.innerHTML = lista.length
      ? lista.map(x => `<tr>${c.cols(x).map(v => `<td>${v}</td>`).join('')}<td class="actions">
          <button class="btn alt sm" data-ed="${x.id}">Editar</button>
          <button class="btn danger sm" data-ex="${x.id}">Excluir</button></td></tr>`).join('')
      : '<tr><td colspan="9" class="empty">Nenhum registro.</td></tr>';
  }
  async function carregar() {                                   // READ
    try { lista = await api(c.url); desenhar(); }
    catch (e) { tb.innerHTML = `<tr><td colspan="9" class="empty">${esc(e.erro || 'Erro ao carregar.')}</td></tr>`; }
  }
  function resetar() {
    editando = null; limparErros(f); f.reset();
    salvarBtn.textContent = 'Salvar'; cancelarBtn.hidden = true;
  }

  tb.addEventListener('click', async e => {
    const b = e.target.closest('button'); if (!b) return;
    if (b.dataset.ed) {
      const x = lista.find(i => i.id === +b.dataset.ed);
      limparErros(f); f.reset();
      Object.keys(x).forEach(k => { if (f.elements[k]) f.elements[k].value = x[k] ?? ''; });
      editando = x.id;
      salvarBtn.textContent = 'Atualizar'; cancelarBtn.hidden = false;
      f.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else if (b.dataset.ex && confirm('Excluir este registro?')) {
      try {
        await api(`${c.url}?id=${b.dataset.ex}`, { method: 'DELETE' });
        if (editando === +b.dataset.ex) resetar();
        await carregar();
        c.depois && c.depois();
      } catch (err) { alert(err.erro || 'Erro ao excluir.'); }
    }
  });

  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validarForm(f)) return;
    const id = editando;
    salvarBtn.disabled = true;
    try {
      await api(id ? `${c.url}?id=${id}` : c.url, { method: id ? 'PUT' : 'POST', body: c.ler(dados(f)) });
      resetar();
      mostrar(f, id ? 'Registro atualizado.' : 'Registro cadastrado.');
      await carregar();
      c.depois && c.depois();
    } catch (err) { tratarErro(f, err); }
    salvarBtn.disabled = false;
  });
  cancelarBtn.addEventListener('click', resetar);
  return { carregar, lista: () => lista };
}

async function paginaAdmin() {
  const s = await sessao();
  if (!s || s.perfil !== 'admin') { location.href = 'login.html?restrito=1'; return; }

  let cat;
  const preencherCats = () => {
    $('#p-cat').innerHTML = '<option value="">Selecione</option>' +
      cat.lista().map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
  };
  const prod = iniciarCrud({
    url: 'produtos.php', form: '#form-produto', tbody: '#tb-produtos',
    cols: x => [x.id, esc(x.nome), esc(x.categoria_nome), brl(x.preco), x.estoque],
    ler: d => ({ nome: d.nome.trim(), categoria_id: +d.categoria_id, preco: +d.preco, estoque: +d.estoque, descricao: d.descricao.trim() })
  });
  cat = iniciarCrud({
    url: 'categorias.php', form: '#form-categoria', tbody: '#tb-categorias',
    cols: x => [x.id, esc(x.nome), esc(x.descricao)],
    ler: d => ({ nome: d.nome.trim(), descricao: d.descricao.trim() }),
    depois: () => { preencherCats(); prod.carregar(); }
  });
  const cli = iniciarCrud({
    url: 'clientes.php', form: '#form-cliente', tbody: '#tb-clientes',
    cols: x => [x.id, esc(x.nome), esc(x.email), esc(x.telefone || '-'), esc(x.perfil)],
    ler: d => ({ nome: d.nome.trim(), cpf: d.cpf, email: d.email.trim(), telefone: d.telefone, senha: d.senha })
  });

  await cat.carregar(); preencherCats();
  prod.carregar(); cli.carregar();

  $$('.chip[data-panel]').forEach(t => t.addEventListener('click', () => {
    $$('.chip[data-panel]').forEach(x => x.setAttribute('aria-pressed', x === t));
    $$('.panel').forEach(p => p.classList.toggle('active', p.id === t.dataset.panel));
  }));
}

/* #### 7. Início #### */
document.addEventListener('DOMContentLoaded', () => {
  iniciarMenu();
  ativarForms();
  const paginas = { home: paginaHome, produtos: paginaProdutos, cadastro: paginaCadastro, login: paginaLogin, contato: paginaContato, admin: paginaAdmin };
  const iniciar = paginas[document.body.dataset.page];
  if (iniciar) iniciar();
});
