// game.js - Lógica do Jogo da Memória
// Fluxo geral do jogo:
//   1. Jogador escolhe a dificuldade → startGame()
//   2. Busca as cartas via API (api.php) → renderBoard()
//   3. Fase de pré-visualização → previewCards()
//      - Todas as cartas viram para a frente
//      - Contador regressivo aparece no HUD
//      - Ao chegar a zero, as cartas viram de volta
//   4. Jogo começa → startTimer(), bloqueado = false
//   5. Jogador clica nas cartas → handleFlip()
//   6. Sistema verifica se formam par → checkMatch()
//   7. Todos os pares encontrados → endGame()


// ESTADO DO JOGO
// Estas variáveis guardam tudo sobre a partida em andamento.
// Ficam fora da função para serem acessíveis em todo o arquivo.

let cartas           = [];    // Array com os emojis das cartas (ex: ['🦊','🐼',...])
let dificuldade      = '';    // 'easy', 'medium' ou 'hard'
let totalPares       = 0;     // Total de pares a encontrar
let paresEncontrados = 0;     // Pares já encontrados
let movimentos       = 0;     // Número de jogadas feitas
let tempoSegundos    = 0;     // Contador de tempo em segundos
let intervaloTimer   = null;  // Referência ao setInterval do timer (para poder pausar)
let viradas          = [];    // Cartas atualmente viradas (máximo 2)
let bloqueado        = false; // Impede cliques enquanto verifica um par

// PRÉ-VISUALIZAÇÃ
// Quanto tempo (em segundos) as cartas ficam viradas antes do jogo começar.
// Mais difícil = mais tempo, porque há mais pares para memorizar.
const tempoPrevisualizacao = { easy: 3, medium: 4, hard: 5 };


// ELEMENTOS DO HTML
// Guardar referências aos elementos evita buscá-los toda vez.
const lobby          = document.getElementById('lobby');
const gameArea       = document.getElementById('gameArea');
const cardGrid       = document.getElementById('cardGrid');
const movesCount     = document.getElementById('movesCount');
const timerDisplay   = document.getElementById('timerDisplay');
const pairsCount     = document.getElementById('pairsCount');
const totalPairsEl   = document.getElementById('totalPairs');
const progressFill   = document.getElementById('progressFill');
const currentDiff    = document.getElementById('currentDiff');
const winModal       = document.getElementById('winModal');
const finalMovesEl   = document.getElementById('finalMoves');
const finalTimeEl    = document.getElementById('finalTime');

// Chamada quando o jogador clica numa dificuldade.
// Busca as cartas do servidor e monta o tabuleiro.
async function startGame(diff) {
    dificuldade      = diff;
    movimentos       = 0;
    paresEncontrados = 0;
    tempoSegundos    = 0;
    viradas          = [];
    bloqueado        = false;

    try {
        // Envia os dados para api.php via POST (como se fosse um formulário)
        const formData = new FormData();
        formData.append('action', 'get_cards');
        formData.append('difficulty', diff);

        // fetch() faz uma requisição HTTP. "await" espera a resposta antes de continuar.
        const resposta = await fetch('api.php', { method: 'POST', body: formData });
        const dados    = await resposta.json(); // Converte a resposta de texto para objeto JS

        // Se o servidor retornou erro, mostra e para
        if (dados.error) {
            alert('Erro: ' + dados.error);
            return;
        }

        // Salva as cartas e o total de pares
        cartas     = dados.cards;
        totalPares = dados.total_pairs;

        // Monta o visual do tabuleiro
        renderBoard();
        updateHUD();

        // Troca a tela: esconde o lobby e mostra o jogo
        lobby.classList.add('hidden');
        gameArea.classList.remove('hidden');

        // Nomes legíveis para cada dificuldade
        const nomes = { easy: '🌱 Fácil', medium: '🔥 Médio', hard: '💀 Difícil' };
        currentDiff.textContent  = nomes[diff] || diff;
        totalPairsEl.textContent = totalPares;

        // Inicia a fase de pré-visualização antes de liberar o jogo
        previewCards();

    } catch (erro) {
        console.error('Erro ao carregar jogo:', erro);
        alert('Não foi possível iniciar o jogo. Verifique sua conexão.');
    }
}

