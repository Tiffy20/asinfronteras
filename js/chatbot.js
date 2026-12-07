document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('chatbot-toggle');
    const closeBtn = document.getElementById('chatbot-close');
    const chatWindow = document.getElementById('chatbot-window');
    const chatMessages = document.getElementById('chatbot-messages');
    const inputField = document.getElementById('chatbot-input-field');
    const sendBtn = document.getElementById('chatbot-send');

    // Historial vacío al inicio (El PHP se encarga del System Prompt)
    let conversationHistory = [];
    const sessionId = 'session_' + Math.random().toString(36).substring(2, 9) + '_' + Date.now();

    // Cargar configuración inicial (nombre y saludo)
    async function loadBotConfig() {
        try {
            const response = await fetch('chat_api.php');
            const data = await response.json();
            
            // Actualizar nombre en la cabecera
            const headerTitle = chatWindow.querySelector('.chatbot-header h4');
            if (headerTitle && data.bot_name) {
                headerTitle.textContent = data.bot_name;
            }
            
            // Limpiar y agregar primer mensaje de bienvenida con su avatar
            chatMessages.innerHTML = '';
            const welcomeMsg = data.welcome_message || '¡Hola! Soy Sofía, tu asistente virtual de viajes de Amigos Sin Fronteras. Para brindarte una atención personalizada, cuéntame: ¿Cuál es tu nombre completo? ✈️🌎';
            appendMessage(welcomeMsg, 'bot-message');

            // Actualizar enlaces de redes sociales en la cabecera
            const fbLink = chatWindow.querySelector('#chatbot-fb-link');
            if (fbLink) {
                if (data.facebook_url) {
                    fbLink.href = data.facebook_url;
                    fbLink.style.display = 'inline-flex';
                } else {
                    fbLink.style.display = 'none';
                }
            }

            const igLink = chatWindow.querySelector('#chatbot-ig-link');
            if (igLink) {
                if (data.instagram_url) {
                    igLink.href = data.instagram_url;
                    igLink.style.display = 'inline-flex';
                } else {
                    igLink.style.display = 'none';
                }
            }

            const waLink = chatWindow.querySelector('#chatbot-wa-link');
            if (waLink) {
                if (data.whatsapp_number) {
                    // Limpiar caracteres no numéricos para el enlace de wa.me
                    const cleanPhone = data.whatsapp_number.replace(/[^\d]/g, '');
                    waLink.href = `https://wa.me/${cleanPhone}`;
                    waLink.style.display = 'inline-flex';
                } else {
                    waLink.style.display = 'none';
                }
            }
        } catch (error) {
            console.error('Error al cargar la configuración del chatbot:', error);
        }
    }
    loadBotConfig();

    // Mostrar/Ocultar Chat
    toggleBtn.addEventListener('click', () => {
        chatWindow.classList.toggle('hidden');
        if (!chatWindow.classList.contains('hidden')) {
            inputField.focus();
        }
    });

    closeBtn.addEventListener('click', () => {
        chatWindow.classList.add('hidden');
    });

    // Enviar mensaje
    async function sendMessage() {
        const text = inputField.value.trim();
        if (!text) return;

        // 1. Mostrar mensaje del usuario
        appendMessage(text, 'user-message');
        inputField.value = '';
        inputField.disabled = true;
        sendBtn.disabled = true;

        // Mostrar indicador de "escribiendo..."
        const loadingId = appendMessage("Escribiendo...", 'bot-message loading-message');

        // 2. Guardar en historial
        conversationHistory.push({ role: "user", content: text });

        try {
            // 3. Llamar al PHP
            const response = await fetch('chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    messages: conversationHistory,
                    session_id: sessionId
                })
            });
            
            const data = await response.json();
            const botReply = data.reply;

            // Remover el mensaje de "escribiendo..."
            removeMessage(loadingId);

            // 4. Mostrar respuesta real y guardar en historial
            appendMessage(botReply, 'bot-message');
            conversationHistory.push({ role: "assistant", content: botReply });

        } catch (error) {
            removeMessage(loadingId);
            appendMessage("Ocurrió un error al conectar con el asistente. Intenta más tarde.", 'bot-message');
        } finally {
            inputField.disabled = false;
            sendBtn.disabled = false;
            inputField.focus();
        }
    }

    sendBtn.addEventListener('click', sendMessage);
    inputField.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    // Función auxiliar para agregar mensajes al DOM
    function appendMessage(text, className) {
        const wrapper = document.createElement('div');
        const isUser = className.includes('user-message');
        const isLoading = className.includes('loading-message');
        
        wrapper.className = `message-container ${isUser ? 'user-message-container' : 'bot-message-container'}`;
        
        // Asignar un ID único por si necesitamos borrarlo (ej. el de "escribiendo...")
        const id = 'msg-' + Date.now();
        wrapper.id = id;
        
        // Crear Avatar
        const avatarDiv = document.createElement('div');
        if (isUser) {
            avatarDiv.className = 'message-avatar user-avatar';
            avatarDiv.innerHTML = '<i class="fas fa-user"></i>';
        } else {
            avatarDiv.className = 'bot-avatar-img-container';
            const img = document.createElement('img');
            img.src = 'images/logo-amigos-sin-fronteras.png';
            img.className = 'message-avatar bot-avatar';
            img.alt = 'Sofía';
            avatarDiv.appendChild(img);
        }
        
        // Crear burbuja de mensaje
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${className}`;
        msgDiv.textContent = text;
        
        if (isUser) {
            wrapper.appendChild(msgDiv);
            wrapper.appendChild(avatarDiv);
        } else {
            wrapper.appendChild(avatarDiv);
            wrapper.appendChild(msgDiv);
        }
        
        chatMessages.appendChild(wrapper);
        chatMessages.scrollTop = chatMessages.scrollHeight; // Auto-scroll
        
        return id;
    }

    function removeMessage(id) {
        const msg = document.getElementById(id);
        if (msg) {
            msg.remove();
        }
    }
});
