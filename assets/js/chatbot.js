/* ============================================================
   ThirrMjeshtrin — Chatbot Widget
   Asistent virtual me butona të gatshëm
   ============================================================ */

(function () {
    'use strict';

    // ============ PËRGJIGJET E CHATBOT-IT ============
    const BOT_RESPONSES = {
        'greet': 'Përshëndetje! 👋 Unë jam asistenti virtual i ThirrMjeshtrin. Si mund t\'ju ndihmoj sot?',

        'find_artisan': '🔍 Për të gjetur një mjeshtër:\n\n1. Në faqen kryesore, shkruaj shërbimin (p.sh. "elektricist")\n2. Zgjidh qytetin (Bujanoc, Preshevë, Medvegjë, Vranjë)\n3. Zgjidh kategorinë\n4. Kliko "Gjej mjeshtrin"\n\n<span>Shko te <a href="welcome.php#artisans">🔍 Gjej mjeshtër</a></span>',

        'contact_artisan': '📞 Për të kontaktuar një mjeshtër:\n\n• Kliko "📞" në kartelën e mjeshtrit — telefonon direkt\n• Ose hap profilin e tij → kliko "📞" për telefonatë\n• Ose kliko "💬 Dërgo mesazh" për të shkruar\n\nÇdo mjeshtër ka numrin e telefonit të dukshëm.',

        'register_artisan': '👷 Për t\'u regjistruar si mjeshtër:\n\n1. Kliko "Regjistrohu" lart-djathtas\n2. Plotëso emrin, emailin, telefonin, fjalëkalimin\n3. Pas regjistrimit, shko te "Paneli im"\n4. Kliko "➕ Publiko punë të re"\n5. Plotëso të dhënat e shërbimit\n\n<span>Shko te <a href="register.php">👷 Regjistrohu si mjeshtër</a></span>',

        'pricing': '💰 Çmimi i shërbimit:\n\nÇdo mjeshtër ka çmimin orientues fillestar (p.sh. "500+ RSD"). Ky është çmimi bazë — çmimi përfundimtar varet nga puna.\n\nPër çmim të saktë, kontakto mjeshtrin direkt me telefon ose mesazh.',

        'cities': '📍 Platforma funksionon në:\n\n• Bujanoc\n• Preshevë\n• Medvegjë\n• Vranjë\n\nTë gjitha në Serbi. Më shumë qytete do të shtohen së shpejti!',

        'reviews': '⭐ Vlerësimet:\n\n• Klientët mund të lënë vlerësim 1-5 yje + koment\n• Vlerësimi mesatar shfaqet në kartelën e mjeshtrit\n• Mjeshtrit me 4.5+ yje dhe 5+ vlerësime marrin badge "🏆 Top Rated"\n\nPër të lënë vlerësim, hap profilin e mjeshtrit → shkruaj vlerësimin.',

        'password': '🔐 Për të ndryshuar fjalëkalimin:\n\n1. Hyr në llogari\n2. Shko te "⚙️ Cilësimet" (në panelin tënd)\n3. Shkruaj fjalëkalimin aktual\n4. Shkruaj fjalëkalimin e ri (min. 6 karaktere)\n5. Konfirmo dhe kliko "💾 Ruaj ndryshimet"',

        'delete_account': '🗑️ Për të fshirë llogarinë:\n\n1. Hyr në llogari\n2. Shko te "⚙️ Cilësimet"\n3. Shko te seksioni "⚠️ Zona e rrezikut"\n4. Shkruaj "FSHI" për të konfirmuar\n5. Kliko "🗑️ Fshi llogarinë përgjithmonë"\n\n⚠️ Kujdes: Ky veprim fshin të gjitha publikimet dhe nuk mund të kthehet!',

        'how_it_works': '⚙️ Si funksionon ThirrMjeshtrin:\n\n1. Kërko shërbimin (p.sh. "elektricist")\n2. Zgjidh mjeshtrin nga lista\n3. Shiko profilin, çmimet, fotot, vlerësimet\n4. Kontakto direkt me telefon ose mesazh\n\nE thjeshtë, e shpejtë, pa ndërmjetës!',

        'about': '🔧 ThirrMjeshtrin është platforma që lidh klientët me mjeshtrit në Bujanoc, Preshevë, Medvegjë dhe Vranjë.\n\n✔️ Pa komision\n✔️ Kontakt direkt\n✔️ Vlerësime reale\n✔️ Hartë interaktive\n\n<span>Një thirrje, një mjeshtër!</span>',

        'contact_support': '📧 Për ndihmë shtesë:\n\n• Email: support@thirrmjeshtrin.com\n• Instagram: @neexcodee\n\nOse pyet një mjeshtër direkt për çështje specifike.',

        'thanks': 'Faleminderit! 😊 Nëse ke pyetje të tjera, jam këtu për të ndihmuar. Mirupafshim! 👋'
    };

    // ============ BUTONAT E GATSHËM ============
    const QUICK_REPLIES = [
        { label: '🔍 Si të gjej mjeshtër?', key: 'find_artisan' },
        { label: '📞 Si të kontaktoj?', key: 'contact_artisan' },
        { label: '👷 Regjistrohu si mjeshtër', key: 'register_artisan' },
        { label: '💰 Sa kushton?', key: 'pricing' },
        { label: '📍 Qytetet', key: 'cities' },
        { label: '⭐ Vlerësimet', key: 'reviews' },
        { label: '🔐 Ndrysho fjalëkalimin', key: 'password' },
        { label: '🗑️ Fshi llogarinë', key: 'delete_account' },
        { label: '⚙️ Si funksionon?', key: 'how_it_works' },
        { label: '🔧 Rreth nesh', key: 'about' },
        { label: '📧 Kontakto support', key: 'contact_support' },
        { label: '👋 Faleminderit', key: 'thanks' }
    ];

    // ============ KRIJO WIDGET-IN ============
    function createWidget() {
        const widget = document.createElement('div');
        widget.className = 'chatbot-widget';
        widget.innerHTML = `
            <div class="chatbot-panel" id="chatbotPanel">
                <div class="chatbot-header">
                    <div class="chatbot-header-avatar">🤖</div>
                    <div class="chatbot-header-info">
                        <h4>Asistenti ThirrMjeshtrin</h4>
                        <p><span class="chatbot-status-dot"></span> Online · Përgjigjet menjëherë</p>
                    </div>
                    <button type="button" class="chatbot-close" id="chatbotClose" aria-label="Mbyll">×</button>
                </div>
                <div class="chatbot-messages" id="chatbotMessages"></div>
                <div class="chatbot-quick-replies" id="chatbotReplies"></div>
            </div>
            <button type="button" class="chatbot-toggle" id="chatbotToggle" aria-label="Hap asistentin">
                🤖
                <span class="chatbot-badge" id="chatbotBadge">1</span>
            </button>
        `;
        document.body.appendChild(widget);
        return widget;
    }

    // ============ MENAXHO CHAT-IN ============
    const widget = createWidget();
    const panel = document.getElementById('chatbotPanel');
    const toggleBtn = document.getElementById('chatbotToggle');
    const closeBtn = document.getElementById('chatbotClose');
    const messagesEl = document.getElementById('chatbotMessages');
    const repliesEl = document.getElementById('chatbotReplies');
    const badge = document.getElementById('chatbotBadge');

    let isOpen = false;
    let hasGreeted = false;

    function openChat() {
        isOpen = true;
        panel.classList.add('open');
        toggleBtn.classList.add('open');
        badge.style.display = 'none';

        if (!hasGreeted) {
            hasGreeted = true;
            addBotMessage(BOT_RESPONSES.greet);
            renderQuickReplies();
        }

        setTimeout(() => {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }, 100);
    }

    function closeChat() {
        isOpen = false;
        panel.classList.remove('open');
        toggleBtn.classList.remove('open');
    }

    function addBotMessage(text) {
        const msg = document.createElement('div');
        msg.className = 'chatbot-msg bot';
        msg.innerHTML = text;
        messagesEl.appendChild(msg);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function addUserMessage(text) {
        const msg = document.createElement('div');
        msg.className = 'chatbot-msg user';
        msg.textContent = text;
        messagesEl.appendChild(msg);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function showTyping() {
        const typing = document.createElement('div');
        typing.className = 'chatbot-typing';
        typing.id = 'chatbotTyping';
        typing.innerHTML = '<span></span><span></span><span></span>';
        messagesEl.appendChild(typing);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function removeTyping() {
        const typing = document.getElementById('chatbotTyping');
        if (typing) typing.remove();
    }

    function renderQuickReplies() {
        repliesEl.innerHTML = '';
        QUICK_REPLIES.forEach(reply => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'chatbot-reply-btn';
            btn.textContent = reply.label;
            btn.addEventListener('click', () => {
                handleQuickReply(reply);
            });
            repliesEl.appendChild(btn);
        });
    }

    function handleQuickReply(reply) {
        addUserMessage(reply.label);
        showTyping();

        setTimeout(() => {
            removeTyping();
            addBotMessage(BOT_RESPONSES[reply.key] || BOT_RESPONSES.greet);
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }, 700);
    }

    // Event listeners
    toggleBtn.addEventListener('click', () => {
        if (isOpen) closeChat();
        else openChat();
    });

    closeBtn.addEventListener('click', closeChat);

    // Mbyll me ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) closeChat();
    });

    // Hap chat-in automatikisht pas 30 sekondash (opsionale — komentoje nëse nuk e dëshiron)
    // setTimeout(() => {
    //     if (!hasGreeted) openChat();
    // }, 30000);

})();