// Fase de memorização: vira todas as cartas para a frente,
// exibe um contador regressivo no HUD e, ao zerar,
// vira tudo de volta e libera o jogo.
function previewCards() {
    // Durante a pré-visualização, cliques são ignorados
    bloqueado = true;

    // Pega o tempo de acordo com a dificuldade (3, 4 ou 5 segundos)
    let contagem = tempoPrevisualizacao[dificuldade] || 3;

    //Vira todas as cartas para a frente
    // querySelectorAll retorna todas as cartas do tabuleiro de uma vez
    const todasAsCartas = cardGrid.querySelectorAll('.memory-card');
    todasAsCartas.forEach(function(carta) {
        carta.classList.add('flipped');       // Mostra a frente (emoji)
        carta.classList.add('preview-mode');  // Classe visual de pré-visualização (borda dourada)
    });

    //Mostrar o contador regressivo no display do timer
    // Guarda o texto original do timer para restaurar depois
    timerDisplay.textContent = contagem + 's';
    timerDisplay.classList.add('preview-countdown'); // Estilo diferente durante a contagem

    //Atualiza o contador a cada segundo
    // setInterval executa a função repetidamente a cada 1000ms (1 segundo)
    const intervaloContagem = setInterval(function() {
        contagem--;

        if (contagem > 0) {
            // Ainda há tempo: atualiza o número
            timerDisplay.textContent = contagem + 's';
        } else {
            // Chegou a zero: para o intervalo e inicia o jogo
            clearInterval(intervaloContagem);
            iniciarJogoDeVerdade();
        }
    }, 1000);
}

// Chamada após a pré-visualização terminar.
// Vira as cartas de volta e libera o jogo para o jogador.
function iniciarJogoDeVerdade() {
    const todasAsCartas = cardGrid.querySelectorAll('.memory-card');

    // --- Remove as classes de pré-visualização ---
    todasAsCartas.forEach(function(carta) {
        carta.classList.remove('flipped');       // Vira de volta para o verso
        carta.classList.remove('preview-mode');  // Remove o estilo dourado
    });

    // Remove o estilo especial do timer e reseta o display
    timerDisplay.classList.remove('preview-countdown');
    timerDisplay.textContent = '00:00';

    // Aguarda a animação de virar as cartas terminar (400ms)
    // antes de liberar os cliques e iniciar o timer
    setTimeout(function() {
        bloqueado = false; // Libera os cliques
        startTimer();      // Começa a contar o tempo da partida
    }, 400);
}


// Cria os elementos HTML de cada carta e os insere no grid.
function renderBoard() {
    cardGrid.innerHTML = ''; // Limpa cartas de partidas anteriores

    // Define quantas colunas o grid terá por dificuldade
    const colunas = { easy: '3', medium: '4', hard: '5' };
    cardGrid.setAttribute('data-cols', colunas[dificuldade] || '3');

    // Cria um elemento HTML para cada carta
    cartas.forEach(function(emoji, indice) {
        const carta = document.createElement('div');
        carta.className      = 'memory-card';
        carta.dataset.indice = indice; // Posição no array
        carta.dataset.emoji  = emoji;  // Valor da carta (para comparação)

        // Cada carta tem dois "lados": frente (emoji) e verso (?)
        carta.innerHTML = `
            <div class="card-inner">
                <div class="card-back"></div>
                <div class="card-front">${emoji}</div>
            </div>
        `;

        // Adiciona o event listener de clique
        carta.addEventListener('click', function() {
            handleFlip(carta);
        });

        cardGrid.appendChild(carta);
    });
}

// Chamada quando o jogador clica numa carta.
// Controla quais cartas podem ser viradas.
function handleFlip(carta) {
    // Ignora clique se: o jogo está bloqueado, a carta já está virada, ou já foi encontrada
    if (bloqueado)                           return;
    if (carta.classList.contains('flipped')) return;
    if (carta.classList.contains('matched')) return;

    // Vira a carta (adiciona a classe CSS que faz a animação 3D)
    carta.classList.add('flipped');
    viradas.push(carta); // Adiciona ao array de cartas viradas

    // Quando há exatamente 2 cartas viradas, verifica o par
    if (viradas.length === 2) {
        bloqueado = true;  // Bloqueia novos cliques durante a verificação
        movimentos++;      // Conta a jogada
        updateHUD();
        checkMatch();
    }
}

