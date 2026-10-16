class ChatReborn {
  constructor(options) {
    this.options = Object.assign(
      {
        activeUser: null,
        fetch: "",
        send: "",
        users: "",
        csrf: "",
      },
      options,
    );

    this.elements = {
      contactsWrap: document.getElementById("contactsWrap"),
      searchContacts: document.getElementById("searchContacts"),
      hdrAvatar: document.getElementById("hdrAvatar"),
      hdrName: document.getElementById("hdrName"),
      hdrStatus: document.getElementById("hdrStatus"),
      hdrInfo: document.getElementById("hdrInfo"),
      hdrEmpty: document.getElementById("hdrEmpty"),
      refreshBtn: document.getElementById("refreshBtn"),
      msgsWrap: document.getElementById("msgsWrap"),
      chatForm: document.getElementById("chatForm"),
      chatInput: document.getElementById("chatInput"),
      sendBtn: document.getElementById("sendBtn"),
      emojiBtn: document.getElementById("emojiBtn"),
      emojiPicker: document.getElementById("emojiPicker"),
      attachBtn: document.getElementById("attachBtn"),
      fileAttachment: document.getElementById("fileAttachment"),
      typingIndicator: document.getElementById("typingIndicator"),
      openSearchBtn: document.getElementById("openSearchBtn"),
      emptySearchBtn: document.getElementById("emptySearchBtn"),
      toggleContactBtn: document.getElementById("toggleContactBtn"),
    };

    this.contacts = [];
    this.messages = [];
    this.maxTs = 0;
    this.pollingInterval = null;
    this.contactsInterval = null;
    this._isSending = false;
    this.selectedFiles = [];

    this._bindEvents();
  }

  _bindEvents() {
    this.elements.openSidebarBtn = document.getElementById("openSidebarBtn");
    this.elements.closeSidebarBtn = document.getElementById("closeSidebarBtn");
    this.elements.sidebar = document.getElementById("rebornSidebar");

    if (this.elements.chatForm) {
      this.elements.chatForm.addEventListener("submit", (e) => {
        e.preventDefault();
        this.sendMessage();
      });
    }

    if (this.elements.emojiBtn && this.elements.emojiPicker) {
      this.elements.emojiBtn.addEventListener("click", () => {
        this.elements.emojiPicker.classList.toggle("d-none");
      });
      
      document.addEventListener("click", (e) => {
        if (!this.elements.emojiBtn.contains(e.target) && !this.elements.emojiPicker.contains(e.target)) {
          this.elements.emojiPicker.classList.add("d-none");
        }
      });

      const emojis = this.elements.emojiPicker.querySelectorAll(".emoji-item");
      emojis.forEach((emoji) => {
        emoji.addEventListener("click", (e) => {
          if (this.elements.chatInput) {
            this.elements.chatInput.value += e.target.textContent;
            this.elements.chatInput.focus();
          }
          this.elements.emojiPicker.classList.add("d-none");
        });
      });
    }

    if (this.elements.attachBtn && this.elements.fileAttachment) {
      this.elements.attachBtn.addEventListener("click", () => {
        this.elements.fileAttachment.click();
      });

      this.elements.fileAttachment.addEventListener("change", (e) => {
        if (e.target.files && e.target.files.length > 0) {
          Array.from(e.target.files).forEach(f => this.selectedFiles.push(f));
          this.updateAttachmentPreview();
          this.elements.fileAttachment.value = "";
        }
      });
    }

    if (this.elements.chatInput) {
      this.elements.chatInput.addEventListener("input", () => {
        if (this.pusherChannelObj && this.options.activeUser) {
          try {
            this.pusherChannelObj.trigger("client-typing", {
              user: this.options.activeUser,
            });
          } catch (err) {}
        }
      });
    }
    if (this.elements.refreshBtn) {
      this.elements.refreshBtn.addEventListener("click", () => {
        this.loadMessages(false);
      });
    }
    if (this.elements.searchContacts) {
      this.elements.searchContacts.addEventListener("input", (e) => {
        this.filterContacts(e.target.value);
      });
    }
    if (this.elements.openSearchBtn) {
      this.elements.openSearchBtn.addEventListener("click", () => {
        if (this.elements.sidebar)
          this.elements.sidebar.classList.add("active");
        if (this.elements.searchContacts) this.elements.searchContacts.focus();
      });
    }
    if (this.elements.emptySearchBtn) {
      this.elements.emptySearchBtn.addEventListener("click", () => {
        if (this.elements.sidebar)
          this.elements.sidebar.classList.add("active");
        if (this.elements.searchContacts) this.elements.searchContacts.focus();
      });
    }
    if (this.elements.openSidebarBtn) {
      this.elements.openSidebarBtn.addEventListener("click", () => {
        if (this.elements.sidebar)
          this.elements.sidebar.classList.add("active");
      });
    }
    if (this.elements.closeSidebarBtn) {
      this.elements.closeSidebarBtn.addEventListener("click", () => {
        if (this.elements.sidebar)
          this.elements.sidebar.classList.remove("active");
      });
    }
  }

  init() {
    this.loadContacts();
    if (this.options.activeUser) {
      this.switchChat(this.options.activeUser, this.options.activeUser, false);
    }

    // Poll contacts every 30 seconds
    this.contactsInterval = setInterval(() => this.loadContacts(true), 30000);

    const configEl = document.getElementById("lavdinGlobalConfig");
    const pusherKey = configEl ? configEl.getAttribute("data-pusher-key") : null;
    const pusherCluster = configEl ? configEl.getAttribute("data-pusher-cluster") : null;
    const pusherChannel = configEl ? configEl.getAttribute("data-pusher-channel") : null;

    if (pusherKey && pusherChannel && window.Pusher) {
      this.pusher = window.lavdinGlobalPusher || new Pusher(pusherKey, {
        cluster: pusherCluster || "eu",
        forceTLS: true,
      });

      const channel = this.pusher.subscribe(pusherChannel);
      this.pusherChannelObj = channel;
      channel.bind("new_message", (data) => {
        if (
          this.options.activeUser &&
          (data.sender === this.options.activeUser ||
           data.receiver === this.options.activeUser)
        ) {
          this.loadMessages(true);
        }
        this.loadContacts(true);
      });
      channel.bind("client-typing", (data) => {
        if (this.options.activeUser) {
          this.showTypingIndicator();
        }
      });
      channel.bind("typing", (data) => {
        if (this.options.activeUser) {
          this.showTypingIndicator();
        }
      });
    }

    // Fallback: Poll messages every 5 seconds if active user (skip while sending)
    this.pollingInterval = setInterval(() => {
      if (this.options.activeUser && !this._isSending) {
        this.loadMessages(true);
      }
    }, 5000);
  }

  showTypingIndicator() {
    if (this.elements.typingIndicator) {
      this.elements.typingIndicator.classList.remove("d-none");
      if (this.typingTimeout) clearTimeout(this.typingTimeout);
      this.typingTimeout = setTimeout(() => {
        this.elements.typingIndicator.classList.add("d-none");
      }, 3000);
    }
  }

  destroy() {
    clearInterval(this.contactsInterval);
    clearInterval(this.pollingInterval);
  }

  async loadContacts(silent = false) {
    if (!silent && this.elements.contactsWrap) {
      this.elements.contactsWrap.innerHTML =
        '<div class="chat-loading-msg"><i class="fas fa-circle-notch fa-spin"></i> Načítavam...</div>';
    }

    try {
      let url = this.options.users;
      if (this.options.activeUser) {
        url += `?user_name=${encodeURIComponent(this.options.activeUser)}`;
      }

      const res = await fetch(url);
      const data = await res.json();

      if (Array.isArray(data)) {
        this.contacts = data;
        this.renderContacts();
      } else if (data.status === "success" && Array.isArray(data.data)) {
        this.contacts = data.data;
        this.renderContacts();
      } else if (data.status === "success" && Array.isArray(data.contacts)) {
        this.contacts = data.contacts;
        this.renderContacts();
      } else if (data.users) {
        this.contacts = data.users;
        this.renderContacts();
      } else if (data.contacts) {
        this.contacts = data.contacts;
        this.renderContacts();
      }
    } catch (err) {
      console.error("Error loading contacts", err);
      if (!silent && this.elements.contactsWrap) {
        this.elements.contactsWrap.innerHTML =
          '<div class="p-3 text-center text-muted">Chyba pri načítaní kontaktov.</div>';
      }
    }
  }

  renderContacts(filter = "") {
    if (!this.elements.contactsWrap) return;

    let filtered = this.contacts;
    if (filter) {
      const lowFilter = filter.toLowerCase();
      filtered = this.contacts.filter(
        (c) =>
          (c.username && c.username.toLowerCase().includes(lowFilter)) ||
          (c.display_name && c.display_name.toLowerCase().includes(lowFilter)),
      );
    }

    if (filtered.length === 0) {
      this.elements.contactsWrap.innerHTML =
        '<div class="p-3 text-center text-muted">Žiadne kontakty.</div>';
      return;
    }

    let html = "";
    filtered.forEach((c) => {
      const isActive = this.options.activeUser === c.username;
      const displayName = c.display_name || c.username;
      const avatar = c.avatar || c.user_profile || "/assets/images/avatars/prof1.png";
      const lastMsg = c.last_msg_content || c.last_message || "";
      const unread =
        c.unread_count > 0
          ? `<div class="unread-badge">${c.unread_count}</div>`
          : "";
      const onlineStatus = c.is_online ? '<div class="online-dot"></div>' : "";

      html += `
                <div class="contact-item ${isActive ? "active" : ""}" data-username="${this.escapeHtml(c.username)}" data-displayname="${this.escapeHtml(displayName)}">
                    <div class="contact-avatar-wrapper">
                        <img src="${this.escapeHtml(avatar)}" class="contact-avatar" alt="Avatar">
                        ${onlineStatus}
                    </div>
                    <div class="contact-details">
                        <div class="contact-name-row">
                            <span class="contact-name">${this.escapeHtml(displayName)}</span>
                            ${unread}
                        </div>
                        <div class="contact-last-msg">${this.escapeHtml(lastMsg)}</div>
                    </div>
                </div>
            `;
    });

    this.elements.contactsWrap.innerHTML = html;

    const items = this.elements.contactsWrap.querySelectorAll(".contact-item");
    items.forEach((item) => {
      item.addEventListener("click", () => {
        const username = item.getAttribute("data-username");
        const displayName = item.getAttribute("data-displayname");
        this.switchChat(username, displayName);
      });
    });
  }

  filterContacts(val) {
    this.renderContacts(val);
  }

  switchChat(username, displayName, push = true) {
    this.options.activeUser = username;
    this.messages = [];
    this.maxTs = 0;

    if (push) {
      const url = new URL(window.location);
      url.searchParams.set("u", username);
      window.history.pushState(
        { lavdinChatState: true, user: username },
        "",
        url,
      );
    }

    if (this.elements.hdrName)
      this.elements.hdrName.textContent = displayName || username;
    if (this.elements.hdrInfo) this.elements.hdrInfo.classList.remove("d-none");
    if (this.elements.hdrEmpty) this.elements.hdrEmpty.classList.add("d-none");
    if (this.elements.chatInput) {
      this.elements.chatInput.disabled = false;
      this.elements.chatInput.placeholder = "Napíšte správu...";
    }
    if (this.elements.sendBtn) this.elements.sendBtn.disabled = false;
    if (this.elements.emojiBtn) this.elements.emojiBtn.disabled = false;
    if (this.elements.attachBtn) this.elements.attachBtn.disabled = false;
    if (this.elements.refreshBtn)
      this.elements.refreshBtn.style.display = "inline-block";

    // Hide mobile sidebar
    if (window.innerWidth < 992) {
      const sidebar = document.getElementById("rebornSidebar");
      if (sidebar) sidebar.classList.remove("active");
    }

    this.renderContacts(
      this.elements.searchContacts ? this.elements.searchContacts.value : "",
    );
    this.loadMessages(false);
  }

  async loadMessages(incremental = false) {
    if (!this.options.activeUser) return;

    if (!incremental && this.elements.msgsWrap) {
      this.elements.msgsWrap.innerHTML =
        '<div class="chat-loading-msg"><i class="fas fa-circle-notch fa-spin"></i> Načítavam správy...</div>';
    }

    try {
      const ts = incremental ? this.maxTs : 0;
      const res = await fetch(
        `${this.options.fetch}?user_name=${encodeURIComponent(this.options.activeUser)}&since_ts=${ts}`,
      );
      if (!res.ok) {
        console.error(`HTTP error! status: ${res.status}`);
        throw new Error(`HTTP error! status: ${res.status}`);
      }
      const data = await res.json();

      if (data.status === "error" || data.success === false) {
        console.error("Error fetching messages:", data.message || data.error);
        throw new Error(data.message || data.error || "Unknown error");
      }

      if (!incremental) {
        this.messages = data.messages || [];
        if (data.target_avatar && this.elements.hdrAvatar)
          this.elements.hdrAvatar.src = data.target_avatar;
        if (data.target_status && this.elements.hdrStatus)
          this.elements.hdrStatus.textContent = data.target_status;
      } else if (data.messages && data.messages.length > 0) {
        // Deduplicate: build a set of existing IDs (including temp IDs)
        const existingIds = new Set(this.messages.map((m) => String(m.id)));
        const newMsgs = data.messages.filter(
          (m) => !existingIds.has(String(m.id)),
        );

        if (newMsgs.length > 0) {
          this.messages = this.messages.concat(newMsgs);
        }
      }

      if (data.max_ts) {
        this.maxTs = data.max_ts;
      }

      if (data.messages && data.messages.length > 0) {
        const fd = new FormData();
        fd.append("user_name", this.options.activeUser);
        if (this.options.csrf) fd.append("csrf_token", this.options.csrf);
        
        fetch("/api/messages/mark-read", {
          method: "POST",
          body: fd,
          headers: { "Accept": "application/json" }
        })
        .then(r => r.json())
        .then(res => {
           if (window.LavdinNotifications) {
              window.LavdinNotifications.fetchBaseline();
           }
        })
        .catch(e => console.error("Error marking read:", e));
      }

      this.renderMessages(
        incremental && data.messages && data.messages.length > 0,
      );
    } catch (err) {
      console.error("Error fetching messages", err);
      if (!incremental && this.elements.msgsWrap) {
        this.elements.msgsWrap.innerHTML = `<div class="chat-empty-state"><i class="fas fa-exclamation-triangle chat-empty-icon" style="color:var(--bs-danger); opacity:0.8; margin-top:2rem;"></i><h3 style="font-weight: 700; font-size: 1.2rem; margin-bottom:0.5rem; text-align: center;">Chyba pri načítaní správ</h3><p class="text-muted text-center" style="font-size: 0.9rem;">${err.message}</p></div>`;
      }
    }
  }

  renderMessages(shouldScroll = true) {
    if (!this.elements.msgsWrap) return;

    if (!this.messages || this.messages.length === 0) {
      this.elements.msgsWrap.innerHTML =
        '<div class="chat-empty-state"><i class="far fa-comments chat-empty-icon" style="color:var(--chat-blue); opacity:0.8; margin-top:2rem;"></i><h3 style="font-weight: 700; font-size: 1.2rem; margin-bottom:0.5rem; text-align: center;">Zatiaľ žiadne správy</h3></div>';
      return;
    }

    const isAtBottom =
      this.elements.msgsWrap.scrollHeight - this.elements.msgsWrap.scrollTop <=
      this.elements.msgsWrap.clientHeight + 50;

    let html = "";
    let lastDate = "";

    this.messages.forEach((m) => {
      const msgDateObj = new Date(m.timestamp ? m.timestamp * 1000 : m.date);
      const dateStr = msgDateObj.toLocaleDateString();

      if (dateStr !== lastDate) {
        html += `<div class="chat-date-divider"><span>${dateStr}</span></div>`;
        lastDate = dateStr;
      }

      const timeStr = msgDateObj.toLocaleTimeString([], {
        hour: "2-digit",
        minute: "2-digit",
      });
      const isMine = m.is_sent;
      const cls = isMine ? "message-sent" : "message-received";
      const sendingCls = m.status === "sending" ? " message-sending" : "";

      let parsedContent = this.escapeHtml(m.content);
      parsedContent = parsedContent.replace(/\[FILE:(\/assets\/uploads\/chat\/[^:]+):(.*?)\]/g, (match, url, filename) => {
        const ext = url.split('.').pop().toLowerCase();
        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
          return `<div class="chat-attachment" style="margin-top: 8px;"><a href="${url}" target="_blank"><img src="${url}" alt="${filename}" style="max-width:100%; max-height:250px; border-radius:8px; cursor:pointer;"></a></div>`;
        }
        return `<div class="chat-attachment" style="margin-top: 8px;"><a href="${url}" target="_blank" class="btn btn-sm btn-outline-primary" style="text-decoration:none;"><i class="fas fa-file-download"></i> ${filename}</a></div>`;
      });
      const content = parsedContent.replace(/\n/g, "<br>");
      const statusIcon = isMine
        ? m.status === "read"
          ? '<span class="message-read-receipt read" title="Prečítané"><i class="fas fa-check-double"></i></span>'
          : m.status === "sending"
            ? '<span class="message-read-receipt" title="Odosiela sa"><i class="fas fa-clock"></i></span>'
            : '<span class="message-read-receipt delivered" title="Odoslané"><i class="fas fa-check"></i></span>'
        : "";

      const isSystem = false;
      const reportHtml = (!isMine && !isSystem && !String(m.id).startsWith("temp_")) ? `
          <div class="message-actions" style="position:absolute; right:-28px; top:50%; transform:translateY(-50%);">
             <a href="/nahlasit-obsah?type=chat_message&id=${m.id}" class="text-muted" title="Nahlásiť správu" style="padding: 4px;"><i class="fas fa-ellipsis-v"></i></a>
          </div>
      ` : "";

      html += `
                <div class="message-group ${cls}${sendingCls}">
                    <div class="message-bubble" style="position:relative;">${content}${reportHtml}</div>
                    <div class="message-timestamp">
                        ${timeStr} ${statusIcon}
                    </div>
                </div>
            `;
    });

    if (this._lastRenderedHtml !== html) {
      this.elements.msgsWrap.innerHTML = html;
      this._lastRenderedHtml = html;
    }

    if (shouldScroll || isAtBottom) {
      this.scrollToBottom();
    }
  }

  updateAttachmentPreview() {
    const previewContainer = document.getElementById("attachmentPreview");
    if (!previewContainer) return;
    previewContainer.innerHTML = "";
    
    if (this.selectedFiles.length === 0) {
      previewContainer.classList.add("d-none");
      return;
    }
    previewContainer.classList.remove("d-none");
    
    this.selectedFiles.forEach((file, index) => {
      const isImage = file.type.startsWith("image/");
      const item = document.createElement("div");
      item.style = "position: relative; border: 1px solid var(--border-color); border-radius: 4px; padding: 4px; background: var(--card-bg, #fff); min-width: 60px; text-align: center;";
      
      const removeBtn = document.createElement("button");
      removeBtn.innerHTML = "&times;";
      removeBtn.type = "button";
      removeBtn.style = "position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 18px; height: 18px; line-height: 16px; font-size: 14px; cursor: pointer; padding: 0;";
      removeBtn.onclick = (e) => {
        e.preventDefault();
        this.selectedFiles.splice(index, 1);
        this.updateAttachmentPreview();
      };
      
      if (isImage) {
        const img = document.createElement("img");
        img.src = URL.createObjectURL(file);
        img.style = "height: 40px; width: 40px; object-fit: cover; display: block; margin: 0 auto; border-radius: 4px;";
        item.appendChild(img);
      } else {
        const docIcon = document.createElement("div");
        docIcon.style = "height: 40px; width: 40px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #555; margin: 0 auto;";
        docIcon.innerHTML = `<i class="fas fa-file"></i>`;
        item.appendChild(docIcon);
      }
      item.appendChild(removeBtn);
      
      const name = document.createElement("div");
      name.style = "font-size: 10px; max-width: 60px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 4px;";
      name.textContent = file.name;
      name.title = file.name;
      item.appendChild(name);
      
      previewContainer.appendChild(item);
    });
  }

  async sendMessage() {
    if (!this.options.activeUser || !this.elements.chatInput) return;

    const msg = this.elements.chatInput.value.trim();
    let hasFiles = this.selectedFiles.length > 0;

    if (!msg && !hasFiles) return;

    // Prevent double-send if already sending
    if (this._isSending) return;

    this.elements.chatInput.value = "";
    this.elements.chatInput.focus();
    this.elements.sendBtn.disabled = true;
    this._isSending = true;

    const filesToSend = [...this.selectedFiles];
    this.selectedFiles = [];
    this.updateAttachmentPreview();

    const tempMsg = {
      id: "temp_" + Date.now(),
      content: msg || (hasFiles ? "[Odosiela sa príloha...]" : ""),
      is_sent: true,
      timestamp: Math.floor(Date.now() / 1000),
      date: new Date().toISOString(),
      status: "sending",
    };
    this.messages.push(tempMsg);
    this.renderMessages();

    try {
      const fd = new FormData();
      fd.append("receiver_username", this.options.activeUser);
      fd.append("msg_content", msg);
      if (this.options.csrf) {
        fd.append("csrf_token", this.options.csrf);
      }
      if (hasFiles) {
        filesToSend.forEach(file => {
          fd.append("attachments[]", file);
        });
      }

      const res = await fetch(this.options.send, {
        method: "POST",
        headers: {
          "Accept": "application/json"
        },
        body: fd,
      });
      const data = await res.json();
      if ((data.community_acceptance_required || data.data?.community_acceptance_required) && window.promptCommunityRules) {
        window.promptCommunityRules(() => {
            this.elements.chatInput.value = msg;
            this.sendMessage();
        });
        this.messages = this.messages.filter((m) => m.id !== tempMsg.id);
        this.renderMessages();
        return;
      }

      const msgObj =
        data.message_obj ||
        (data.data && data.data.message) ||
        (typeof data.message === "object" ? data.message : null);
      if ((data.status === "success" || data.success) && msgObj) {
        const alreadyExists = this.messages.some(m => String(m.id) === String(msgObj.id));
        if (alreadyExists) {
           this.messages = this.messages.filter((m) => m.id !== tempMsg.id);
        } else {
           const idx = this.messages.findIndex((m) => m.id === tempMsg.id);
           if (idx !== -1) {
             this.messages[idx] = msgObj;
           }
        }
        if (data.max_ts) this.maxTs = data.max_ts;
      } else {
        console.error("Failed to send msg:", data.error || data.message);
        this.messages = this.messages.filter((m) => m.id !== tempMsg.id);
        const errMsg =
          data.error ||
          (typeof data.message === "string"
            ? data.message
            : "Nepodarilo sa odoslať správu.");
        alert(errMsg);
      }
      this.renderMessages();
      this.loadContacts(true);
    } catch (err) {
      console.error("Send error:", err);
      alert("Vyskytla sa neočakávaná chyba pri odosielaní správy.");
      this.messages = this.messages.filter((m) => m.id !== tempMsg.id);
      this.renderMessages();
    } finally {
      this._isSending = false;
      if (this.elements.sendBtn) this.elements.sendBtn.disabled = false;
    }
  }

  scrollToBottom() {
    if (this.elements.msgsWrap) {
      this.elements.msgsWrap.scrollTop = this.elements.msgsWrap.scrollHeight;
    }
  }

  escapeHtml(text) {
    if (!text) return "";
    return String(text)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
}
