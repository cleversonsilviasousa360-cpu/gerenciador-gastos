// Comunicação das telas com o PHP: fetch + JSON.
const raiz = document.body.dataset.raiz || '';

document.addEventListener('DOMContentLoaded', async function () {
    if (document.body.hasAttribute('data-publica')) {
        configurarLogin();
        return;
    }

    const logado = await verificarSessao();
    if (!logado) {
        return;
    }

    const formulario = document.querySelector('form.formulario');
    if (!formulario) {
        return;
    }

    await carregarSelects(formulario);
    configurarFormulario(formulario);
    carregarTabela();
});

// Envia por POST e recebe JSON; sem login, volta para o login.html
async function enviar(url, dados) {
    const resposta = await fetch(url, { method: 'POST', body: dados });
    const resultado = await resposta.json();

    if (resultado.naoLogado) {
        window.location.href = raiz + 'login.html';
        throw new Error('Sessão expirada');
    }
    return resultado;
}

function dadosDaAcao(acao, id) {
    const dados = new FormData();
    dados.append('acao', acao);
    if (id) {
        dados.append('id', id);
    }
    return dados;
}

// Ao abrir a página, confere se tem alguém logado
async function verificarSessao() {
    try {
        const resposta = await fetch(raiz + 'php/sessao.php');
        const resultado = await resposta.json();

        if (!resultado.sucesso) {
            window.location.href = raiz + 'login.html';
            return false;
        }

        mostrarUsuarioLogado(resultado.usuario);
        return true;
    } catch (erro) {
        console.error(erro);
        alert('Não foi possível falar com o servidor. Verifique se o Apache e o MySQL estão rodando.');
        return false;
    }
}

function mostrarUsuarioLogado(usuario) {
    const menu = document.querySelector('.menu');
    if (!menu) {
        return;
    }

    const area = document.createElement('span');
    area.className = 'usuario-logado';
    area.textContent = 'Olá, ' + usuario.nome.split(' ')[0];

    const sair = document.createElement('a');
    sair.href = '#';
    sair.textContent = 'Sair';
    sair.addEventListener('click', async function (evento) {
        evento.preventDefault();
        await fetch(raiz + 'php/logout.php', { method: 'POST' });
        window.location.href = raiz + 'login.html';
    });

    menu.appendChild(area);
    menu.appendChild(sair);
}

function configurarLogin() {
    const formulario = document.querySelector('form');
    const caixaMensagem = document.querySelector('.mensagem');

    formulario.addEventListener('submit', async function (evento) {
        evento.preventDefault();
        try {
            const resposta = await fetch(formulario.action, { method: 'POST', body: new FormData(formulario) });
            const resultado = await resposta.json();

            if (resultado.sucesso) {
                window.location.href = raiz + 'index.html';
            } else {
                mostrarResultado(caixaMensagem, resultado);
            }
        } catch (erro) {
            console.error(erro);
            mostrarResultado(caixaMensagem, {
                sucesso: false,
                erros: ['Não foi possível falar com o servidor. Verifique se o Apache e o MySQL estão rodando.']
            });
        }
    });
}

// Envia o formulário sem recarregar a página (acao=salvar)
function configurarFormulario(formulario) {
    const caixaMensagem = document.querySelector('.mensagem');
    const botaoSalvar = formulario.querySelector('button[type="submit"]');
    const textoOriginal = botaoSalvar.textContent;

    formulario.addEventListener('submit', async function (evento) {
        evento.preventDefault();

        const dados = new FormData(formulario);
        dados.append('acao', 'salvar');

        try {
            const resultado = await enviar(formulario.action, dados);
            mostrarResultado(caixaMensagem, resultado);

            if (resultado.sucesso) {
                limparFormulario(formulario, textoOriginal);
                carregarTabela();
            }
        } catch (erro) {
            console.error(erro);
            mostrarResultado(caixaMensagem, {
                sucesso: false,
                erros: ['Não foi possível falar com o servidor. Verifique se o Apache e o MySQL estão rodando.']
            });
        }
    });

    const botaoLimpar = formulario.querySelector('button[type="reset"]');
    botaoLimpar.addEventListener('click', function (evento) {
        evento.preventDefault();
        limparFormulario(formulario, textoOriginal);
        caixaMensagem.className = 'mensagem';
        caixaMensagem.innerHTML = '';
    });
}

function limparFormulario(formulario, textoBotao) {
    formulario.reset();
    formulario.elements.id.value = '';
    formulario.querySelector('button[type="submit"]').textContent = textoBotao;
    document.querySelector('.titulo-form').textContent = document.querySelector('.titulo-form').dataset.novo;

    formulario.querySelectorAll('.so-edicao').forEach(function (aviso) {
        aviso.hidden = true;
    });
}