// Verifica se as duas cartas viradas formam um par.
// Aguarda um momento antes de revelar o resultado (para o jogador ver as cartas).
function checkMatch() {
    const cartaA = viradas[0];
    const cartaB = viradas[1];

    // Compara os emojis das duas cartas
    const ehPar = cartaA.dataset.emoji === cartaB.dataset.emoji;

    // Aguarda 700ms para dar tempo de ver as cartas antes de agir
    setTimeout(function() {
        if (ehPar) {
            // --- É par! ---
            cartaA.classList.add('matched'); // Classe CSS que deixa a carta verde
            cartaB.classList.add('matched');
            paresEncontrados++;
            updateHUD();

            // Verifica se encontrou todos os pares
            if (paresEncontrados === totalPares) {
                endGame(true); // Jogo completo!
            }

        } else {
            // --- Não é par: vira de volta ---
            cartaA.classList.remove('flipped');
            cartaB.classList.remove('flipped');

            // Animação de "erro" (chacoalhada)
            cartaA.classList.add('shake');
            cartaB.classList.add('shake');

            // Remove a classe de shake após a animação terminar (450ms)
            setTimeout(function() {
                cartaA.classList.remove('shake');
                cartaB.classList.remove('shake');
            }, 450);
        }

        // Libera para a próxima jogada
        viradas   = [];
        bloqueado = false;

    }, 700);
}

// updateHUD()
// Atualiza os números visíveis no topo do jogo.
// HUD = "Heads-Up Display" (painel de informações).
function updateHUD() {
    movesCount.textContent = movimentos;
    pairsCount.textContent = paresEncontrados;

    // Calcula a porcentagem de progresso
    const porcentagem = totalPares > 0 ? (paresEncontrados / totalPares * 100) : 0;

    // Atualiza a barra de progresso (largura em %)
    progressFill.style.width = porcentagem + '%';
}


// startTimer() / stopTimer()
// Controla o cronômetro do jogo.
// setInterval() executa uma função repetidamente (a cada 1000ms = 1 segundo).
function startTimer() {
    clearInterval(intervaloTimer); // Garante que não há timer anterior rodando

    intervaloTimer = setInterval(function() {
        tempoSegundos++;
        timerDisplay.textContent = formatTime(tempoSegundos);
    }, 1000); // Executa a cada 1000 milissegundos (1 segundo)
}

function stopTimer() {
    clearInterval(intervaloTimer); // Para o timer
}

// formatTime(segundos)
// Converte um número de segundos para o formato mm:ss.
// Exemplo: 90 → "01:30"
function formatTime(segundos) {
    const min = Math.floor(segundos / 60);  // Divide por 60 e arredonda para baixo
    const seg = segundos % 60;              // Resto da divisão = segundos restantes

    // padStart(2, '0') garante dois dígitos: 5 → "05"
    return String(min).padStart(2, '0') + ':' + String(seg).padStart(2, '0');
}


// endGame(completo)
// Chamada quando o jogo termina (vitória ou desistência).
// Mostra o modal de vitória e salva o score no servidor.
async function endGame(completo) {
    stopTimer();

    // Se ganhou, mostra o modal de parabéns
    if (completo) {
        finalMovesEl.textContent = movimentos;
        finalTimeEl.textContent  = formatTime(tempoSegundos);
        winModal.classList.remove('hidden');
    }

    // Salva o score no servidor (mesmo partidas incompletas são registradas)
    try {
        const formData = new FormData();
        formData.append('action',      'save_score');
        formData.append('difficulty',  dificuldade);
        formData.append('moves',       movimentos);
        formData.append('time',        tempoSegundos);
        formData.append('pairs_found', paresEncontrados);
        formData.append('total_pairs', totalPares);

        await fetch('api.php', { method: 'POST', body: formData });

    } catch (erro) {
        console.warn('Não foi possível salvar o score:', erro);
    }
}

// quitGame()
// O jogador clica em "Sair" durante a partida.
function quitGame() {
    if (!confirm('Sair da partida? O progresso atual será perdido.')) {
        return; // Cancela se o jogador escolher "Não"
    }

    stopTimer();

    // Salva mesmo sendo incompleto (paresEncontrados < totalPares)
    if (paresEncontrados > 0) {
        endGame(false);
    }

    // Volta para o lobby sem mostrar o modal
    gameArea.classList.add('hidden');
    lobby.classList.remove('hidden');
    winModal.classList.add('hidden');
}

// playAgain()
// Reinicia o jogo com a mesma dificuldade.
function playAgain() {
    winModal.classList.add('hidden');
    startGame(dificuldade); // Recomeça com a mesma dificuldade
}

// goLobby()
// Volta para a tela inicial e recarrega para atualizar estatísticas.
function goLobby() {
    winModal.classList.add('hidden');
    gameArea.classList.add('hidden');
    lobby.classList.remove('hidden');

    // Recarrega a página para atualizar o histórico e o ranking
    window.location.reload();
}

//Remove mensagens de toast (notificações) após 4.5 segundos
setTimeout(function() {
    document.querySelectorAll('.toast').forEach(function(el) {
        el.remove();
    });
}, 4500);