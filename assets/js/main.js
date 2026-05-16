/* Catalyst Web Trendz — main.js */

(function () {
  'use strict';

  /* Track Page Visit */
  fetch(`track.php?url=${encodeURIComponent(window.location.href)}`).catch(() => {});

  /* Mobile menu toggle */
  const toggle = document.querySelector('.menu-toggle');
  const navLinks = document.querySelector('.nav-links');
  if (toggle && navLinks) {
    toggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
      document.body.style.overflow = navLinks.classList.contains('open') ? 'hidden' : '';
    });
  }

  /* Mobile dropdown — tap to expand */
  document.querySelectorAll('.has-dropdown > a').forEach(link => {
    link.addEventListener('click', (e) => {
      if (window.innerWidth <= 720) {
        e.preventDefault();
        link.parentElement.classList.toggle('open');
      }
    });
  });

  /* Close mobile menu when a link inside is clicked */
  document.querySelectorAll('.nav-links a:not(.has-dropdown > a)').forEach(a => {
    a.addEventListener('click', () => {
      if (window.innerWidth <= 720 && navLinks) {
        navLinks.classList.remove('open');
        document.body.style.overflow = '';
      }
    });
  });

  /* Reveal-on-scroll animation */
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach(el => io.observe(el));
  } else {
    reveals.forEach(el => el.classList.add('visible'));
  }

  /* Contact form handler (Saves to SQLite) */
  const form = document.querySelector('form[data-contact]');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const status = form.querySelector('.form-status');
      
      const payload = {
        name: form.querySelector('#name') ? form.querySelector('#name').value : '',
        email: form.querySelector('#email') ? form.querySelector('#email').value : '',
        phone: form.querySelector('#phone') ? form.querySelector('#phone').value : '',
        requirement: (form.querySelector('#message') ? form.querySelector('#message').value : '') + " | Service: " + (form.querySelector('#service') ? form.querySelector('#service').value : '') + " | Budget: " + (form.querySelector('#budget') ? form.querySelector('#budget').value : ''),
        source: 'Contact Form'
      };

      fetch('save_lead.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(() => {
        if (status) {
          status.textContent = 'Thanks! Your message has been safely saved. We will reach out within one business day.';
          status.style.color = 'var(--c-success)';
        }
        form.reset();
      }).catch(err => {
        console.error("Failed to save lead:", err);
      });
    });
  }

  /* Animate stat counters */
  const counters = document.querySelectorAll('[data-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    const counterObs = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        const target = parseInt(el.dataset.count, 10);
        const suffix = el.dataset.suffix || '';
        const duration = 1200;
        const start = performance.now();
        const tick = (now) => {
          const p = Math.min(1, (now - start) / duration);
          const eased = 1 - Math.pow(1 - p, 3);
          el.textContent = Math.floor(target * eased) + suffix;
          if (p < 1) requestAnimationFrame(tick);
          else el.textContent = target + suffix;
        };
        requestAnimationFrame(tick);
        counterObs.unobserve(el);
      });
    }, { threshold: 0.4 });
    counters.forEach(c => counterObs.observe(c));
  }

  /* Set current year in footer */
  const yr = document.querySelector('[data-year]');
  if (yr) yr.textContent = new Date().getFullYear();

  /* Floating AI Chat Widget Logic */
  const chatBtn = document.getElementById("aiChatBtn");
  const closeChat = document.getElementById("closeChat");
  const chatWindow = document.getElementById("aiChatWindow");
  const chatInput = document.getElementById("chatInput");
  const sendChat = document.getElementById("sendChat");
  const chatBody = document.getElementById("chatBody");

  if (chatBtn && chatWindow) {
    chatBtn.addEventListener("click", () => {
      chatWindow.classList.toggle("open");
    });

    closeChat.addEventListener("click", () => {
      chatWindow.classList.remove("open");
    });

    let chatState = { step: 0, name: "", email: "", phone: "", req: "" };

    function getBotResponse(input) {
      const text = input.trim();
      
      if (chatState.step === 1) {
        chatState.name = text;
        chatState.step = 2;
        return `Nice to meet you, ${chatState.name}! What is the best email address to reach you at?`;
      }
      if (chatState.step === 2) {
        chatState.email = text;
        chatState.step = 3;
        return `Got it. And a phone number we can call you on?`;
      }
      if (chatState.step === 3) {
        chatState.phone = text;
        chatState.step = 4;
        return `Thanks! Finally, tell me a bit about what you want to build or achieve. What are your main requirements?`;
      }
      if (chatState.step === 4) {
        chatState.req = text;
        chatState.step = 0; // Reset
        
        // Save to SQLite via PHP
        fetch('save_lead.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            name: chatState.name,
            email: chatState.email,
            phone: chatState.phone,
            requirement: chatState.req,
            source: 'AI Chatbot'
          })
        }).catch(err => console.error("Failed to save lead:", err));

        // Analyze technology based on requirement
        let tech = "React.js and Node.js for a highly scalable full-stack application";
        const lowerReq = text.toLowerCase();
        if (lowerReq.includes("ecommerce") || lowerReq.includes("shop") || lowerReq.includes("store")) {
          tech = "Shopify Plus or WooCommerce paired with a blazing fast custom React storefront";
        } else if (lowerReq.includes("app") || lowerReq.includes("mobile") || lowerReq.includes("ios") || lowerReq.includes("android")) {
          tech = "React Native or Flutter to ensure a seamless cross-platform mobile experience";
        } else if (lowerReq.includes("marketing") || lowerReq.includes("seo") || lowerReq.includes("ads") || lowerReq.includes("lead")) {
          tech = "a high-converting Webflow or Next.js landing page integrated with Meta Pixel and GA4 tracking";
        } else if (lowerReq.includes("ai") || lowerReq.includes("bot") || lowerReq.includes("machine learning")) {
          tech = "Python (FastAPI) paired with OpenAI APIs and a React.js frontend interface";
        }
        
        return `Perfect! Based on your requirement, our engineering team would likely recommend building this using **${tech}**.<br><br>I have securely saved your details. Our experts will review this and call you at ${chatState.phone} very shortly with a detailed proposal!`;
      }

      // Default State 0 (Basic QA)
      const lower = text.toLowerCase();
      
      // Trigger Lead Gen flow first if they express intent to build or ask for quote
      if (lower.includes("yes") || lower.includes("quote") || lower.includes("estimate") || lower.includes("build") || lower.includes("project") || lower.includes("cost") || lower.includes("price") || lower.includes("need") || lower.includes("want") || lower.includes("looking for")) {
        chatState.step = 1;
        return "Awesome! Let's get a few details so our experts can prepare the perfect tech stack recommendation for you. First, what is your name?";
      }

      if (lower.includes("hi") || lower.includes("hello") || lower.includes("hey")) {
        return "Hello there! 👋 How can I help you with your digital growth today?";
      }
      if (lower.includes("service") || lower.includes("what do you do") || lower.includes("offer")) {
        return "We offer Engineering (Web/App Development) and Digital Marketing (SEO/Ads). Would you like to get a project estimate? (Say 'yes' to start!)";
      }
      if (lower.includes("marketing") || lower.includes("seo") || lower.includes("ads") || lower.includes("lead")) {
        return "Our Performance Marketing team handles Media Buying, SEO and Lead Gen. Would you like a custom proposal? (Say 'yes' to start!)";
      }
      if (lower.includes("software") || lower.includes("app") || lower.includes("web") || lower.includes("develop")) {
        return "Our Engineering team builds high-performance custom software. Do you have a project in mind you'd like a tech stack suggestion for? (Just say 'yes'!)";
      }
      if (lower.includes("where") || lower.includes("location") || lower.includes("address") || lower.includes("office")) {
        return "We are headquartered in New Delhi, India! You can find us at D-29, 1st Floor, Greater Kailash Enclave 2.";
      }
      
      return "That's an interesting question! Do you have a specific project in mind? If so, I can collect your details and suggest a technology stack right now. Just say 'yes' to begin!";
    }

    function handleSend() {
      const text = chatInput.value.trim();
      if (!text) return;
      
      // Add user message
      const uMsg = document.createElement("div");
      uMsg.className = "chat-msg user";
      uMsg.textContent = text;
      chatBody.appendChild(uMsg);
      chatInput.value = "";
      
      chatBody.scrollTop = chatBody.scrollHeight;

      // Simulate AI typing delay
      setTimeout(() => {
        const aiMsg = document.createElement("div");
        aiMsg.className = "chat-msg ai";
        
        // Use the smart keyword response
        aiMsg.innerHTML = getBotResponse(text);
        chatBody.appendChild(aiMsg);
        chatBody.scrollTop = chatBody.scrollHeight;

        // If they asked a complex question or we gave the default response, offer WhatsApp
        if (!text.match(/hi|hello|hey/i)) {
          setTimeout(() => {
            const waCard = document.createElement("div");
            waCard.className = "wa-connect-card";
            waCard.innerHTML = `
              <p>Want to speak directly to our team?</p>
              <a href="https://wa.me/911141054980" target="_blank" rel="noopener">
                <svg style="width:16px;height:16px;fill:currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg> Connect on WhatsApp
              </a>
            `;
            chatBody.appendChild(waCard);
            chatBody.scrollTop = chatBody.scrollHeight;
          }, 1000);
        }
      }, 600);
    }

    sendChat.addEventListener("click", handleSend);
    chatInput.addEventListener("keypress", (e) => {
      if (e.key === "Enter") handleSend();
    });
  }
})();