// Editar: joga os dados da linha no formulário e preenche o id escondido
function editar(item) {
    const formulario = document.querySelector('form.formulario');

    Array.from(formulario.elements).forEach(function (campo) {
        if (!campo.name || campo.type === 'password') {
            return;
        }
        if (item[campo.name] !== undefined && item[campo.name] !== null) {
            campo.value = item[campo.name];
        } else if (campo.name !== 'id') {
            campo.value = '';
        }
    });
    formulario.elements.id.value = item.id;

    formulario.querySelector('button[type="submit"]').textContent = 'Salvar alterações';
    const titulo = document.querySelector('.titulo-form');
    titulo.textContent = titulo.dataset.editar;
    formulario.querySelectorAll('.so-edicao').forEach(function (aviso) {
        aviso.hidden = false;
    });

    document.querySelector('.mensagem').className = 'mensagem';
    formulario.scrollIntoView({ behavior: 'smooth' });
}

// Excluir: confirma e envia acao=excluir com o id
async function excluir(item, descricao) {
    if (!confirm('Deseja realmente excluir "' + descricao + '"?')) {
        return;
    }
    const formulario = document.querySelector('form.formulario');
    const resultado = await enviar(formulario.action, dadosDaAcao('excluir', item.id));
    mostrarResultado(document.querySelector('.mensagem'), resultado);
    carregarTabela();
}

// Monta a tabela com os dados do banco (acao=listar)
async function carregarTabela() {
    const tabela = document.querySelector('table.tabela');
    const formulario = document.querySelector('form.formulario');
    if (!tabela) {
        return;
    }

    const colunas = tabela.dataset.colunas.split('|').map(function (parte) {
        const [campo, titulo] = parte.split(':');
        return { campo: campo, titulo: titulo };
    });

    const resultado = await enviar(formulario.action, dadosDaAcao('listar'));
    const itens = resultado.itens || [];

    tabela.innerHTML = '';

    const cabecalho = tabela.createTHead().insertRow();
    colunas.forEach(function (coluna) {
        const th = document.createElement('th');
        th.textContent = coluna.titulo;
        cabecalho.appendChild(th);
    });
    const thAcoes = document.createElement('th');
    thAcoes.textContent = 'Ações';
    cabecalho.appendChild(thAcoes);

    const corpo = tabela.createTBody();
    if (itens.length === 0) {
        const celula = corpo.insertRow().insertCell();
        celula.colSpan = colunas.length + 1;
        celula.className = 'vazio';
        celula.textContent = 'Nenhum registro cadastrado ainda.';
        return;
    }

    itens.forEach(function (item) {
        const linha = corpo.insertRow();

        colunas.forEach(function (coluna) {
            const celula = linha.insertCell();
            celula.textContent = item[coluna.campo] ?? '';
            if (coluna.campo === 'cor') {
                celula.innerHTML = '';
                const amostra = document.createElement('span');
                amostra.className = 'amostra-cor';
                amostra.style.background = item.cor;
                celula.appendChild(amostra);
            }
        });

        const acoes = linha.insertCell();
        acoes.className = 'acoes';

        const botaoEditar = document.createElement('button');
        botaoEditar.type = 'button';
        botaoEditar.textContent = 'Editar';
        botaoEditar.addEventListener('click', function () {
            editar(item);
        });

        const botaoExcluir = document.createElement('button');
        botaoExcluir.type = 'button';
        botaoExcluir.className = 'perigo';
        botaoExcluir.textContent = 'Excluir';
        botaoExcluir.addEventListener('click', function () {
            excluir(item, item[colunas[0].campo]);
        });

        acoes.appendChild(botaoEditar);
        acoes.appendChild(botaoExcluir);
    });
}

// Preenche os <select> com dados do banco (ex.: contas e categorias)
async function carregarSelects(formulario) {
    const selects = formulario.querySelectorAll('select[data-origem]');

    for (const select of selects) {
        const resultado = await enviar(select.dataset.origem, dadosDaAcao('listar'));
        let itens = resultado.itens || [];

        if (select.dataset.filtro) {
            const [campo, valor] = select.dataset.filtro.split('=');
            itens = itens.filter(function (item) {
                return item[campo] === valor;
            });
        }

        itens.forEach(function (item) {
            const opcao = document.createElement('option');
            opcao.value = item.id;
            opcao.textContent = item[select.dataset.texto];
            select.appendChild(opcao);
        });
    }
}

function mostrarResultado(caixa, resultado) {
    caixa.innerHTML = '';

    const titulo = document.createElement('p');
    const lista = document.createElement('ul');
    let itens;

    if (resultado.sucesso) {
        caixa.className = 'mensagem sucesso';
        titulo.textContent = resultado.mensagem;
        itens = resultado.detalhes || [];
    } else {
        caixa.className = 'mensagem erro';
        titulo.textContent = 'Corrija os problemas abaixo:';
        itens = resultado.erros || [];
    }

    itens.forEach(function (texto) {
        const item = document.createElement('li');
        item.textContent = texto;
        lista.appendChild(item);
    });

    caixa.appendChild(titulo);
    caixa.appendChild(lista);
}
